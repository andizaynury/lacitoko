<script setup lang="ts">
import { computed, ref } from 'vue'
import { fileUrl, isValidQty, rupiah } from '../format'
import type { ShopProduct, ShopUnit } from '../types'

const props = defineProps<{ product: ShopProduct }>()
const emit = defineEmits<{ close: []; add: [unit: ShopUnit, qty: number] }>()
const unitId = ref(props.product.units.find((u) => u.available)?.id ?? props.product.units[0]?.id)
const qty = ref('1')
const unit = computed(() => props.product.units.find((u) => u.id === unitId.value))
const ok = computed(() => !!unit.value?.available && isValidQty(qty.value))
</script>

<template>
  <div class="fixed inset-0 z-50 flex items-end justify-center bg-black/40 sm:items-center sm:p-4" role="dialog" aria-modal="true">
    <div class="max-h-[92vh] w-full max-w-lg overflow-auto rounded-t-2xl bg-white p-4 sm:rounded-2xl">
      <div class="flex justify-between"><h2 class="text-lg font-semibold">{{ product.name }}</h2><button class="text-slate-500" aria-label="Tutup" @click="emit('close')">✕</button></div>
      <img v-if="fileUrl(product.image_path)" :src="fileUrl(product.image_path)!" :alt="product.name" class="my-3 max-h-64 w-full rounded-xl object-cover" />
      <p v-if="product.category_name" class="text-xs text-slate-400">{{ product.category_name }}</p>
      <p v-if="product.description" class="my-2 text-sm text-slate-600">{{ product.description }}</p>
      <fieldset class="my-3 space-y-1"><legend class="label">Pilih satuan</legend>
        <label v-for="u in product.units" :key="u.id" class="flex items-center gap-2 rounded-lg border p-2 text-sm" :class="[!u.available && 'opacity-50', u.id === unitId && 'border-brand-500 bg-brand-50']">
          <input v-model="unitId" type="radio" :value="u.id" :disabled="!u.available" /><span class="flex-1">{{ u.name }}</span><b>{{ rupiah(u.price) }}</b><span v-if="!u.available" class="text-xs text-red-600">Habis</span></label></fieldset>
      <div class="flex items-end gap-2"><div class="w-28"><label class="label" for="pq">Jumlah</label><input id="pq" v-model="qty" class="input" inputmode="decimal" /></div>
        <button class="btn-primary flex-1" :disabled="!ok" @click="unit && emit('add', unit, parseFloat(qty))">Tambah ke keranjang</button></div>
      <p v-if="!isValidQty(qty)" class="mt-1 text-xs text-red-600">Jumlah tidak valid (maksimal 3 angka di belakang koma).</p>
    </div>
  </div>
</template>
