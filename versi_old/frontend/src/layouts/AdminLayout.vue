<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { RouterLink, RouterView, useRouter } from 'vue-router'
import { useAuth } from '@/stores/auth'
import { api } from '@/lib/api'

const auth = useAuth()
const router = useRouter()
const unread = ref(0)
const menuOpen = ref(false)

const nav = [
  { to: '/admin/dashboard', label: 'Dashboard' },
  { to: '/admin/pos',       label: 'Kasir (POS)' },
  { to: '/admin/products',  label: 'Produk' },
  { to: '/admin/inventory', label: 'Stok' },
  { to: '/admin/sales',     label: 'Transaksi' },
  { to: '/admin/orders',    label: 'Pesanan Online' },
  { to: '/admin/reports',   label: 'Laporan' },
  { to: '/admin/expenses',  label: 'Pengeluaran' },
  { to: '/admin/settings',  label: 'Pengaturan' },
]

async function refreshNotif() {
  try {
    const d = await api.get<{unread:number}>('/api/notifications')
    unread.value = d.unread
  } catch {}
}
async function doLogout() {
  await auth.logout()
  router.push('/login')
}
onMounted(() => {
  auth.fetchMe()
  refreshNotif()
  setInterval(refreshNotif, 30_000)   // simple polling
})
</script>

<template>
  <div class="min-h-screen flex">
    <aside class="hidden md:flex w-60 shrink-0 flex-col border-r border-slate-200 bg-white">
      <div class="px-5 py-5 text-lg font-bold text-brand-600">LaciToko</div>
      <nav class="flex-1 px-2 space-y-1">
        <RouterLink v-for="n in nav" :key="n.to" :to="n.to"
          class="block rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-100"
          active-class="!bg-brand-50 !text-brand-700 font-medium">{{ n.label }}</RouterLink>
      </nav>
      <div class="p-3 text-xs text-slate-500">
        {{ auth.user?.name }} · {{ auth.user?.role }}
        <button class="mt-2 btn-ghost w-full" @click="doLogout">Keluar</button>
      </div>
    </aside>

    <div class="flex-1 min-w-0">
      <header class="flex items-center justify-between gap-3 border-b bg-white px-4 py-3">
        <button class="md:hidden btn-ghost" @click="menuOpen = !menuOpen">☰</button>
        <div class="text-sm text-slate-500">Mode Admin</div>
        <div class="flex items-center gap-3">
          <span class="relative">🔔<span v-if="unread"
            class="absolute -top-1 -right-1 rounded-full bg-rose-600 text-white text-[10px] px-1.5">{{ unread }}</span></span>
        </div>
      </header>
      <div v-if="menuOpen" class="md:hidden bg-white border-b p-2 space-y-1">
        <RouterLink v-for="n in nav" :key="n.to" :to="n.to"
          class="block rounded-lg px-3 py-2 text-sm"
          active-class="!bg-brand-50 !text-brand-700"
          @click="menuOpen = false">{{ n.label }}</RouterLink>
      </div>
      <main class="p-4 md:p-6"><RouterView /></main>
    </div>
  </div>
</template>