<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { api } from '@/lib/api'
import type { Product, Category } from '@/types'

const products = ref<Product[]>([])
const categories = ref<Category[]>([])
const total = ref(0)
const q = ref('')
const catFilter = ref<number | ''>('')
const page = ref(1)
const loading = ref(false)
const editing = ref<Product | null>(null)
const unitDialog = ref<{ open:boolean; product?: Product }>({ open:false })

const emptyForm = () => ({ name:'', category_id:'', sku:'', barcode:'', base_unit:'pcs',
  min_stock_base:0, initial_stock:0, initial_cost_base:0 })
const form = ref<any>(emptyForm())

const fmt = (n:number) => 'Rp ' + (n||0).toLocaleString('id-ID')

async function load() {
  loading.value = true
  try {
    const params = new URLSearchParams({ page: String(page.value), per_page: '25' })
    if (q.value) params.set('q', q.value)
    if (catFilter.value) params.set('category_id', String(catFilter.value))
    const res = await api.get<{ items: Product[]; total: number }>(`/api/products?${params}`) as any
    products.value = (await api.get<Product[]>(`/api/products?${params}`)) as any
    // The api helper returns data only; capture meta from raw response not possible — fallback below
  } finally { loading.value = false }
}

// Simpler: fetch + read both data & meta
async function fetchList() {
  const params = new URLSearchParams({ page: String(page.value), per_page: '25' })
  if (q.value) params.set('q', q.value)
  if (catFilter.value) params.set('category_id', String(catFilter.value))
  const r = await fetch(`/api/products?${params}`, { credentials: 'include', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
  const j = await r.json()
  products.value = j.data || []
  total.value = j.meta?.total || 0
}

async function loadCats() { categories.value = await api.get<Category[]>('/api/categories') }
onMounted(() => { fetchList(); loadCats() })

async function save() {
  const payload = { ...form.value, category_id: form.value.category_id || null }
  if (editing.value) {
    await api.post(`/api/products/${editing.value.id}`, payload)
    editing.value = null
  } else {
    await api.post('/api/products', payload)
  }
  form.value = emptyForm()
  await fetchList()
}

async function edit(p: Product) {
  editing.value = p
  const full = await api.get<Product>(`/api/products/${p.id}`)
  form.value = {
    name: full.name, category_id: full.category_id || '', sku: full.sku || '',
    barcode: full.barcode || '', base_unit: full.base_unit,
    min_stock_base: full.min_stock_base, initial_stock: 0, initial_cost_base: 0
  }
}

async function del(p: Product) {
  if (!confirm(`Hapus ${p.name}?`)) return
  await api.del(`/api/products/${p.id}`)
  await fetchList()
}

async function addUnit() {
  if (!unitDialog.value.product) return
  const name = prompt('Nama satuan (mis. 1 ons, 1 bungkus)')
  const qty = Number(prompt('Jumlah konversi ke satuan dasar'))
  const price = Number(prompt('Harga jual untuk satuan ini (Rp)'))
  if (!name || !qty || !price) return
  await api.post(`/api/products/${unitDialog.value.product.id}/units`, { name, qty_in_base: qty, price })
  await fetchList()
}
</script>

<template>
  <div class="space-y-4">
    <div class="flex flex-wrap gap-2">
      <input v-model="q" class="input max-w-xs" placeholder="Cari nama / SKU…" @keyup.enter="fetchList" />
      <select v-model="catFilter" class="input max-w-xs" @change="fetchList">
        <option value="">Semua kategori</option>
        <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
      </select>
      <button class="btn-primary ml-auto" @click="editing=null; form=emptyForm()">+ Produk</button>
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
      <div class="card lg:col-span-2 overflow-x-auto">
        <table class="w-full text-sm">
          <thead class="bg-slate-50 text-slate-600">
            <tr><th class="text-left p-2">Nama</th><th class="p-2">Kategori</th>
                <th class="p-2">Stok dasar</th><th class="p-2">Modal/unit</th><th></th></tr>
          </thead>
          <tbody>
            <tr v-for="p in products" :key="p.id" class="border-t">
              <td class="p-2">
                <div class="font-medium">{{ p.name }}</div>
                <div class="text-xs text-slate-400">{{ p.sku }}</div>
              </td>
              <td class="p-2 text-center">{{ p.category_name || '-' }}</td>
              <td class="p-2 text-center">{{ p.stock_base }} {{ p.base_unit }}</td>
              <td class="p-2 text-center">{{ fmt(p.avg_cost_base) }}</td>
              <td class="p-2 text-right space-x-2 whitespace-nowrap">
                <button class="btn-ghost" @click="edit(p)">Edit</button>
                <button class="btn-ghost" @click="unitDialog={open:true, product:p}; addUnit()">+ Satuan</button>
                <button class="btn-danger" @click="del(p)">Hapus</button>
              </td>
            </tr>
            <tr v-if="!products.length"><td colspan="5" class="p-4 text-center text-slate-400">Belum ada produk</td></tr>
          </tbody>
        </table>
      </div>

      <form class="card p-4 space-y-2" @submit.prevent="save">
        <h3 class="font-semibold">{{ editing ? 'Edit' : 'Produk Baru' }}</h3>
        <div><label class="label">Nama</label><input v-model="form.name" class="input" required /></div>
        <div><label class="label">Kategori</label>
          <select v-model="form.category_id" class="input">
            <option value="">--</option>
            <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
          </select>
        </div>
        <div class="grid grid-cols-2 gap-2">
          <div><label class="label">SKU</label><input v-model="form.sku" class="input" /></div>
          <div><label class="label">Barcode</label><input v-model="form.barcode" class="input" /></div>
        </div>
        <div class="grid grid-cols-2 gap-2">
          <div><label class="label">Satuan dasar</label>
            <input v-model="form.base_unit" class="input" placeholder="pcs / gram / ml" /></div>
          <div><label class="label">Min stok</label>
            <input v-model.number="form.min_stock_base" type="number" step="0.001" class="input" /></div>
        </div>
        <template v-if="!editing">
          <div class="grid grid-cols-2 gap-2">
            <div><label class="label">Stok awal (opsional)</label>
              <input v-model.number="form.initial_stock" type="number" step="0.001" class="input" /></div>
            <div><label class="label">Modal/unit (Rp)</label>
              <input v-model.number="form.initial_cost_base" type="number" class="input" /></div>
          </div>
        </template>
        <div class="flex gap-2 pt-2">
          <button class="btn-primary flex-1">{{ editing ? 'Simpan' : 'Tambah' }}</button>
          <button v-if="editing" type="button" class="btn-ghost" @click="editing=null; form=emptyForm()">Batal</button>
        </div>
        <p class="text-xs text-slate-400">Menambah produk baru tanpa stok awal? Gunakan menu Stok Masuk untuk menambahkan.</p>
      </form>
    </div>
  </div>
</template>