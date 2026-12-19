<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { api } from '@/lib/api'
import type { Sale } from '@/types'

const sales = ref<Sale[]>([])
const from = ref(new Date(Date.now() - 6*864e5).toISOString().slice(0,10))
const to = ref(new Date().toISOString().slice(0,10))
const fmt = (n:number) => 'Rp ' + (n||0).toLocaleString('id-ID')

async function load() {
  const r = await fetch(`/api/sales?from=${from.value}&to=${to.value}`, {
    credentials: 'include', headers: { 'X-Requested-With': 'XMLHttpRequest' }
  })
  const j = await r.json(); sales.value = j.data || []
}
onMounted(load)
</script>

<template>
  <div class="space-y-4">
    <div class="flex gap-2 items-end">
      <div><label class="label">Dari</label><input v-model="from" type="date" class="input" /></div>
      <div><label class="label">Sampai</label><input v-model="to" type="date" class="input" /></div>
      <button class="btn-primary" @click="load">Terapkan</button>
    </div>
    <div class="card overflow-x-auto">
      <table class="w-full text-sm">
        <thead class="bg-slate-50"><tr>
          <th class="text-left p-2">Kode</th><th class="p-2">Tanggal</th>
          <th class="p-2">Total</th><th class="p-2">HPP</th><th class="p-2">Laba Kotor</th>
          <th class="p-2">Metode</th><th class="p-2">Status</th><th class="p-2">Kasir</th>
        </tr></thead>
        <tbody>
          <tr v-for="s in sales" :key="s.id" class="border-t text-center">
            <td class="p-2 text-left font-mono text-xs">{{ s.code }}</td>
            <td class="p-2">{{ s.created_at }}</td>
            <td class="p-2">{{ fmt(s.total) }}</td>
            <td class="p-2">{{ fmt(s.hpp_total) }}</td>
            <td class="p-2 text-emerald-600">{{ fmt(s.profit_gross) }}</td>
            <td class="p-2 uppercase text-xs">{{ s.payment_method }}</td>
            <td class="p-2">{{ s.status }}</td>
            <td class="p-2">{{ s.kasir_name }}</td>
          </tr>
          <tr v-if="!sales.length"><td colspan="8" class="p-4 text-center text-slate-400">Belum ada transaksi</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</template>