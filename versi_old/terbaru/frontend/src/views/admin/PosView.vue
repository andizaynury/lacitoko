<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import ReceiptModal from '../../components/ReceiptModal.vue'
import BarcodeScanner from '../../components/BarcodeScanner.vue'   // ← BARU
import { get, post, qs } from '../../api'
import { isValidQty, lineTotal, newKey, parseIntSafe, rupiah } from '../../format'
import { useAuth } from '../../stores/auth'
import { useUi } from '../../stores/ui'
import type { Category, Paged, Receipt, ShopProduct } from '../../types'

interface Line { key: string; product_id: number; unit_id: number; name: string; unit: string; price: number; qty: string }

const auth = useAuth()
const ui = useUi()
const q = ref('')
const categoryId = ref<number | ''>('')
const categories = ref<Category[]>([])
const products = ref<ShopProduct[]>([])
const loading = ref(false)
const cart = ref<Line[]>([])
const method = ref<'cash' | 'qris' | 'transfer'>('cash')
const paid = ref('')
const discount = ref('')
const idempotencyKey = ref(newKey())
const submitting = ref(false)
const receipt = ref<Receipt | null>(null)
const storeName = ref('LaciToko')
const scanning = ref(false)                                       // ← BARU

let timer: ReturnType<typeof setTimeout> | undefined
async function loadProducts(): Promise<void> {
  loading.value = true
  try {
    products.value = (await get<Paged<ShopProduct>>(
      '/api/shop/products' + qs({ q: q.value, category_id: categoryId.value, per_page: 40 })
    )).items
  } catch (e) {
    ui.error(e instanceof Error ? e.message : 'Gagal memuat produk')
  } finally {
    loading.value = false
  }
}
watch([q, categoryId], () => { clearTimeout(timer); timer = setTimeout(loadProducts, 250) })
onMounted(async () => {
  loadProducts()
  categories.value = await get<Category[]>('/api/shop/categories').catch(() => [])
  const s = await get<{ settings: Record<string, string> }>('/api/shop/settings').catch(() => null)
  if (s?.settings.store_name) storeName.value = s.settings.store_name
})

function add(p: ShopProduct, unitId: number): void {
  const u = p.units.find((x) => x.id === unitId)
  if (!u) return
  const ex = cart.value.find((l) => l.product_id === p.id && l.unit_id === u.id)
  if (ex) ex.qty = String(Math.round((parseFloat(ex.qty || '0') + 1) * 1000) / 1000)
  else cart.value.push({ key: `${p.id}-${u.id}`, product_id: p.id, unit_id: u.id, name: p.name, unit: u.name, price: u.price, qty: '1' })
}
const remove = (key: string): void => { cart.value = cart.value.filter((l) => l.key !== key) }
const subtotal = computed(() => cart.value.reduce((s, l) => s + lineTotal(l.price, l.qty), 0))
const disc = computed(() => Math.min(parseIntSafe(discount.value), subtotal.value))
const payable = computed(() => subtotal.value - disc.value)
const change = computed(() => (method.value === 'cash' ? parseIntSafe(paid.value) - payable.value : 0))
const invalid = computed(() => cart.value.some((l) => !isValidQty(l.qty)))
const canPay = computed(() => cart.value.length > 0 && !invalid.value && (method.value !== 'cash' || change.value >= 0))

// ── Handler scan barcode ────────────────────────────────────────────
async function handleScan(code: string): Promise<void> {
  try {
    // Cari lewat endpoint pencarian publik (sudah mendukung barcode),
    // lalu verifikasi exact-match pada kolom barcode agar tidak salah produk
    // ketika hasil search juga mengandung nama/SKU mirip.
    const r = await get<Paged<ShopProduct>>('/api/shop/products' + qs({ q: code, per_page: 20 }))
    const p = r.items.find((x) => (x.barcode ?? '').trim() === code.trim())
    if (!p) {
      ui.error(`Barcode "${code}" tidak ditemukan`)
      return
    }
    if (!p.in_stock) {
      ui.error(`${p.name} — stok habis`)
      return
    }
    const u = p.units.find((x) => x.available)
    if (!u) {
      ui.error(`${p.name} — tidak ada satuan tersedia`)
      return
    }
    add(p, u.id)
    ui.ok(`${p.name} (${u.name}) ditambahkan ke keranjang`)
    scanning.value = false        // tutup scanner setelah berhasil
  } catch (e) {
    ui.error(e instanceof Error ? e.message : 'Gagal mencari produk')
  }
}

async function checkout(): Promise<void> {
  if (!canPay.value || submitting.value) return
  submitting.value = true
  try {
    const sale = await post<{ id: number }>('/api/sales', {
      idempotency_key: idempotencyKey.value,
      payment_method: method.value,
      paid_amount: parseIntSafe(paid.value),
      discount: disc.value,
      items: cart.value.map((l) => ({ product_id: l.product_id, unit_id: l.unit_id, qty: l.qty })),
    })
    receipt.value = await get<Receipt>(`/api/sales/${sale.id}/receipt`)
    cart.value = []; paid.value = ''; discount.value = ''; idempotencyKey.value = newKey()
    ui.ok('Transaksi berhasil disimpan')
    loadProducts()
  } catch (e) {
    ui.error(e instanceof Error ? e.message : 'Transaksi gagal')
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <section class="mx-auto grid max-w-6xl gap-4 lg:grid-cols-[1fr_22rem]">
    <div class="space-y-3">
      <div class="flex flex-wrap gap-2">
        <input v-model="q" class="input flex-1 min-w-[12rem]" type="search" placeholder="Cari nama / SKU / barcode…" aria-label="Cari produk" />
        <button
          type="button"
          class="btn-ghost whitespace-nowrap"
          aria-label="Scan barcode dengan kamera"
          @click="scanning = true"
        >
          📷 Scan Barcode
        </button>
        <select v-model="categoryId" class="input max-w-[11rem]" aria-label="Kategori">
          <option value="">Semua kategori</option>
          <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
        </select>
      </div>
      <p v-if="loading && !products.length" class="text-sm text-slate-500">Memuat produk…</p>
      <p v-else-if="!products.length" class="card text-sm text-slate-500">Tidak ada produk ditemukan.</p>
      <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
        <article v-for="p in products" :key="p.id" class="card flex flex-col gap-2">
          <h3 class="text-sm font-semibold leading-tight">{{ p.name }}</h3>
          <span v-if="!p.in_stock" class="w-fit rounded bg-red-100 px-2 text-xs text-red-700">Stok habis</span>
          <div class="mt-auto flex flex-wrap gap-1.5">
            <button v-for="u in p.units" :key="u.id" class="btn-ghost !px-2 !py-1 text-xs" :disabled="!u.available" @click="add(p, u.id)">
              {{ u.name }} · {{ rupiah(u.price) }}
            </button>
          </div>
        </article>
      </div>
    </div>

    <aside class="card h-fit space-y-3 lg:sticky lg:top-4">
      <h2 class="font-semibold">Keranjang</h2>
      <p v-if="!cart.length" class="text-sm text-slate-400">Pilih produk dan satuan untuk memulai transaksi.</p>
      <ul class="divide-y">
        <li v-for="l in cart" :key="l.key" class="space-y-1 py-2 text-sm">
          <div class="flex justify-between">
            <span>{{ l.name }} <span class="text-slate-400">({{ l.unit }})</span></span>
            <button class="text-red-600" :aria-label="`Hapus ${l.name}`" @click="remove(l.key)">✕</button>
          </div>
          <div class="flex items-center justify-between gap-2">
            <input v-model="l.qty" class="input !w-24 !py-1" :class="!isValidQty(l.qty) && '!border-red-500'" inputmode="decimal" :aria-label="`Jumlah ${l.name}`" />
            <span>{{ rupiah(lineTotal(l.price, l.qty)) }}</span>
          </div>
        </li>
      </ul>
      <div v-if="cart.length" class="space-y-2 border-t pt-3 text-sm">
        <div v-if="auth.can('sale.discount')">
          <label class="label" for="disc">Diskon (Rp)</label>
          <input id="disc" v-model="discount" class="input" inputmode="numeric" />
        </div>
        <div class="flex justify-between"><span>Subtotal</span><span>{{ rupiah(subtotal) }}</span></div>
        <div v-if="disc" class="flex justify-between"><span>Diskon</span><span>-{{ rupiah(disc) }}</span></div>
        <div class="flex justify-between text-lg font-bold"><span>Total</span><span>{{ rupiah(payable) }}</span></div>
        <div>
          <label class="label" for="m">Metode pembayaran</label>
          <select id="m" v-model="method" class="input">
            <option value="cash">Tunai</option>
            <option value="qris">QRIS</option>
            <option value="transfer">Transfer</option>
          </select>
        </div>
        <template v-if="method === 'cash'">
          <div>
            <label class="label" for="paid">Uang diterima (Rp)</label>
            <input id="paid" v-model="paid" class="input" inputmode="numeric" />
          </div>
          <div class="flex flex-wrap gap-1.5">
            <button class="btn-ghost !px-2 !py-1 text-xs" @click="paid = String(payable)">Uang pas</button>
            <button v-for="n in [20000, 50000, 100000]" :key="n" class="btn-ghost !px-2 !py-1 text-xs" @click="paid = String(n)">
              {{ rupiah(n) }}
            </button>
          </div>
          <div class="flex justify-between" :class="change < 0 ? 'text-red-600' : ''">
            <span>{{ change < 0 ? 'Kurang' : 'Kembalian' }}</span>
            <b>{{ rupiah(Math.abs(change)) }}</b>
          </div>
        </template>
        <p class="text-xs text-slate-400">Harga final dihitung ulang oleh server.</p>
        <button class="btn-primary w-full" :disabled="!canPay || submitting" @click="checkout">
          {{ submitting ? 'Menyimpan…' : 'Selesaikan transaksi' }}
        </button>
        <button class="btn-ghost w-full" :disabled="submitting" @click="cart = []">Kosongkan</button>
      </div>
    </aside>

    <BarcodeScanner v-if="scanning" @scan="handleScan" @close="scanning = false" />
    <ReceiptModal v-if="receipt" :receipt="receipt" :store-name="storeName" @close="receipt = null" />
  </section>
</template>