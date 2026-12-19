<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useCart } from '@/stores/cart'
import { api } from '@/lib/api'

const cart = useCart()
const router = useRouter()
const form = ref({
  recipient_name: '', recipient_phone: '', address: '', note: '',
  payment_method: 'cod' as 'cod'|'qris', lat: null as number | null, lng: null as number | null,
})
const error = ref('')
const loading = ref(false)
const fmt = (n:number) => 'Rp ' + (n||0).toLocaleString('id-ID')

function useMyLocation() {
  if (!navigator.geolocation) return alert('Geolocation tidak didukung')
  navigator.geolocation.getCurrentPosition(
    (p) => { form.value.lat = p.coords.latitude; form.value.lng = p.coords.longitude
             alert(`Lokasi: ${p.coords.latitude.toFixed(5)}, ${p.coords.longitude.toFixed(5)}`) },
    (e) => alert('Gagal mengambil lokasi: ' + e.message)
  )
}

async function submit() {
  error.value = ''; loading.value = true
  try {
    const res = await api.post<any>('/api/shop/orders', {
      ...form.value,
      items: cart.lines.map(l => ({ product_id: l.product_id, unit_id: l.unit_id, qty: l.qty })),
    })
    cart.clear()
    router.push(`/shop/track/${res.code}`)
  } catch (e:any) { error.value = e.message }
  finally { loading.value = false }
}
</script>

<template>
  <form class="card p-4 space-y-3 max-w-xl mx-auto" @submit.prevent="submit">
    <h1 class="text-xl font-bold">Checkout</h1>
    <div><label class="label">Nama penerima</label>
      <input v-model="form.recipient_name" class="input" required /></div>
    <div><label class="label">Telepon</label>
      <input v-model="form.recipient_phone" class="input" required /></div>
    <div><label class="label">Alamat lengkap</label>
      <textarea v-model="form.address" class="input" rows="3" required></textarea>
      <button type="button" class="btn-ghost text-xs mt-1" @click="useMyLocation">📍 Gunakan lokasi saya</button>
      <div v-if="form.lat !== null" class="text-xs text-emerald-600 mt-1">
        Koordinat: {{ form.lat }}, {{ form.lng }}
      </div>
    </div>
    <div><label class="label">Catatan</label>
      <input v-model="form.note" class="input" /></div>
    <div>
      <label class="label">Metode pembayaran</label>
      <select v-model="form.payment_method" class="input">
        <option value="cod">COD (bayar saat diterima)</option>
        <option value="qris">QRIS (transfer, unggah bukti)</option>
      </select>
    </div>
    <div class="border-t pt-3 text-sm">
      <div class="flex justify-between"><span>Subtotal</span><span>{{ fmt(cart.subtotal) }}</span></div>
      <div class="flex justify-between font-bold"><span>Total</span><span>{{ fmt(cart.subtotal) }}</span></div>
    </div>
    <div v-if="error" class="text-sm text-rose-600">{{ error }}</div>
    <button class="btn-primary w-full" :disabled="loading || !cart.lines.length">
      {{ loading ? 'Mengirim…' : 'Buat Pesanan' }}
    </button>
  </form>
</template>