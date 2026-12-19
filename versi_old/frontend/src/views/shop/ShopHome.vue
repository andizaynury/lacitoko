<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { api } from '@/lib/api'
import { useCart } from '@/stores/cart'
import type { Category } from '@/types'

const products = ref<any[]>([])
const categories = ref<Category[]>([])
const settings = ref<any>({})
const q = ref('')
const catFilter = ref<number|''>('')
const cart = useCart()
const fmt = (n:number) => 'Rp ' + (n||0).toLocaleString('id-ID')

async function load() {
  const params = new URLSearchParams()
  if (q.value) params.set('q', q.value)
  if (catFilter.value) params.set('category_id', String(catFilter.value))
  products.value = await api.get<any[]>(`/api/shop/products?${params}`)
}
async function loadMeta() {
  categories.value = await api.get<Category[]>('/api/shop/categories')
  settings.value = await api.get<any>('/api/shop/settings')
}
async function addSimple(p: any) {
  const full = await api.get<any>(`/api/shop/products/${p.id}`)
  const unit = full.units[0]
  if (!unit) return
  cart.add({
    product_id: full.id, unit_id: unit.id,
    product_name: full.name, unit_name: unit.name,
    qty: 1, price: unit.price, qty_in_base: unit.qty_in_base,
  })
  alert('Ditambahkan ke keranjang')
}
onMounted(() => { load(); loadMeta() })
</script>

<template>
  <div class="space-y-6">
    <div class="rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 text-white p-6">
      <h1 class="text-2xl font-bold">{{ settings.store_name || 'LaciToko' }}</h1>
      <p class="opacity-90 text-sm mt-1">{{ settings.store_tagline || 'Toko kelontong modern' }}</p>
    </div>

    <div class="flex gap-2">
      <input v-model="q" class="input" placeholder="Cari produk…" @keyup.enter="load" />
      <select v-model="catFilter" class="input max-w-xs" @change="load">
        <option value="">Semua kategori</option>
        <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
      </select>
      <button class="btn-primary" @click="load">Cari</button>
    </div>

    <div class="grid gap-3 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
      <div v-for="p in products" :key="p.id" class="card overflow-hidden">
        <div class="aspect-square bg-slate-100 flex items-center justify-center text-slate-400">
          <img v-if="p.image_path" :src="p.image_path" class="object-cover w-full h-full" />
          <span v-else>foto</span>
        </div>
        <div class="p-3">
          <div class="font-medium text-sm">{{ p.name }}</div>
          <div class="text-xs text-slate-400">{{ p.category_name }}</div>
          <div class="text-brand-600 font-semibold mt-1">{{ fmt(p.min_price || 0) }}</div>
          <button class="btn-primary w-full mt-2" @click="addSimple(p)">+ Keranjang</button>
        </div>
      </div>
      <div v-if="!products.length" class="col-span-full text-center py-8 text-slate-400">Tidak ada produk</div>
    </div>
  </div>
</template>