<script setup lang="ts">
import { computed, onMounted } from 'vue'
import InstallButton from '../../components/InstallButton.vue'
import { displayStoreName } from '../../categoryStyle'
import { fileUrl } from '../../format'
import { useCart } from '../../stores/cart'
import { useCustomer } from '../../stores/customer'

const cart = useCart()
const cust = useCustomer()
onMounted(() => { cust.loadShop().catch(() => {}); cust.fetchMe().catch(() => {}) })
const storeName = computed(() => displayStoreName(cust.shop?.settings.store_name))
const logo = computed(() => fileUrl(cust.shop?.settings.store_logo ?? null) ?? '/brand/awning.png')
const hasCustomLogo = computed(() => !!fileUrl(cust.shop?.settings.store_logo ?? null))
const hours = computed(() => { const h = cust.shop?.settings.opening_hours; return h && h !== '{}' ? h : '' })
// Ikon garis sederhana (SVG) agar tampil sama di semua perangkat
const tabs = [
  { to: '/', label: 'Toko', icon: '<path d="M3 9l1.6-5h14.8L21 9"/><path d="M3 9c0 1.7 1.3 3 3 3s3-1.3 3-3c0 1.7 1.3 3 3 3s3-1.3 3-3c0 1.7 1.3 3 3 3s3-1.3 3-3"/><path d="M5 12v8h14v-8"/><path d="M10 20v-4h4v4"/>' },
  { to: '/keranjang', label: 'Keranjang', icon: '<path d="M2.5 3.5H5l2.6 11.6a2 2 0 0 0 2 1.6h7.6a2 2 0 0 0 2-1.5L21 8H6"/><circle cx="10" cy="20.5" r="1.2"/><circle cx="17.5" cy="20.5" r="1.2"/>' },
  { to: '/pesanan', label: 'Pesanan', icon: '<path d="M6 2.5h12v19l-3-2-3 2-3-2-3 2z"/><path d="M9 7.5h6M9 11.5h6M9 15.5h4"/>' },
  { to: '/akun', label: 'Akun', icon: '<path d="M19.5 21v-2a4 4 0 0 0-4-4h-7a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7.5" r="4"/>' },
]
</script>

<template>
  <div class="flex min-h-screen flex-col pb-20 md:pb-0">
    <header class="sticky top-0 z-30 border-b border-stone-200 bg-white/95 backdrop-blur">
      <div class="awning-stripe" aria-hidden="true"></div>
      <div class="mx-auto flex max-w-6xl items-center gap-3 px-4 py-2">
        <router-link to="/" class="flex items-center gap-2.5" :aria-label="`${storeName} — beranda`">
          <img :src="logo" alt="" :class="hasCustomLogo ? 'h-9 w-9 rounded-xl object-cover' : 'h-8 w-auto'" />
          <span class="leading-none">
            <span class="block font-display text-xl font-extrabold tracking-tight text-brand-800">{{ storeName }}</span>
            <span class="mt-0.5 block text-[11px] font-semibold text-awning-600">Sembako · Sayur · Lauk Segar</span>
          </span>
        </router-link>
        <nav class="ml-auto hidden items-center gap-5 text-sm md:flex">
          <router-link v-for="t in tabs" :key="t.to" :to="t.to" class="relative py-1 font-semibold text-stone-600 hover:text-brand-700" exact-active-class="!text-brand-700 border-b-2 !border-awning-500">{{ t.label }}<span v-if="t.to === '/keranjang' && cart.count" class="ml-1 rounded-full bg-awning-500 px-1.5 text-xs text-white">{{ cart.count }}</span></router-link>
        </nav>
        <router-link to="/keranjang" class="relative ml-auto rounded-xl p-2 text-brand-700 md:hidden" aria-label="Keranjang">
          <svg viewBox="0 0 24 24" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" v-html="tabs[1].icon"></svg>
          <span v-if="cart.count" class="absolute -right-0.5 -top-0.5 min-w-[18px] rounded-full bg-awning-500 px-1 text-center text-[10px] font-bold leading-[18px] text-white">{{ cart.count }}</span></router-link>
      </div>
    </header>
    <main class="mx-auto w-full max-w-6xl flex-1 p-4"><router-view /></main>
    <footer class="border-t border-stone-200 bg-white p-5 text-center text-xs text-stone-500">
      <img src="/brand/logo.png" alt="Jaya Mulya" class="mx-auto mb-2 h-16 w-auto" />
      <div v-if="hours">Jam buka: {{ hours }}</div>
      <div>© {{ storeName }} · <router-link to="/login" class="underline">Masuk staf</router-link></div><div class="mt-2"><InstallButton /></div></footer>
    <nav class="fixed inset-x-0 bottom-0 z-40 flex border-t border-stone-200 bg-white md:hidden" style="padding-bottom: env(safe-area-inset-bottom)" aria-label="Menu utama">
      <router-link v-for="t in tabs" :key="t.to" :to="t.to" class="relative flex flex-1 flex-col items-center gap-0.5 pb-1.5 pt-2 text-[11px] font-semibold text-stone-500" exact-active-class="!text-brand-700 jm-active">
        <span class="jm-bar absolute top-0 h-[3px] w-8 rounded-b-full bg-awning-500 opacity-0 transition-opacity"></span>
        <span class="relative">
          <svg viewBox="0 0 24 24" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" v-html="t.icon"></svg>
          <span v-if="t.to === '/keranjang' && cart.count" class="absolute -right-2 -top-1 min-w-[16px] rounded-full bg-awning-500 px-1 text-center text-[10px] font-bold leading-4 text-white">{{ cart.count }}</span></span>
        {{ t.label }}</router-link>
    </nav>
  </div>
</template>

<style scoped>
.jm-active .jm-bar { opacity: 1; }
</style>
