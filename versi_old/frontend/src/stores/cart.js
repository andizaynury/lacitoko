import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
const STORAGE_KEY = 'lacitoko_cart_v1';
export const useCart = defineStore('cart', () => {
    const lines = ref(JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]'));
    const subtotal = computed(() => lines.value.reduce((s, l) => s + l.qty * l.price, 0));
    function persist() { localStorage.setItem(STORAGE_KEY, JSON.stringify(lines.value)); }
    function add(line) {
        const i = lines.value.findIndex(l => l.product_id === line.product_id && l.unit_id === line.unit_id);
        if (i >= 0)
            lines.value[i].qty += line.qty;
        else
            lines.value.push({ ...line });
        persist();
    }
    function update(idx, qty) {
        if (qty <= 0)
            lines.value.splice(idx, 1);
        else
            lines.value[idx].qty = qty;
        persist();
    }
    function remove(idx) { lines.value.splice(idx, 1); persist(); }
    function clear() { lines.value = []; persist(); }
    return { lines, subtotal, add, update, remove, clear };
});
