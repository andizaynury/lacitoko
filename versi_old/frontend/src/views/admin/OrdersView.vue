<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { api } from '@/lib/api'
import type { Order } from '@/types'

const orders = ref<Order[]>([])
const selected = ref<any>(null)
const fmt = (n:number) => 'Rp ' + (n||0).toLocaleString('id-ID')

async function load() { orders.value = await api.get<Order[]>('/api/orders') }
onMounted(load)

async function detail(id: number) { selected.value = await api.get<any>(`/api/orders/${id}`) }
async function verify(id:number) { await api.post(`/api/orders/${id}/verify-payment`); await load(); selected.value = null }
async function reject(id:number) {
  const reason = prompt('Alasan penolakan') || 'Bukti tidak valid'
  await api.post(`/api/orders/${id}/reject-payment`, { reason })
  await load(); selected.value = null
}
async function setStatus(id:number, status:string) {
  await api.post(`/api/orders/${id}/status`, { status })
  await load(); if (selected.value?.id === id) await detail(id)
}
</script>

<template>
  <div class="grid gap-4 lg:grid-cols-3">
    <div class="card lg:col-span-2 overflow-x-auto">
      <table class="w-full text-sm">
        <thead class="bg-slate-50"><tr>
          <th class="text-left p-2">Kode</th><th>Penerima</th><th>Total</th>
          <th>Bayar</th><th>Status</th><th></th>
        </tr></thead>
        <tbody>
          <tr v-for="o in orders" :key="o.id" class="border-t">
            <td class="p-2 font-mono text-xs">{{ o.code }}</td>
            <td class="p-2">{{ o.recipient_name }}<div class="text-xs text-slate-400">{{ o.recipient_phone }}</div></td>
            <td class="p-2 text-center">{{ fmt(o.total) }}</td>
            <td class="p-2 text-center text-xs uppercase">{{ o.payment_method }} · {{ o.payment_status }}</td>
            <td class="p-2 text-center text-xs">{{ o.status }}</td>
            <td class="p-2 text-right"><button class="btn-ghost" @click="detail(o.id)">Detail</button></td>
          </tr>
          <tr v-if="!orders.length"><td colspan="6" class="p-4 text-center text-slate-400">Belum ada pesanan</td></tr>
        </tbody>
      </table>
    </div>
    <div v-if="selected" class="card p-4 space-y-2 text-sm">
      <h3 class="font-semibold">{{ selected.code }}</h3>
      <div class="text-slate-500">{{ selected.recipient_name }} · {{ selected.recipient_phone }}</div>
      <div>{{ selected.address }}</div>
      <div class="border-t pt-2">
        <div v-for="(it, i) in selected.items" :key="i" class="flex justify-between text-xs py-1">
          <span>{{ it.product_name_snapshot }} ({{ it.unit_name_snapshot }}) × {{ it.qty_input }}</span>
          <span>{{ fmt(it.subtotal) }}</span>
        </div>
        <div class="flex justify-between font-semibold pt-2 border-t mt-2">
          <span>Total</span><span>{{ fmt(selected.total) }}</span>
        </div>
      </div>
      <div v-if="selected.payment?.proof_path" class="pt-2">
        <a :href="selected.payment.proof_path" target="_blank" class="text-brand-600 underline text-xs">Lihat bukti pembayaran</a>
      </div>
      <div class="flex flex-wrap gap-2 pt-2">
        <button v-if="selected.payment_status==='pending_verification'" class="btn-primary"
                @click="verify(selected.id)">Verifikasi</button>
        <button v-if="selected.payment_status==='pending_verification'" class="btn-danger"
                @click="reject(selected.id)">Tolak</button>
        <button class="btn-ghost" @click="setStatus(selected.id,'preparing')">Siapkan</button>
        <button class="btn-ghost" @click="setStatus(selected.id,'delivering')">Kirim</button>
        <button class="btn-primary" @click="setStatus(selected.id,'completed')">Selesai</button>
        <button class="btn-danger" @click="setStatus(selected.id,'cancelled')">Batalkan</button>
      </div>
    </div>
  </div>
</template>