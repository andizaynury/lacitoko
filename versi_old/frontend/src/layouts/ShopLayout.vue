<script setup lang="ts">
import { RouterLink } from 'vue-router'
import { useCart } from '@/stores/cart'
const cart = useCart()
</script>

<template>
  <div class="min-h-screen flex flex-col">
    <header class="border-b bg-white sticky top-0 z-10">
      <div class="max-w-6xl mx-auto flex items-center justify-between px-4 py-3">
        <RouterLink to="/shop" class="font-bold text-brand-600 text-lg">LaciToko</RouterLink>
        <nav class="flex items-center gap-4 text-sm">
          <RouterLink to="/shop">Beranda</RouterLink>
          <RouterLink to="/shop/cart" class="relative">
            🛒
            <span v-if="cart.lines.length"
              class="absolute -top-2 -right-3 bg-rose-600 text-white text-[10px] rounded-full px-1.5">{{ cart.lines.length }}</span>
          </RouterLink>
          <RouterLink to="/login" class="btn-ghost">Login Admin</RouterLink>
        </nav>
      </div>
    </header>
    <main class="flex-1 max-w-6xl mx-auto w-full px-4 py-6"><RouterView /></main>
    <footer class="text-center text-xs text-slate-400 py-6">© LaciToko</footer>
  </div>
</template>