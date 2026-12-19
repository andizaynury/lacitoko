<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { api } from '@/lib/api'
import type { Product } from '@/types'

const movements = ref<any[]>([])
const products = ref<Product[]>([])
const adjustForm = ref({ product_id:'', qty_delta:0, reason:'' })

async function load() {
  movements.value = await api.get<any[]>('/api/inventory/movements')
  const r = await fetch('/api/products?per_page=200', { credentials: 'include', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
  const j = await r.json(); products.value = j.data || []
}
onMounted(load)

async function adjust() {
  if (!adjustForm.value.product_id || !adjustForm.value.reason) return
  await api.post('/api/inventory/adjust', {
    product_id: Number(adjustForm.value.product_id),
    qty_delta: adjustForm.value.qty_delta,
    reason: adjustForm.value.reason,
  })
  adjustForm.value = { product_id:'', qty_delta:0, reason:'' }
  await load()
}
</script>

<template>
  <div class="grid gap-4 lg:grid-cols-3">
    <div class="card lg:col-span-2 p-4 overflow-x-auto">
      <h3 class="font-semibold mb-2">Riwayat Pergerakan Stok</h3>
      <table class="w-full text-sm">
        <thead class="bg-slate-50"><tr><th class="text-left p-2">Waktu</th><th>Produk</th>
          <th>Tipe</th><th>Qty</th><th>Sebelum</th><th>Sesudah</th></tr></thead>
        <tbody>
          <tr v-for="m in movements" :key="m.id" class="border-t">
            <td class="p-2 text-xs">{{ m.created_at }}</td>
            <td class="p-2">{{ m.product_name }}</td>
            <td class="p-2 text-center text-xs">{{ m.type }}</td>
            <td class="p-2 text-center">{{ m.qty_base }}</td>
            <td class="p-2 text-center">{{ m.stock_before_base }}</td>
            <td class="p-2 text-center">{{ m.stock_after_base }}</td>
          </tr>
          <tr v-if="!movements.length"><td colspan="6" class="p-4 text-center text-slate-400">Belum ada</td></tr>
        </tbody>
      </table>
    </div>
    <form class="card p-4 space-y-2" @submit.prevent="adjust">
      <h3 class="font-semibold">Penyesuaian Stok</h3>
      <div><label class="label">Produk</label>
        <select v-model="adjustForm.product_id" class="input" required>
          <option value="">-- pilih --</option>
          <option v-for="p in products" :key="p.id" :value="p.id">{{ p.name }} ({{ p.stock_base }} {{ p.base_unit }})</option>
        </select>
      </div>
      <div><label class="label">Δ Qty (boleh negatif)</label>
        <input v-model.number="adjustForm.qty_delta" type="number" step="0.001" class="input" required /></div>
      <div><label class="label">Alasan</label><input v-model="adjustForm.reason" class="input" required /></div>
      <button class="btn-primary w-full">Simpan Penyesuaian</button>
    </form>
  </div>
</template>