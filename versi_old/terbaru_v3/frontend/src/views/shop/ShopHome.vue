<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import ProductDetailModal from '../../components/ProductDetailModal.vue'
import { get, qs } from '../../api'
import { ALL_LOOK, categoryLook, displayStoreName } from '../../categoryStyle'
import { fileUrl, rupiah } from '../../format'
import { useCart } from '../../stores/cart'
import { useCustomer } from '../../stores/customer'
import { useUi } from '../../stores/ui'
import type { Category, Paged, PublicCoupon, ShopProduct, ShopUnit } from '../../types'

const cart = useCart()
const cust = useCustomer()
const ui = useUi()
const q = ref('')
const categoryId = ref<number | ''>('')
const categories = ref<Category[]>([])
const products = ref<ShopProduct[]>([])
const total = ref(0)
const page = ref(1)
const loading = ref(false)
const detail = ref<ShopProduct | null>(null)
const coupons = ref<PublicCoupon[]>([])
const chosen = ref<Record<number, number>>({})

async function load(reset: boolean): Promise<void> {
  if (reset) { page.value = 1; products.value = [] }
  loading.value = true
  try {
    const r = await get<Paged<ShopProduct>>('/api/shop/products' + qs({ q: q.value, category_id: categoryId.value, page: page.value, per_page: 24 }))
    products.value = reset ? r.items : [...products.value, ...r.items]; total.value = r.total
    // satuan terpilih awal = satuan utama yang tersedia (agar <select> tidak tampil kosong)
    for (const p of r.items) chosen.value[p.id] ??= (p.units.find((u) => u.available) ?? p.units[0])?.id
  } catch (e) { ui.error(e instanceof Error ? e.message : 'Gagal memuat produk') } finally { loading.value = false }
}
let timer: ReturnType<typeof setTimeout> | undefined
watch([q, categoryId], () => { clearTimeout(timer); timer = setTimeout(() => load(true), 300) })
onMounted(async () => {
  load(true)
  categories.value = await get<Category[]>('/api/shop/categories').catch(() => [])
  coupons.value = await get<PublicCoupon[]>('/api/shop/coupons').catch(() => [])
})
const unitOf = (p: ShopProduct): ShopUnit | undefined => p.units.find((u) => u.id === chosen.value[p.id]) ?? p.units.find((u) => u.available) ?? p.units[0]
function add(p: ShopProduct, u: ShopUnit, qty = 1): void { cart.add(p, u, qty); ui.ok(`${p.name} (${u.name}) masuk keranjang`); detail.value = null }
const couponText = (c: PublicCoupon): string => (c.type === 'percent' ? `${c.value}%` : rupiah(c.value)) + (c.min_order ? ` min. belanja ${rupiah(c.min_order)}` : '')
const storeName = computed(() => displayStoreName(cust.shop?.settings.store_name))
const hours = computed(() => { const h = cust.shop?.settings.opening_hours; return h && h !== '{}' ? h : '' })
const freeZones = computed(() => (cust.shop?.zones ?? []).filter((z) => z.free_shipping).map((z) => z.name))
const hasCod = computed(() => !!cust.shop?.settings.cod_note?.trim())
const hasQris = computed(() => !!cust.shop?.settings.qris_image?.trim())
const firstLine = (t?: string | null): string => (t ?? '').split(/\r?\n/)[0].trim()
</script>

<template>
  <section class="space-y-4">
    <div v-if="fileUrl(cust.shop?.settings.store_banner ?? null)" class="overflow-hidden rounded-2xl"><img :src="fileUrl(cust.shop?.settings.store_banner ?? null)!" alt="Banner toko" class="h-36 w-full object-cover sm:h-52" /></div>

    <!-- Sambutan toko -->
    <div class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm">
      <div class="awning-stripe" aria-hidden="true"></div>
      <div class="scallop-edge -mt-px" aria-hidden="true"></div>
      <div class="px-4 pb-4 pt-2">
        <h1 class="text-2xl font-extrabold leading-tight text-brand-800">Belanja di {{ storeName }}</h1>
        <p class="text-sm text-stone-600">Sembako, sayur, ikan &amp; daging segar, gas dan galon — lengkap dalam satu toko.</p>
        <div class="hide-scroll mt-3 flex gap-2 overflow-x-auto text-xs font-semibold">
          <span v-if="freeZones.length" class="shrink-0 rounded-full bg-brand-50 px-3 py-1 text-brand-700">🚚 Gratis ongkir {{ freeZones.join(', ') }}</span>
          <span v-if="hours" class="shrink-0 rounded-full bg-sun-50 px-3 py-1 text-sun-700">🕒 {{ hours }}</span>
          <span v-if="hasCod" class="shrink-0 rounded-full bg-awning-50 px-3 py-1 text-awning-600">💵 Bayar di tempat (COD)</span>
          <span v-if="hasQris" class="shrink-0 rounded-full bg-stone-100 px-3 py-1 text-stone-700">📱 QRIS</span></div>
      </div>
    </div>

    <div v-if="!cust.me" class="flex flex-wrap items-center gap-3 rounded-2xl border border-sun-500/30 bg-sun-50 p-4">
      <div class="flex-1 text-sm"><b class="text-brand-800">Punya akun, dapat promo!</b><div class="text-stone-600">Pelanggan terdaftar berkesempatan mendapatkan kupon diskon dan promo khusus. Belanja tanpa akun juga tetap bisa.</div></div>
      <router-link to="/akun" class="btn-primary">Masuk / Daftar</router-link></div>
    <div v-if="coupons.length" class="hide-scroll flex gap-2 overflow-x-auto pb-1"><div v-for="c in coupons" :key="c.code" class="shrink-0 rounded-xl border border-dashed border-awning-500 bg-awning-50 px-3 py-2 text-xs">
      <div class="font-mono text-sm font-bold text-awning-600">{{ c.code }}</div><div class="text-stone-700">Diskon {{ couponText(c) }}</div><div v-if="c.members_only" class="font-semibold text-sun-700">Khusus member</div></div></div>

    <div class="relative"><svg viewBox="0 0 24 24" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
      <input v-model="q" class="input !rounded-full !py-2.5 !pl-9" type="search" placeholder="Cari beras, sayur, ikan, gas…" aria-label="Cari produk" /></div>

    <!-- Kategori -->
    <div class="hide-scroll -mx-4 flex gap-3 overflow-x-auto px-4 pb-1" role="tablist" aria-label="Kategori">
      <button class="flex w-[68px] shrink-0 flex-col items-center gap-1" role="tab" :aria-selected="categoryId === ''" @click="categoryId = ''">
        <span class="flex h-14 w-14 items-center justify-center rounded-2xl text-2xl transition" :class="[ALL_LOOK.tint, categoryId === '' ? 'ring-2 ring-brand-600' : 'ring-1 ring-stone-200']">{{ ALL_LOOK.icon }}</span>
        <span class="text-[11px] leading-tight" :class="categoryId === '' ? 'font-bold text-brand-700' : 'font-semibold text-stone-600'">Semua</span></button>
      <button v-for="c in categories" :key="c.id" class="flex w-[68px] shrink-0 flex-col items-center gap-1" role="tab" :aria-selected="categoryId === c.id" @click="categoryId = c.id">
        <span class="flex h-14 w-14 items-center justify-center rounded-2xl text-2xl transition" :class="[categoryLook(c.name).tint, categoryId === c.id ? 'ring-2 ring-brand-600' : 'ring-1 ring-stone-200']">{{ categoryLook(c.name).icon }}</span>
        <span class="line-clamp-2 text-center text-[11px] leading-tight" :class="categoryId === c.id ? 'font-bold text-brand-700' : 'font-semibold text-stone-600'">{{ c.name }}</span></button></div>

    <p v-if="loading && !products.length" class="text-sm text-stone-500">Memuat produk…</p>
    <p v-else-if="!products.length" class="card text-center text-sm text-stone-500">Produk tidak ditemukan. Coba kata kunci atau kategori lain.</p>
    <div class="grid grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-4">
      <article v-for="p in products" :key="p.id" class="card flex flex-col !p-2.5">
        <button class="relative mb-2 flex aspect-square w-full items-center justify-center overflow-hidden rounded-xl text-4xl" :class="categoryLook(p.category_name).tint" :aria-label="`Detail ${p.name}`" @click="detail = p">
          <img v-if="fileUrl(p.image_path)" :src="fileUrl(p.image_path)!" :alt="p.name" loading="lazy" class="h-full w-full object-cover" /><span v-else>{{ categoryLook(p.category_name).icon }}</span>
          <span v-if="!p.units.some((u) => u.available)" class="absolute inset-0 flex items-center justify-center bg-stone-900/45 text-xs font-bold text-white">Stok habis</span></button>
        <h3 class="line-clamp-2 text-sm font-bold leading-tight text-stone-800">{{ p.name }}</h3>
        <p v-if="firstLine(p.description)" class="mt-0.5 line-clamp-1 text-[11px] text-stone-500">{{ firstLine(p.description) }}</p>
        <template v-if="unitOf(p)">
          <div class="mt-1 text-base font-extrabold text-brand-700">{{ rupiah(unitOf(p)!.price) }}</div>
          <div v-if="p.units.length > 1" class="mt-1 flex flex-wrap gap-1" role="radiogroup" :aria-label="`Satuan ${p.name}`">
            <button v-for="u in p.units" :key="u.id" type="button" role="radio" :aria-checked="u.id === chosen[p.id]" :disabled="!u.available" class="rounded-full border px-2 py-0.5 text-[11px] font-semibold transition disabled:cursor-not-allowed disabled:line-through disabled:opacity-40" :class="u.id === chosen[p.id] ? 'border-brand-600 bg-brand-600 text-white' : 'border-stone-300 bg-white text-stone-600'" @click="chosen[p.id] = u.id">{{ u.name }}</button></div>
          <div v-else class="mt-1 text-[11px] font-semibold text-stone-400">per {{ unitOf(p)!.name }}</div>
          <button class="btn-primary mt-2 !py-1.5 text-xs" :disabled="!unitOf(p)!.available" @click="add(p, unitOf(p)!)"><template v-if="unitOf(p)!.available"><svg viewBox="0 0 24 24" class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>Tambah</template><template v-else>Stok habis</template></button>
        </template></article>
    </div>
    <div v-if="products.length < total" class="text-center"><button class="btn-ghost" :disabled="loading" @click="page++; load(false)">{{ loading ? 'Memuat…' : 'Muat lebih banyak' }}</button></div>
    <ProductDetailModal v-if="detail" :product="detail" @close="detail = null" @add="(u, n) => add(detail!, u, n)" />

    <!-- Bar keranjang melayang -->
    <div v-if="cart.count && !detail" class="pointer-events-none fixed inset-x-0 bottom-[calc(4.25rem+env(safe-area-inset-bottom))] z-30 flex justify-center px-4 md:bottom-4">
      <router-link to="/keranjang" class="pointer-events-auto flex w-full max-w-md items-center gap-3 rounded-2xl bg-brand-600 px-4 py-3 text-white shadow-lg shadow-brand-800/30 transition hover:bg-brand-700 active:scale-[0.99]">
        <span class="flex h-8 min-w-[32px] items-center justify-center rounded-full bg-awning-500 px-2 text-sm font-bold">{{ cart.count }}</span>
        <span class="flex-1 text-sm font-semibold">Lihat keranjang</span>
        <span class="text-sm font-extrabold">{{ rupiah(cart.localSubtotal) }}</span></router-link></div>
  </section>
</template>
