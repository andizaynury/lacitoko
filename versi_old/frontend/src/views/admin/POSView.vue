<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { api } from '@/lib/api'
import type { Product } from '@/types'
import { useCart } from '@/stores/cart'

const products = ref<Product[]>([])
const q = ref('')
const loading = ref(false)
const cart = useCart()
const discount = ref(0)
const paid = ref(0)
const method = ref<'cash'|'qris'|'transfer'|'other'>('cash')
const message = ref('')
const selectedUnit = ref<Record<number, number>>({})

const total = computed(() => Math.max(0, cart.subtotal - discount.value))
const change = computed(() => Math.max(0, paid.value - total.value))
const fmt = (n:number) => 'Rp ' + (n||0).toLocaleString('id-ID')

async function load() {
  loading.value = true
  try {
    const params = new URLSearchParams({ per_page: '100' })
    if (q.value) params.set('q', q.value)
    const r = await fetch(`/api/products?${params}`, { credentials: 'include', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
    const j = await r.json()
    products.value = j.data || []
  } finally { loading.value = false }
}
onMounted(load)

function addToCart(p: Product) {
  const unitId = selectedUnit.value[p.id] || p.units[0]?.id
  const unit = p.units.find(u => u.id === unitId)
  if (!unit) { message.value = 'Produk belum punya satuan jual'; return }
  cart.add({
    product_id: p.id, unit_id: unit.id,
    product_name: p.name, unit_name: unit.name,
    qty: 1, price: unit.price, qty_in_base: unit.qty_in_base,
  })
}

async function submit() {
  if (!cart.lines.length) return
  loading.value = true; message.value = ''
  try {
    const r = await api.post<any>('/api/sales', {
      items: cart.lines.map(l => ({ product_id: l.product_id, unit_id: l.unit_id, qty: l.qty })),
      discount: discount.value,
      paid_amount: paid.value || total.value,
      payment_method: method.value,
    })
    message.value = `Transaksi ${r.code} berhasil. Kembalian ${fmt(r.change)}`
    cart.clear(); discount.value = 0; paid.value = 0
  } catch (e:any) { message.value = e.message }
  finally { loading.value = false }
}
</script>

<template>
  <div class="grid gap-4 lg:grid-cols-3">
    <div class="lg:col-span-2 space-y-3">
      <div class="flex gap-2">
        <input v-model="q" class="input" placeholder="Cari produk…" @keyup.enter="load" />
        <button class="btn-primary" @click="load">Cari</button>
      </div>
      <div class="grid gap-3 sm:grid-cols-2 md:grid-cols-3">
        <div v-for="p in products" :key="p.id" class="card p-3">
          <div class="font-medium">{{ p.name }}</div>
          <div class="text-xs text-slate-400">stok {{ p.stock_base }} {{ p.base_unit }}</div>
          <select v-model="selectedUnit[p.id]" class="input mt-2 text-xs">
            <option v-for="u in p.units" :key="u.id" :value="u.id">{{ u.name }} — {{ fmt(u.price) }}</option>
          </select>
          <button class="btn-primary mt-2 w-full" @click="addToCart(p)">+ Keranjang</button>
        </div>
        <div v-if="!products.length" class="col-span-full text-center text-slate-400 py-6">Tidak ada produk</div>
      </div>
    </div>

    <div class="card p-4 space-y-3 self-start sticky top-4">
      <h3 class="font-semibold">Keranjang</h3>
      <ul class="divide-y text-sm max-h-72 overflow-y-auto">
        <li v-for="(l, i) in cart.lines" :key="i" class="py-2">
          <div class="flex justify-between">
            <div>
              <div class="font-medium">{{ l.product_name }}</div>
              <div class="text-xs text-slate-400">{{ l.unit_name }} · {{ fmt(l.price) }}</div>
            </div>
            <button class="text-rose-500 text-xs" @click="cart.remove(i)">hapus</button>
          </div>
          <div class="flex items-center gap-2 mt-1">
            <input type="number" min="0.001" step="0.001" class="input text-xs w-20"
                   :value="l.qty" @change="(e:any) => cart.update(i, Number(e.target.value))" />
            <span class="text-xs text-slate-500">× {{ fmt(l.price) }} = {{ fmt(l.qty * l.price) }}</span>
          </div>
        </li>
        <li v-if="!cart.lines.length" class="py-4 text-center text-slate-400">Kosong</li>
      </ul>

      <div class="space-y-2 text-sm">
        <div class="flex justify-between"><span>Subtotal</span><span>{{ fmt(cart.subtotal) }}</span></div>
        <div class="flex justify-between items-center">
          <span>Diskon</span>
          <input v-model.number="discount" type="number" class="input w-28 text-right" />
        </div>
        <div class="flex justify-between font-semibold"><span>Total</span><span>{{ fmt(total) }}</span></div>
        <div class="flex justify-between items-center">
          <span>Bayar</span>
          <input v-model.number="paid" type="number" class="input w-28 text-right" :placeholder="String(total)" />
        </div>
        <div class="flex justify-between"><span>Kembalian</span><span>{{ fmt(change) }}</span></div>
        <div>
          <label class="label">Metode</label>
          <select v-model="method" class="input">
            <option value="cash">Tunai</option>
            <option value="qris">QRIS</option>
            <option value="transfer">Transfer</option>
            <option value="other">Lainnya</option>
          </select>
        </div>
        <button class="btn-primary w-full" :disabled="loading || !cart.lines.length" @click="submit">
          {{ loading ? 'Menyimpan…' : 'Selesaikan Transaksi' }}
        </button>
        <div v-if="message" class="text-xs text-emerald-600">{{ message }}</div>
      </div>
    </div>
  </div>
</template>