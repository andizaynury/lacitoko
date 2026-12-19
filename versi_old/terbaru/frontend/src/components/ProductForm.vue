<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import { del, get, patch, post, put } from '../api'
import { isValidQty, parseIntSafe, rupiah } from '../format'
import { useAuth } from '../stores/auth'
import { useUi } from '../stores/ui'
import type { AdminProduct, Category } from '../types'

interface RuleForm { min_qty: string; price: string }
interface UnitForm {
  id?: number
  name: string
  base_qty: string
  price: string
  is_default: boolean
  rules: RuleForm[]
  origRules: string[]
}

const props = defineProps<{ productId: number | null; categories: Category[] }>()
const emit = defineEmits<{ close: []; saved: [] }>()
const ui = useUi()
const auth = useAuth()
const editing = computed(() => props.productId !== null)
const busy = ref(false)

const f = reactive({
  sku: '',
  name: '',
  barcode: '',
  category_id: '' as number | '',
  base_unit: 'pcs',
  min_stock_base: '0',
  initial_stock_base: '0',
  initial_cost_base: '0',
  description: '',
  is_active: true,
})

const units = ref<UnitForm[]>([
  { name: '', base_qty: '1', price: '', is_default: true, rules: [], origRules: [] },
])
const removed = ref<number[]>([])
const avgCost = ref<string | undefined>()
const currentStock = ref<string | null>(null)
const cost = reactive({ value: '', reason: '' })

// ── Foto ──────────────────────────────────────────────────────────────
const photoFile = ref<File | null>(null)
const photoPreview = ref<string | null>(null)
const existingImagePath = ref<string | null>(null)
const removePhoto = ref(false)
const photoBusy = ref(false)
const MAX_PHOTO_BYTES = 5 * 1024 * 1024
const ALLOWED_PHOTO_TYPES = ['image/jpeg', 'image/png', 'image/webp']
const imageUrl = (path: string | null): string => (path ? `/uploads/${path}` : '')

onMounted(async () => {
  if (props.productId === null) return
  const p = await get<AdminProduct>(`/api/products/${props.productId}`)
  Object.assign(f, {
    sku: p.sku ?? '',
    name: p.name,
    barcode: p.barcode ?? '',
    category_id: p.category_id ?? '',
    base_unit: p.base_unit,
    min_stock_base: String(Number(p.min_stock_base)),
    description: p.description ?? '',
    is_active: !!p.is_active,
  })
  existingImagePath.value = p.image_path
  avgCost.value = p.avg_cost_base
  currentStock.value = p.stock_base
  units.value = p.units.filter((u) => u.is_active).map((u) => ({
    id: u.id,
    name: u.name,
    base_qty: String(Number(u.base_qty)),
    price: String(u.price),
    is_default: !!u.is_default,
    rules: u.rules.map((r) => ({ min_qty: String(Number(r.min_qty)), price: String(r.price) })),
    origRules: u.rules.map((r) => String(Number(r.min_qty))),
  }))
})

onBeforeUnmount(() => { if (photoPreview.value) URL.revokeObjectURL(photoPreview.value) })

// ── Harga / HPP / Laba (F.3) ─────────────────────────────────────────
const hppPerBase = computed<number>(() => {
  if (editing.value) return Number(avgCost.value ?? 0)
  return Number(f.initial_cost_base || 0)
})

function hppUnit(baseQty: string): number {
  const q = Number(baseQty)
  if (!Number.isFinite(q) || q <= 0) return 0
  return hppPerBase.value * q
}
function profitUnit(price: string, baseQty: string): number {
  return Number(price || 0) - hppUnit(baseQty)
}
function marginPct(price: string, baseQty: string): number | null {
  const p = Number(price || 0)
  if (p <= 0) return null
  return (profitUnit(price, baseQty) / p) * 100
}
function markupPct(price: string, baseQty: string): number | null {
  const h = hppUnit(baseQty)
  if (h <= 0) return null
  return (profitUnit(price, baseQty) / h) * 100
}

const nilaiPersediaanAwal = computed<number>(() => {
  if (editing.value) return 0
  return Number(f.initial_stock_base || 0) * Number(f.initial_cost_base || 0)
})

const defaultUnit = computed<UnitForm | undefined>(
  () => units.value.find((u) => u.is_default) || units.value[0]
)

// ── Unit handlers ────────────────────────────────────────────────────
const addUnit = (): void => {
  units.value.push({ name: '', base_qty: '1', price: '', is_default: false, rules: [], origRules: [] })
}
function removeUnit(i: number): void {
  const u = units.value[i]
  if (u.id) removed.value.push(u.id)
  units.value.splice(i, 1)
  if (u.is_default && units.value.length) units.value[0].is_default = true
}
const setDefault = (i: number): void => units.value.forEach((u, n) => (u.is_default = n === i))

// ── Validasi ─────────────────────────────────────────────────────────
function validate(): string | null {
  if (!f.name.trim()) return 'Nama produk wajib diisi'
  if (!editing.value && !f.base_unit.trim()) return 'Satuan dasar wajib diisi'
  if (!isValidQty(f.min_stock_base || '0')) {
    return 'Batas minimum stok tidak valid (angka desimal, maks 3 digit)'
  }
  if (!editing.value) {
    if (!isValidQty(f.initial_stock_base || '0')) {
      return 'Stok awal tidak valid (angka desimal, maks 3 digit)'
    }
    if (f.initial_cost_base !== '' && !/^\d+(\.\d{1,4})?$/.test(f.initial_cost_base)) {
      return 'Harga beli awal tidak valid (angka non-negatif, maks 4 digit desimal)'
    }
  }
  if (!units.value.length) return 'Minimal satu satuan jual'
  for (const u of units.value) {
    if (!u.name.trim() || !isValidQty(u.base_qty) || u.price === '' || parseIntSafe(u.price) < 0) {
      return `Satuan "${u.name || '?'}" belum lengkap`
    }
    for (const r of u.rules) {
      if (!isValidQty(r.min_qty) || r.price === '') {
        return `Harga bertingkat pada "${u.name}" belum lengkap`
      }
    }
  }
  return null
}

// ── Foto handlers ────────────────────────────────────────────────────
function selectPhoto(ev: Event): void {
  const input = ev.target as HTMLInputElement
  const file = input.files?.[0]
  if (!file) return
  if (!ALLOWED_PHOTO_TYPES.includes(file.type)) {
    ui.error('Format foto harus JPG, PNG, atau WebP')
    input.value = ''
    return
  }
  if (file.size > MAX_PHOTO_BYTES) {
    ui.error('Ukuran foto maksimal 5 MB')
    input.value = ''
    return
  }
  if (photoPreview.value) URL.revokeObjectURL(photoPreview.value)
  photoFile.value = file
  photoPreview.value = URL.createObjectURL(file)
  removePhoto.value = false
}
function clearPhotoSelection(): void {
  if (photoPreview.value) URL.revokeObjectURL(photoPreview.value)
  photoPreview.value = null
  photoFile.value = null
}
function requestRemovePhoto(): void {
  if (photoPreview.value) URL.revokeObjectURL(photoPreview.value)
  photoPreview.value = null
  photoFile.value = null
  if (editing.value && existingImagePath.value) removePhoto.value = true
}
async function uploadPhotoNow(productId: number): Promise<void> {
  if (!photoFile.value) return
  photoBusy.value = true
  try {
    const fd = new FormData()
    fd.append('file', photoFile.value)
    const r = await post<{ path: string }>(`/api/uploads/products/${productId}`, fd)
    existingImagePath.value = r.path
    clearPhotoSelection()
    removePhoto.value = false
  } finally {
    photoBusy.value = false
  }
}

// ── Rules ────────────────────────────────────────────────────────────
async function applyRules(unitId: number, u: UnitForm): Promise<void> {
  for (const r of u.rules) await put(`/api/units/${unitId}/price-rules`, { min_qty: r.min_qty, price: parseIntSafe(r.price) })
  for (const old of u.origRules) {
    if (!u.rules.some((r) => String(Number(r.min_qty)) === old)) {
      await del(`/api/units/${unitId}/price-rules?min_qty=${old}`)
    }
  }
}

// ── Simpan ───────────────────────────────────────────────────────────
async function save(): Promise<void> {
  const err = validate()
  if (err) return ui.error(err)
  busy.value = true
  try {
    const baseBody = {
      name: f.name.trim(),
      barcode: f.barcode.trim() || null,
      category_id: f.category_id === '' ? null : f.category_id,
      min_stock_base: f.min_stock_base || '0',
      description: f.description || null,
    }
    let productId: number

    if (editing.value) {
      const id = props.productId as number
      const patchBody: Record<string, unknown> = { ...baseBody, is_active: f.is_active }
      if (removePhoto.value) patchBody.image_path = null
      await patch(`/api/products/${id}`, patchBody)
      for (const uid of removed.value) await del(`/api/units/${uid}`)
      for (const u of units.value) {
        const r = await put<{ id: number }>(`/api/products/${id}/units`, {
          name: u.name.trim(),
          base_qty: u.base_qty,
          price: parseIntSafe(u.price),
          is_default: u.is_default,
        })
        await applyRules(r.id, u)
      }
      productId = id
    } else {
      const created = await post<{ id: number }>('/api/products', {
        ...baseBody,
        sku: f.sku.trim() || null,             // SKU opsional
        base_unit: f.base_unit.trim(),
        initial_stock_base: f.initial_stock_base || '0',
        avg_cost_base: f.initial_cost_base || '0',
        units: [...units.value]
          .sort((a, b) => Number(b.is_default) - Number(a.is_default))
          .map((u) => ({
            name: u.name.trim(),
            base_qty: u.base_qty,
            price: parseIntSafe(u.price),
            is_default: u.is_default,
          })),
      })
      productId = created.id
      if (units.value.some((u) => u.rules.length)) {
        const p = await get<AdminProduct>(`/api/products/${productId}`)
        for (const u of units.value) {
          const m = p.units.find((x) => x.name === u.name.trim())
          if (m) await applyRules(m.id, u)
        }
      }
    }

    let photoErr: string | null = null
    if (photoFile.value) {
      try { await uploadPhotoNow(productId) }
      catch (e) { photoErr = e instanceof Error ? e.message : 'Unggah foto gagal' }
    }

    if (photoErr) ui.error(`Produk disimpan, tetapi unggah foto gagal: ${photoErr}`)
    else if (photoFile.value === null && removePhoto.value) ui.ok('Produk disimpan dan foto dihapus')
    else ui.ok('Produk disimpan')
    emit('saved')
  } catch (e) {
    ui.error(e instanceof Error ? e.message : 'Gagal menyimpan produk')
  } finally {
    busy.value = false
  }
}

async function saveCost(): Promise<void> {
  try {
    await post(`/api/products/${props.productId}/cost`, { cost_per_base: cost.value, reason: cost.reason })
    avgCost.value = cost.value
    cost.value = ''
    cost.reason = ''
    ui.ok('Modal rata-rata dikoreksi (tercatat di log)')
  } catch (e) {
    ui.error(e instanceof Error ? e.message : 'Gagal')
  }
}
</script>

<template>
  <div class="fixed inset-0 z-50 overflow-auto bg-black/40 p-4" role="dialog" aria-modal="true">
    <form class="card mx-auto w-full max-w-2xl space-y-4" @submit.prevent="save">
      <div class="flex justify-between">
        <h2 class="text-lg font-semibold">{{ editing ? 'Ubah produk' : 'Produk baru' }}</h2>
        <button type="button" class="text-slate-500" aria-label="Tutup" @click="emit('close')">✕</button>
      </div>

      <!-- ── 1. Informasi Produk ─────────────────────────────────── -->
      <fieldset class="space-y-3 rounded-lg border p-3">
        <legend class="px-1 text-sm font-semibold">Informasi produk</legend>
        <div class="grid gap-3 sm:grid-cols-2">
          <div class="sm:col-span-2">
            <label class="label" for="nm">Nama produk <span class="text-red-500">*</span></label>
            <input id="nm" v-model="f.name" class="input" required />
          </div>
          <div>
            <label class="label" for="sku">
              SKU / kode <span class="text-xs text-slate-400">(opsional)</span>
            </label>
            <input id="sku" v-model="f.sku" class="input" :disabled="editing" placeholder="mis. BRG-001" />
            <p class="mt-1 text-xs text-slate-400">Bila diisi harus unik. Boleh dikosongkan.</p>
          </div>
          <div>
            <label class="label" for="bc">
              Barcode <span class="text-xs text-slate-400">(opsional)</span>
            </label>
            <input id="bc" v-model="f.barcode" class="input" inputmode="numeric" placeholder="mis. 8991234567890" />
            <p class="mt-1 text-xs text-slate-400">Dipakai untuk scan di POS. Bila diisi harus unik.</p>
          </div>
          <div>
            <label class="label" for="ct">Kategori</label>
            <select id="ct" v-model="f.category_id" class="input">
              <option value="">Tanpa kategori</option>
              <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
            </select>
          </div>
          <div>
            <label class="label" for="bu">Satuan dasar stok <span class="text-red-500">*</span></label>
            <input id="bu" v-model="f.base_unit" class="input" :disabled="editing" required placeholder="mis. gram, pcs, ml" />
            <p class="mt-1 text-xs text-slate-400">Stok selalu disimpan dalam satuan ini.</p>
          </div>
          <div class="sm:col-span-2">
            <label class="label" for="ds">Deskripsi <span class="text-xs text-slate-400">(opsional)</span></label>
            <textarea id="ds" v-model="f.description" class="input" rows="2" />
          </div>
        </div>
      </fieldset>

      <!-- ── 2. Foto Produk ──────────────────────────────────────── -->
      <fieldset class="space-y-3 rounded-lg border p-3 text-sm">
        <legend class="px-1 text-sm font-semibold">Foto produk</legend>
        <div class="flex flex-wrap items-start gap-3">
          <div class="flex h-32 w-32 items-center justify-center overflow-hidden rounded border bg-slate-50">
            <img v-if="photoPreview" :src="photoPreview" alt="Preview foto baru" class="h-full w-full object-cover" />
            <img
              v-else-if="existingImagePath && !removePhoto"
              :src="imageUrl(existingImagePath)"
              alt="Foto produk saat ini"
              class="h-full w-full object-cover"
            />
            <span v-else class="text-xs text-slate-400">Belum ada foto</span>
          </div>
          <div class="flex-1 space-y-2">
            <div>
              <label class="label" for="img">Pilih foto (JPG/PNG/WebP, maks 5 MB)</label>
              <input
                id="img"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                :disabled="busy || photoBusy"
                @change="selectPhoto"
              />
            </div>
            <div class="flex flex-wrap gap-2">
              <button
                v-if="photoPreview || (existingImagePath && !removePhoto)"
                type="button"
                class="btn-ghost !py-1 text-xs text-red-600"
                :disabled="busy || photoBusy"
                @click="requestRemovePhoto"
              >
                Hapus foto
              </button>
              <span v-if="photoBusy" class="text-xs text-slate-500">Mengunggah foto…</span>
              <span v-else-if="photoFile" class="text-xs text-slate-500">Foto baru siap diunggah saat simpan</span>
            </div>
          </div>
        </div>
        <p class="text-xs text-slate-400">
          Foto disimpan setelah produk berhasil dibuat/diperbarui. Foto lama tidak dihapus bila unggah gagal.
        </p>
      </fieldset>

      <!-- ── 3. Persediaan Awal ──────────────────────────────────── -->
      <fieldset class="space-y-3 rounded-lg border p-3">
        <legend class="px-1 text-sm font-semibold">Persediaan awal</legend>
        <div class="grid gap-3 sm:grid-cols-2">
          <div v-if="!editing">
            <label class="label" for="is">Stok awal ({{ f.base_unit || 'satuan dasar' }})</label>
            <input id="is" v-model="f.initial_stock_base" class="input" inputmode="decimal" placeholder="0" />
            <p class="mt-1 text-xs text-slate-400">
              Stok aktual saat produk dibuat; boleh 0. Tercatat di riwayat pergerakan stok sebagai "Stok masuk".
            </p>
          </div>
          <div v-else>
            <label class="label">Stok saat ini</label>
            <p class="text-sm">
              <b>{{ currentStock !== null ? Number(currentStock) + ' ' + f.base_unit : '—' }}</b>
            </p>
            <p class="mt-1 text-xs text-slate-400">
              Stok diubah lewat menu Stok &amp; Pembelian, bukan di sini.
            </p>
          </div>
          <div>
            <label class="label" for="ms">Batas minimum stok ({{ f.base_unit || 'satuan dasar' }})</label>
            <input id="ms" v-model="f.min_stock_base" class="input" inputmode="decimal" />
            <p class="mt-1 text-xs text-slate-400">Hanya peringatan; tidak mengubah stok aktual.</p>
          </div>
        </div>
      </fieldset>

      <!-- ── 4. Harga Beli dan Modal ─────────────────────────────── -->
      <fieldset class="space-y-3 rounded-lg border p-3">
        <legend class="px-1 text-sm font-semibold">Harga beli dan modal</legend>
        <template v-if="!editing">
          <div class="grid gap-3 sm:grid-cols-2">
            <div>
              <label class="label" for="ic">Harga beli per {{ f.base_unit || 'satuan dasar' }} (Rp)</label>
              <input id="ic" v-model="f.initial_cost_base" class="input" inputmode="decimal" placeholder="0" />
              <p class="mt-1 text-xs text-slate-400">Modal awal per satuan dasar. Menjadi HPP awal.</p>
            </div>
          </div>
          <div class="space-y-1 rounded-lg bg-slate-50 p-3 text-sm">
            <div class="flex justify-between">
              <span>HPP per {{ f.base_unit || 'satuan dasar' }}</span>
              <b>{{ rupiah(Math.round(Number(f.initial_cost_base || 0))) }}</b>
            </div>
            <div class="flex justify-between">
              <span>Nilai persediaan awal</span>
              <b>{{ rupiah(Math.round(nilaiPersediaanAwal)) }}</b>
            </div>
            <p class="text-xs text-slate-500">Nilai persediaan = stok awal × harga beli per satuan dasar.</p>
          </div>
        </template>
        <template v-else>
          <p class="text-sm">
            Modal rata-rata saat ini:
            <b>{{ avgCost !== undefined ? rupiah(Math.round(Number(avgCost))) + ' per ' + f.base_unit : '-' }}</b>
          </p>
          <p class="text-xs text-slate-400">
            Berubah otomatis saat pembelian stok. Koreksi manual lewat form di bawah (tercatat di log).
          </p>
          <template v-if="auth.can('report.view')">
            <div class="grid gap-2 sm:grid-cols-[8rem_1fr_auto]">
              <input v-model="cost.value" class="input" inputmode="decimal" placeholder="Modal baru / satuan dasar" aria-label="Modal baru" />
              <input v-model="cost.reason" class="input" placeholder="Alasan koreksi (wajib)" aria-label="Alasan" />
              <button type="button" class="btn-ghost" :disabled="!cost.value || !cost.reason.trim()" @click="saveCost">
                Koreksi modal
              </button>
            </div>
          </template>
        </template>
      </fieldset>

      <!-- ── 5. Satuan Jual dan Harga ────────────────────────────── -->
      <fieldset class="space-y-3 rounded-lg border p-3">
        <legend class="px-1 text-sm font-semibold">Satuan jual dan harga</legend>
        <p class="text-xs text-slate-500">
          "Isi" = jumlah satuan dasar ({{ f.base_unit || '…' }}) per satuan jual.
          Harga diatur manual untuk tiap satuan; stok selalu berkurang dalam satuan dasar.
        </p>
        <div v-for="(u, i) in units" :key="i" class="space-y-2 rounded-lg bg-slate-50 p-2">
          <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
            <div class="col-span-2 sm:col-span-1">
              <label class="label">Nama satuan</label>
              <input v-model="u.name" class="input" placeholder="mis. 1 kg / renteng" required />
            </div>
            <div>
              <label class="label">Isi ({{ f.base_unit }})</label>
              <input v-model="u.base_qty" class="input" inputmode="decimal" required />
            </div>
            <div>
              <label class="label">Harga jual (Rp)</label>
              <input v-model="u.price" class="input" inputmode="numeric" required />
            </div>
            <div class="flex items-end gap-2">
              <label class="flex items-center gap-1 text-xs">
                <input type="radio" name="def" :checked="u.is_default" @change="setDefault(i)" /> Utama
              </label>
              <button v-if="units.length > 1" type="button" class="text-xs text-red-600" @click="removeUnit(i)">Hapus</button>
            </div>
          </div>

          <!-- Per-unit profit preview (F.3) -->
          <div
            v-if="u.base_qty && u.price"
            class="flex flex-wrap gap-x-4 gap-y-1 rounded bg-white px-2 py-1 text-xs"
          >
            <span class="text-slate-500">HPP: <b class="text-slate-700">{{ rupiah(Math.round(hppUnit(u.base_qty))) }}</b></span>
            <span class="text-slate-500">
              Laba kotor:
              <b :class="profitUnit(u.price, u.base_qty) >= 0 ? 'text-emerald-600' : 'text-red-600'">
                {{ rupiah(Math.round(profitUnit(u.price, u.base_qty))) }}
              </b>
            </span>
            <span class="text-slate-500">
              Margin: <b>{{ marginPct(u.price, u.base_qty) !== null ? marginPct(u.price, u.base_qty)!.toFixed(1) + '%' : '—' }}</b>
            </span>
            <span class="text-slate-500">
              Markup: <b>{{ markupPct(u.price, u.base_qty) !== null ? markupPct(u.price, u.base_qty)!.toFixed(1) + '%' : '—' }}</b>
            </span>
          </div>

          <div v-for="(r, j) in u.rules" :key="j" class="flex flex-wrap items-center gap-2 text-sm">
            <span>Beli ≥</span>
            <input v-model="r.min_qty" class="input !w-20 !py-1" inputmode="decimal" />
            <span>harga</span>
            <input v-model="r.price" class="input !w-28 !py-1" inputmode="numeric" />
            <span class="text-slate-400">{{ r.price ? rupiah(parseIntSafe(r.price)) : '' }} / {{ u.name || 'satuan' }}</span>
            <button type="button" class="text-red-600" @click="u.rules.splice(j, 1)">✕</button>
          </div>
          <button type="button" class="text-xs text-brand-700" @click="u.rules.push({ min_qty: '', price: '' })">
            + Harga bertingkat (jumlah minimum)
          </button>
        </div>
        <button type="button" class="btn-ghost !py-1 text-xs" @click="addUnit">+ Tambah satuan</button>
      </fieldset>

      <!-- ── 6. Ringkasan Keuntungan ─────────────────────────────── -->
      <fieldset
        v-if="defaultUnit && defaultUnit.base_qty && defaultUnit.price"
        class="space-y-2 rounded-lg border bg-emerald-50/40 p-3 text-sm"
      >
        <legend class="px-1 text-sm font-semibold">Ringkasan keuntungan (satuan utama)</legend>
        <p class="text-xs text-slate-500">
          Perhitungan per 1 satuan utama ({{ defaultUnit.name || 'satuan' }}).
        </p>
        <div class="grid gap-1 sm:grid-cols-2">
          <div class="flex justify-between">
            <span>Harga jual</span>
            <b>{{ rupiah(parseIntSafe(defaultUnit.price)) }}</b>
          </div>
          <div class="flex justify-between">
            <span>HPP</span>
            <b>{{ rupiah(Math.round(hppUnit(defaultUnit.base_qty))) }}</b>
          </div>
          <div class="flex justify-between">
            <span>Laba kotor</span>
            <b :class="profitUnit(defaultUnit.price, defaultUnit.base_qty) >= 0 ? 'text-emerald-700' : 'text-red-600'">
              {{ rupiah(Math.round(profitUnit(defaultUnit.price, defaultUnit.base_qty))) }}
            </b>
          </div>
          <div class="flex justify-between">
            <span>Margin</span>
            <b>{{ marginPct(defaultUnit.price, defaultUnit.base_qty)?.toFixed(2) ?? '—' }}%</b>
          </div>
          <div class="flex justify-between">
            <span>Markup</span>
            <b>{{ markupPct(defaultUnit.price, defaultUnit.base_qty)?.toFixed(2) ?? '—' }}%</b>
          </div>
        </div>
      </fieldset>

      <!-- ── 7. Pengaturan Tambahan ──────────────────────────────── -->
      <fieldset v-if="editing" class="rounded-lg border p-3">
        <legend class="px-1 text-sm font-semibold">Pengaturan tambahan</legend>
        <label class="flex items-center gap-2 text-sm">
          <input v-model="f.is_active" type="checkbox" /> Produk aktif (tampil di kasir dan toko online)
        </label>
      </fieldset>

      <div class="flex justify-end gap-2">
        <button type="button" class="btn-ghost" @click="emit('close')">Batal</button>
        <button class="btn-primary" :disabled="busy">{{ busy ? 'Menyimpan…' : 'Simpan' }}</button>
      </div>
    </form>
  </div>
</template>