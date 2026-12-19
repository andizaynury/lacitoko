<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'
import ProductDetailModal from '../../components/ProductDetailModal.vue'
import { get, qs } from '../../api'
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
</script>

<template>
  <section class="space-y-4">
    <div v-if="fileUrl(cust.shop?.settings.store_banner ?? null)" class="overflow-hidden rounded-2xl"><img :src="fileUrl(cust.shop?.settings.store_banner ?? null)!" alt="Banner toko" class="h-36 w-full object-cover sm:h-52" /></div>
    <div v-if="!cust.me" class="flex flex-wrap items-center gap-3 rounded-2xl bg-brand-50 p-4">
      <div class="flex-1 text-sm"><b class="text-brand-700">Punya akun, dapat promo!</b><div class="text-slate-600">Pelanggan terdaftar berkesempatan mendapatkan kupon diskon dan promo khusus. Belanja tanpa akun juga tetap bisa.</div></div>
      <router-link to="/akun" class="btn-primary">Masuk / Daftar</router-link></div>
    <div v-if="coupons.length" class="flex gap-2 overflow-x-auto pb-1"><div v-for="c in coupons" :key="c.code" class="shrink-0 rounded-xl border border-dashed border-brand-500 bg-white px-3 py-2 text-xs">
      <div class="font-mono text-sm font-bold text-brand-700">{{ c.code }}</div><div>Diskon {{ couponText(c) }}</div><div v-if="c.members_only" class="text-amber-700">Khusus member</div></div></div>
    <div class="flex gap-2"><input v-model="q" class="input" type="search" placeholder="Cari produk…" aria-label="Cari produk" /></div>
    <div class="flex gap-2 overflow-x-auto pb-1" role="tablist" aria-label="Kategori">
      <button class="shrink-0 rounded-full border px-3 py-1 text-sm" :class="categoryId === '' ? 'border-brand-600 bg-brand-600 text-white' : 'bg-white'" @click="categoryId = ''">Semua</button>
      <button v-for="c in categories" :key="c.id" class="shrink-0 rounded-full border px-3 py-1 text-sm" :class="categoryId === c.id ? 'border-brand-600 bg-brand-600 text-white' : 'bg-white'" @click="categoryId = c.id">{{ c.name }}</button></div>
    <p v-if="loading && !products.length" class="text-sm text-slate-500">Memuat produk…</p>
    <p v-else-if="!products.length" class="card text-center text-sm text-slate-500">Produk tidak ditemukan. Coba kata kunci atau kategori lain.</p>
    <div class="grid grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-4">
      <article v-for="p in products" :key="p.id" class="card flex flex-col !p-3">
        <button class="mb-2 flex aspect-square w-full items-center justify-center overflow-hidden rounded-lg bg-slate-100 text-3xl text-slate-300" :aria-label="`Detail ${p.name}`" @click="detail = p">
          <img v-if="fileUrl(p.image_path)" :src="fileUrl(p.image_path)!" :alt="p.name" loading="lazy" class="h-full w-full object-cover" /><span v-else>{{ p.name.charAt(0) }}</span></button>
        <h3 class="line-clamp-2 text-sm font-medium leading-tight">{{ p.name }}</h3>
        <template v-if="unitOf(p)">
          <div class="mt-1 text-base font-bold text-brand-700">{{ rupiah(unitOf(p)!.price) }}</div>
          <select v-if="p.units.length > 1" v-model="chosen[p.id]" class="input mt-1 !py-1 text-xs" :aria-label="`Satuan ${p.name}`"><option v-for="u in p.units" :key="u.id" :value="u.id" :disabled="!u.available">{{ u.name }} — {{ rupiah(u.price) }}{{ u.available ? '' : ' (habis)' }}</option></select>
          <div v-else class="text-xs text-slate-400">{{ unitOf(p)!.name }}</div>
          <button class="btn-primary mt-2 !py-1.5 text-xs" :disabled="!unitOf(p)!.available" @click="add(p, unitOf(p)!)">{{ unitOf(p)!.available ? '+ Keranjang' : 'Stok habis' }}</button>
        </template></article>
    </div>
    <div v-if="products.length < total" class="text-center"><button class="btn-ghost" :disabled="loading" @click="page++; load(false)">{{ loading ? 'Memuat…' : 'Muat lebih banyak' }}</button></div>
    <ProductDetailModal v-if="detail" :product="detail" @close="detail = null" @add="(u, n) => add(detail!, u, n)" />
  </section>
</template>
