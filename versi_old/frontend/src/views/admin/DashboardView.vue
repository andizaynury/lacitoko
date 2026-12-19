<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import { api } from '@/lib/api'
import type { DashboardData } from '@/types'

const from = ref(new Date(new Date().getFullYear(), new Date().getMonth(), 1).toISOString().slice(0,10))
const to = ref(new Date().toISOString().slice(0,10))
const data = ref<DashboardData | null>(null)
const loading = ref(false)

const fmt = (n:number) => 'Rp ' + (n || 0).toLocaleString('id-ID')

async function load() {
  loading.value = true
  try { data.value = await api.get<DashboardData>(`/api/dashboard?from=${from.value}&to=${to.value}`) }
  finally { loading.value = false }
}
onMounted(load)

const quickRanges = [
  { label: 'Hari ini', fn: () => { const t = new Date().toISOString().slice(0,10); from.value = t; to.value = t } },
  { label: '7 hari',  fn: () => { to.value = new Date().toISOString().slice(0,10); from.value = new Date(Date.now()-6*864e5).toISOString().slice(0,10) } },
  { label: 'Bulan ini', fn: () => { const d = new Date(); from.value = new Date(d.getFullYear(), d.getMonth(), 1).toISOString().slice(0,10); to.value = d.toISOString().slice(0,10) } },
]
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-wrap items-end gap-3">
      <div>
        <label class="label">Dari</label>
        <input v-model="from" type="date" class="input" />
      </div>
      <div>
        <label class="label">Sampai</label>
        <input v-model="to" type="date" class="input" />
      </div>
      <button class="btn-primary" @click="load">Terapkan</button>
      <div class="flex gap-2 ml-auto">
        <button v-for="r in quickRanges" :key="r.label" class="btn-ghost" @click="r.fn(); load()">{{ r.label }}</button>
      </div>
    </div>

    <div v-if="data" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
      <div class="card p-4"><div class="text-xs text-slate-500">Omzet</div>
        <div class="text-xl font-bold">{{ fmt(data.summary.revenue) }}</div></div>
      <div class="card p-4"><div class="text-xs text-slate-500">HPP</div>
        <div class="text-xl font-bold">{{ fmt(data.summary.hpp) }}</div></div>
      <div class="card p-4"><div class="text-xs text-slate-500">Laba Kotor</div>
        <div class="text-xl font-bold text-emerald-600">{{ fmt(data.summary.profit_gross) }}</div></div>
      <div class="card p-4"><div class="text-xs text-slate-500">Laba Bersih</div>
        <div class="text-xl font-bold text-brand-700">{{ fmt(data.summary.profit_net) }}</div></div>
      <div class="card p-4"><div class="text-xs text-slate-500">Pengeluaran</div>
        <div class="text-xl font-bold">{{ fmt(data.summary.expenses) }}</div></div>
      <div class="card p-4"><div class="text-xs text-slate-500">Transaksi</div>
        <div class="text-xl font-bold">{{ data.summary.transactions }}</div></div>
      <div class="card p-4"><div class="text-xs text-slate-500">Item terjual</div>
        <div class="text-xl font-bold">{{ data.summary.items_sold }}</div></div>
      <div class="card p-4"><div class="text-xs text-slate-500">Rata-rata/transaksi</div>
        <div class="text-xl font-bold">{{ fmt(data.summary.avg_transaction) }}</div></div>
    </div>

    <div v-if="data" class="grid gap-4 lg:grid-cols-2">
      <div class="card p-4">
        <h3 class="font-semibold mb-2">Produk Terlaris</h3>
        <div v-if="!data.summary.top_products.length" class="text-sm text-slate-400">Belum ada data</div>
        <ul class="divide-y text-sm">
          <li v-for="p in data.summary.top_products" :key="p.name" class="py-2 flex justify-between">
            <span>{{ p.name }}</span><span class="text-slate-500">{{ p.qty }} · {{ fmt(p.revenue) }}</span>
          </li>
        </ul>
      </div>
      <div class="card p-4">
        <h3 class="font-semibold mb-2">Stok Rendah</h3>
        <div v-if="!data.summary.low_stock.length" class="text-sm text-slate-400">Aman</div>
        <ul class="divide-y text-sm">
          <li v-for="p in data.summary.low_stock" :key="p.id" class="py-2 flex justify-between">
            <span>{{ p.name }}</span>
            <span class="text-rose-600">{{ p.stock_base }} / min {{ p.min_stock_base }} {{ p.base_unit }}</span>
          </li>
        </ul>
      </div>
    </div>
  </div>
</template>