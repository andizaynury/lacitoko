<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { api } from '@/lib/api'

const settings = ref<Record<string,string>>({})
const saved = ref(false)

async function load() { settings.value = await api.get<any>('/api/settings') }
async function save() {
  await api.post('/api/settings', settings.value)
  saved.value = true
  setTimeout(() => saved.value = false, 2000)
}
onMounted(load)
</script>

<template>
  <form class="card p-4 max-w-2xl space-y-3" @submit.prevent="save">
    <h3 class="font-semibold">Pengaturan Toko</h3>
    <div><label class="label">Nama Toko</label>
      <input v-model="settings.store_name" class="input" /></div>
    <div><label class="label">Tagline</label>
      <input v-model="settings.store_tagline" class="input" /></div>
    <div><label class="label">Alamat</label>
      <textarea v-model="settings.store_address" class="input"></textarea></div>
    <div><label class="label">Telepon</label>
      <input v-model="settings.store_phone" class="input" /></div>
    <div><label class="label">Area Gratis Ongkir</label>
      <input v-model="settings.free_shipping_area" class="input" /></div>
    <div><label class="label">Min Order (Rp)</label>
      <input v-model="settings.min_order" class="input" /></div>
    <div><label class="label">Jam Operasional</label>
      <input v-model="settings.operational_hours" class="input" /></div>
    <button class="btn-primary">Simpan</button>
    <span v-if="saved" class="ml-2 text-sm text-emerald-600">Tersimpan</span>
  </form>
</template>