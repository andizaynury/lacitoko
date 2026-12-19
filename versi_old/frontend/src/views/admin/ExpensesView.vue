<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { api } from '@/lib/api'

const items = ref<any[]>([])
const form = ref({ title:'', amount: 0, expense_date: new Date().toISOString().slice(0,10), category_id:'', note:'' })
const from = ref(new Date(new Date().getFullYear(), new Date().getMonth(), 1).toISOString().slice(0,10))
const to = ref(new Date().toISOString().slice(0,10))
const fmt = (n:number) => 'Rp ' + (n||0).toLocaleString('id-ID')

async function load() {
  items.value = await api.get<any[]>(`/api/expenses?from=${from.value}&to=${to.value}`)
}
onMounted(load)

async function save() {
  await api.post('/api/expenses', { ...form.value, category_id: form.value.category_id || null })
  form.value = { title:'', amount:0, expense_date: new Date().toISOString().slice(0,10), category_id:'', note:'' }
  await load()
}
async function del(id:number) {
  if (!confirm('Hapus pengeluaran ini?')) return
  await api.del(`/api/expenses/${id}`); await load()
}
</script>

<template>
  <div class="grid gap-4 lg:grid-cols-3">
    <div class="card lg:col-span-2 p-4">
      <div class="flex gap-2 items-end mb-3">
        <div><label class="label">Dari</label><input v-model="from" type="date" class="input" /></div>
        <div><label class="label">Sampai</label><input v-model="to" type="date" class="input" /></div>
        <button class="btn-primary" @click="load">Terapkan</button>
      </div>
      <table class="w-full text-sm">
        <thead class="bg-slate-50"><tr><th class="text-left p-2">Judul</th><th>Kategori</th>
          <th>Jumlah</th><th>Tanggal</th><th></th></tr></thead>
        <tbody>
          <tr v-for="e in items" :key="e.id" class="border-t">
            <td class="p-2">{{ e.title }}</td>
            <td class="p-2 text-center text-xs">{{ e.category_name || '-' }}</td>
            <td class="p-2 text-center">{{ fmt(e.amount) }}</td>
            <td class="p-2 text-center text-xs">{{ e.expense_date }}</td>
            <td class="p-2 text-right"><button class="btn-ghost" @click="del(e.id)">Hapus</button></td>
          </tr>
          <tr v-if="!items.length"><td colspan="5" class="p-4 text-center text-slate-400">Belum ada</td></tr>
        </tbody>
      </table>
    </div>
    <form class="card p-4 space-y-2" @submit.prevent="save">
      <h3 class="font-semibold">Tambah Pengeluaran</h3>
      <div><label class="label">Judul</label><input v-model="form.title" class="input" required /></div>
      <div><label class="label">Jumlah</label><input v-model.number="form.amount" type="number" class="input" required /></div>
      <div><label class="label">Tanggal</label><input v-model="form.expense_date" type="date" class="input" required /></div>
      <div><label class="label">Catatan</label><input v-model="form.note" class="input" /></div>
      <button class="btn-primary w-full">Simpan</button>
    </form>
  </div>
</template>