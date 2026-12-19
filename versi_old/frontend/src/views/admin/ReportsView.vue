<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { api } from '@/lib/api'

const from = ref(new Date(new Date().getFullYear(), new Date().getMonth(), 1).toISOString().slice(0,10))
const to = ref(new Date().toISOString().slice(0,10))
const summary = ref<any>(null)
const products = ref<any[]>([])
const fmt = (n:number) => 'Rp ' + (n||0).toLocaleString('id-ID')

async function load() {
  const [s, p] = await Promise.all([
    api.get<any>(`/api/reports/summary?from=${from.value}&to=${to.value}`),
    api.get<any[]>(`/api/reports/products?from=${from.value}&to=${to.value}`)
  ])
  summary.value = s
  products.value = p
}
onMounted(load)

function exportCsv() {
  window.location.href = `/api/reports/export?from=${from.value}&to=${to.value}`
}
</script>

<template>
  <div class="space-y-6">
    <div class="flex gap-2 items-end">
      <div><label class="label">Dari</label><input v-model="from" type="date" class="input" /></div>
      <div><label class="label">Sampai</label><input v-model="to" type="date" class="input" /></div>
      <button class="btn-primary" @click="load">Terapkan</button>
      <button class="btn-ghost ml-auto" @click="exportCsv">Ekspor CSV</button>
    </div>

    <div v-if="summary" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
      <div class="card p-4"><div class="text-xs text-slate-500">Omzet</div><div class="text-xl font-bold">{{ fmt(summary.revenue) }}</div></div>
      <div class="card p-4"><div class="text-xs text-slate-500">HPP</div><div class="text-xl font-bold">{{ fmt(summary.hpp) }}</div></div>
      <div class="card p-4"><div class="text-xs text-slate-500">Laba Kotor</div><div class="text-xl font-bold text-emerald-600">{{ fmt(summary.profit_gross) }}</div></div>
      <div class="card p-4"><div class="text-xs text-slate-500">Laba Bersih</div><div class="text-xl font-bold text-brand-700">{{ fmt(summary.profit_net) }}</div></div>
    </div>

    <div class="card p-4">
      <h3 class="font-semibold mb-2">Keuntungan per Produk</h3>
      <div class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead class="bg-slate-50"><tr>
            <th class="p-2 text-left">Produk</th><th>Qty</th><th>Omzet</th><th>HPP</th><th>Laba</th>
          </tr></thead>
          <tbody>
            <tr v-for="p in products" :key="p.product_id" class="border-t text-center">
              <td class="p-2 text-left">{{ p.name }}</td>
              <td class="p-2">{{ p.qty_sold }}</td>
              <td class="p-2">{{ fmt(Number(p.gross_revenue)) }}</td>
              <td class="p-2">{{ fmt(Number(p.hpp)) }}</td>
              <td class="p-2 text-emerald-600">{{ fmt(Number(p.profit)) }}</td>
            </tr>
            <tr v-if="!products.length"><td colspan="5" class="p-4 text-center text-slate-400">Belum ada penjualan</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>