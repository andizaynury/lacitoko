<script setup lang="ts">
import { onMounted } from 'vue'
import InstallButton from '../../components/InstallButton.vue'
import { fileUrl } from '../../format'
import { useCart } from '../../stores/cart'
import { useCustomer } from '../../stores/customer'

const cart = useCart()
const cust = useCustomer()
onMounted(() => { cust.loadShop().catch(() => {}); cust.fetchMe().catch(() => {}) })
const tabs = [['/', 'Toko'], ['/keranjang', 'Keranjang'], ['/pesanan', 'Pesanan'], ['/akun', 'Akun']]
</script>

<template>
  <div class="flex min-h-screen flex-col pb-14 md:pb-0">
    <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
      <div class="mx-auto flex max-w-6xl items-center gap-3 px-4 py-3">
        <router-link to="/" class="flex items-center gap-2 font-bold text-brand-700">
          <img v-if="fileUrl(cust.shop?.settings.store_logo ?? null)" :src="fileUrl(cust.shop?.settings.store_logo ?? null)!" alt="" class="h-8 w-8 rounded-lg object-cover" />
          {{ cust.shop?.settings.store_name || 'LaciToko' }}</router-link>
        <nav class="ml-auto hidden items-center gap-4 text-sm md:flex">
          <router-link v-for="t in tabs" :key="t[0]" :to="t[0]" class="text-slate-600 hover:text-brand-700" exact-active-class="font-semibold !text-brand-700">{{ t[1] }}<span v-if="t[0] === '/keranjang' && cart.count" class="ml-1 rounded-full bg-brand-600 px-1.5 text-xs text-white">{{ cart.count }}</span></router-link>
        </nav>
        <router-link to="/keranjang" class="relative ml-auto md:hidden" aria-label="Keranjang">🛒<span v-if="cart.count" class="absolute -right-2 -top-2 rounded-full bg-brand-600 px-1.5 text-[10px] text-white">{{ cart.count }}</span></router-link>
      </div>
    </header>
    <main class="mx-auto w-full max-w-6xl flex-1 p-4"><router-view /></main>
    <footer class="border-t bg-white p-4 text-center text-xs text-slate-400"><div v-if="cust.shop?.settings.opening_hours && cust.shop.settings.opening_hours !== '{}'">Jam buka: {{ cust.shop.settings.opening_hours }}</div>
      <div>© {{ cust.shop?.settings.store_name || 'LaciToko' }} · <router-link to="/login" class="underline">Masuk staf</router-link></div><div class="mt-2"><InstallButton /></div></footer>
    <nav class="fixed inset-x-0 bottom-0 z-40 flex border-t border-slate-200 bg-white md:hidden" style="padding-bottom: env(safe-area-inset-bottom)">
      <router-link v-for="t in tabs" :key="t[0]" :to="t[0]" class="relative flex-1 py-3 text-center text-xs font-medium text-slate-500" exact-active-class="!text-brand-700">{{ t[1] }}</router-link>
    </nav>
  </div>
</template>
