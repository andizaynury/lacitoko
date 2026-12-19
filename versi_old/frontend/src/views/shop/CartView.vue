<script setup lang="ts">
import { useCart } from '@/stores/cart'
import { RouterLink } from 'vue-router'
const cart = useCart()
const fmt = (n:number) => 'Rp ' + (n||0).toLocaleString('id-ID')
</script>

<template>
  <div class="space-y-4">
    <h1 class="text-xl font-bold">Keranjang</h1>
    <div v-if="!cart.lines.length" class="card p-6 text-center text-slate-400">
      Keranjang kosong. <RouterLink to="/shop" class="text-brand-600 underline">Belanja</RouterLink>
    </div>
    <template v-else>
      <div class="card divide-y">
        <div v-for="(l, i) in cart.lines" :key="i" class="p-3 flex items-center gap-3">
          <div class="flex-1">
            <div class="font-medium">{{ l.product_name }}</div>
            <div class="text-xs text-slate-400">{{ l.unit_name }} · {{ fmt(l.price) }}</div>
          </div>
          <input type="number" min="0.001" step="0.001" :value="l.qty" class="input w-24 text-center"
                 @change="(e:any) => cart.update(i, Number(e.target.value))" />
          <div class="w-32 text-right font-semibold">{{ fmt(l.qty * l.price) }}</div>
          <button class="text-rose-500 text-xs" @click="cart.remove(i)">hapus</button>
        </div>
      </div>
      <div class="card p-4 flex justify-between items-center">
        <div class="text-lg">Total: <b>{{ fmt(cart.subtotal) }}</b></div>
        <RouterLink to="/shop/checkout" class="btn-primary">Checkout</RouterLink>
      </div>
    </template>
  </div>
</template>