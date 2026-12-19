<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { api } from '@/lib/api'

const route = useRoute()
const order = ref<any>(null)
const error = ref('')
const proofFile = ref<File|null>(null)
const uploading = ref(false)

const fmt = (n:number) => 'Rp ' + (n||0).toLocaleString('id-ID')

async function load() {
  try { order.value = await api.get<any>(`/api/shop/orders/${route.params.code}`) }
  catch (e:any) { error.value = e.message }
}
onMounted(load)

async function uploadProof() {
  if (!proofFile.value || !order.value) return
  uploading.value = true
  try {
    const fd = new FormData()
    fd.append('proof', proofFile.value)
    await api.post(`/api/shop/orders/${order.value.code}/proof`, fd)
    await load()
    alert('Bukti terkirim. Menunggu verifikasi admin.')
  } catch (e:any) { alert(e.message) }
  finally { uploading.value = false }
}
</script>

<template>
  <div class="max-w-2xl mx-auto space-y-4">
    <h1 class="text-xl font-bold">Status Pesanan</h1>
    <div v-if="error" class="card p-4 text-rose-600">{{ error }}</div>
    <div v-if="order" class="card p-4 space-y-2 text-sm">
      <div class="text-lg font-semibold">{{ order.code }}</div>
      <div>{{ order.recipient_name }} · {{ order.recipient_phone }}</div>
      <div class="text-slate-600">{{ order.address }}</div>
      <div class="grid grid-cols-2 gap-2 pt-2">
        <div>Metode: <b class="uppercase">{{ order.payment_method }}</b></div>
        <div>Status bayar: <b>{{ order.payment_status }}</b></div>
        <div>Status pesanan: <b>{{ order.status }}</b></div>
        <div>Total: <b>{{ fmt(order.total) }}</b></div>
      </div>
      <ul class="divide-y pt-2">
        <li v-for="(it,i) in order.items" :key="i" class="py-1 flex justify-between">
          <span>{{ it.product_name_snapshot }} ({{ it.unit_name_snapshot }}) × {{ it.qty_input }}</span>
          <span>{{ fmt(it.subtotal) }}</span>
        </li>
      </ul>

      <div v-if="order.payment_method==='qris' && order.payment_status!=='paid' && order.payment_status!=='pending_verification'" class="pt-3 border-t">
        <p class="text-xs text-slate-500 mb-1">Silakan scan QRIS toko (lihat di halaman toko) lalu unggah bukti pembayaran.</p>
        <input type="file" accept="image/*,application/pdf" @change="(e:any)=>proofFile=e.target.files[0]" />
        <button class="btn-primary mt-2" :disabled="uploading || !proofFile" @click="uploadProof">
          {{ uploading ? 'Mengunggah…' : 'Unggah Bukti' }}
        </button>
      </div>
      <div v-if="order.payment_status==='pending_verification'" class="text-amber-600 text-xs pt-2">
        Bukti pembayaran sedang diverifikasi admin.
      </div>
    </div>
  </div>
</template>