import { reactive, watch } from 'vue';

export const cart = reactive({
    items: JSON.parse(localStorage.getItem('cart') || '[]'),
    add(p, qty = 1, accountEmail = '') {
        const existing = this.items.find((i) => i.id === p.id);
        if (existing) {
            existing.qty = (existing.qty || 1) + qty;
            if (accountEmail) existing.accountEmail = accountEmail;
        } else {
            this.items.push({ ...p, qty, accountEmail });
        }
    },
    setQty(id, qty) {
        const item = this.items.find((i) => i.id === id);
        if (item) item.qty = Math.max(1, Number(qty) || 1);
    },
    remove(id) {
        this.items = this.items.filter((i) => i.id !== id);
    },
    has(id) {
        return this.items.some((i) => i.id === id);
    },
    total() {
        return this.items.reduce((sum, i) => sum + i.price * (i.qty || 1), 0);
    },
});

watch(() => cart.items, (items) => localStorage.setItem('cart', JSON.stringify(items)), { deep: true });
