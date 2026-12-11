<script setup>
import { reactive, ref, computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { api, store, toast } from './api';
import { cart } from './cart';
import ProductThumb from './components/ProductThumb.vue';

const router = useRouter();
const submitting = ref(false);
const gateways = ref([
    { name: 'bKash', enabled: true, number: '01790647979', type: 'Personal', note: 'Send Money to this bKash number' },
    { name: 'Nagad', enabled: true, number: '01790647979', type: 'Personal', note: 'Send Money to this Nagad number' },
    { name: 'Rocket', enabled: true, number: '01790647979', type: 'Personal', note: 'Send Money to this Rocket number' },
    { name: 'Upay', enabled: true, number: '01790647979', type: 'Personal', note: 'Send Money to this Upay number' },
]);

const form = reactive({
    method: 'bKash',
    trx_id: '',
    phone: '',
});

const enabledGateways = computed(() => gateways.value.filter((g) => g.enabled));
const selectedGateway = computed(() => enabledGateways.value.find((g) => g.name === form.method) || enabledGateways.value[0]);

onMounted(async () => {
    try {
        const s = await api('/settings');
        if (s?.payment_gateways?.length) {
            gateways.value = s.payment_gateways;
            const first = enabledGateways.value[0];
            if (first) form.method = first.name;
        }
    } catch {
        // fallback to defaults
    }
});

async function placeOrder() {
    if (!store.token) {
        return router.push('/login?redirect=/checkout');
    }
    submitting.value = true;
    try {
        await api('/orders', {
            method: form.method,
            trx_id: form.trx_id,
            product_ids: cart.items.map((i) => i.id),
        });
        cart.items = [];
        toast('Order submitted! Waiting for approval.');
        router.push('/orders');
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <div class="max-w-5xl mx-auto">
        <nav class="text-xs text-slate-500 flex items-center gap-2 mb-4">
            <RouterLink to="/" class="hover:text-blue-600 font-semibold">Home</RouterLink>
            <span>&raquo;</span>
            <RouterLink to="/cart" class="hover:text-blue-600 font-semibold">Cart</RouterLink>
            <span>&raquo;</span>
            <span class="text-slate-800 font-semibold">Checkout</span>
        </nav>

        <h1 class="text-2xl font-extrabold text-slate-900 mb-5">Checkout & Payment</h1>

        <div v-if="!cart.items.length" class="bg-white rounded-xl border border-slate-100 p-10 text-center">
            <i class="fa-solid fa-cart-shopping text-4xl text-slate-300 mb-3"></i>
            <p class="text-slate-600 mb-4">Your cart is empty. Add a tool first to checkout.</p>
            <RouterLink to="/" class="inline-block bg-gradient-to-r from-blue-600 to-cyan-500 text-white text-sm font-bold px-5 py-2.5 rounded-lg">
                Browse Tools
            </RouterLink>
        </div>

        <form v-else @submit.prevent="placeOrder" class="grid gap-6 md:grid-cols-12">
            <!-- Left: Payment & Account Details -->
            <div class="md:col-span-7 bg-white rounded-xl border border-slate-100 shadow-xs p-5 md:p-6 space-y-5">
                <div v-if="!store.token" class="bg-amber-50 border border-amber-200 rounded-lg p-3.5 text-xs text-amber-900 flex items-center justify-between gap-3">
                    <span><i class="fa-solid fa-circle-info mr-1.5"></i> Please login or register to complete your order and receive tool access.</span>
                    <RouterLink to="/login?redirect=/checkout" class="shrink-0 bg-amber-600 text-white font-bold px-3 py-1.5 rounded">Login</RouterLink>
                </div>

                <div>
                    <h2 class="text-base font-extrabold text-slate-900 mb-3">1. Account & Delivery Info</h2>
                    <div class="grid gap-3 sm:grid-cols-2 text-sm">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Account Name</label>
                            <input :value="store.user?.name || 'Guest'" disabled class="w-full bg-slate-50 border border-slate-200 rounded-lg p-2.5 text-slate-600" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Account Email</label>
                            <input :value="store.user?.email || 'Login required'" disabled class="w-full bg-slate-50 border border-slate-200 rounded-lg p-2.5 text-slate-600" />
                        </div>
                    </div>
                </div>

                <div>
                    <h2 class="text-base font-extrabold text-slate-900 mb-3">2. Payment Method</h2>
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 text-xs text-blue-900 mb-4 space-y-1">
                        <p class="font-bold">
                            <i class="fa-solid fa-mobile-screen mr-1"></i>
                            {{ selectedGateway?.name || form.method }} ({{ selectedGateway?.type || 'Personal' }}) Number:
                        </p>
                        <p class="font-mono text-base font-black text-blue-700">{{ selectedGateway?.number || '01790647979' }}</p>
                        <p>{{ selectedGateway?.note || 'Send Money to this number' }} — Amount: <strong>৳{{ cart.total() }}</strong></p>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 mb-4">
                        <button
                            v-for="m in enabledGateways"
                            :key="m.name"
                            type="button"
                            @click="form.method = m.name"
                            class="py-2.5 rounded-lg border text-xs font-extrabold cursor-pointer transition"
                            :class="form.method === m.name ? 'border-blue-600 bg-blue-50 text-blue-700' : 'border-slate-200 text-slate-600 hover:border-slate-300'"
                        >
                            {{ m.name }}
                        </button>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Transaction ID *</label>
                            <input v-model="form.trx_id" required placeholder="e.g. 9A7B6C5D4E" class="w-full border border-slate-300 rounded-lg p-2.5 text-sm outline-none focus:border-blue-600" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Sender Number (Optional)</label>
                            <input v-model="form.phone" placeholder="017XXXXXXXX" class="w-full border border-slate-300 rounded-lg p-2.5 text-sm outline-none focus:border-blue-600" />
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right: Order Summary -->
            <div class="md:col-span-5 bg-white rounded-xl border border-slate-100 shadow-xs p-5 md:p-6 self-start space-y-4">
                <h2 class="text-base font-extrabold text-slate-900 border-b border-slate-100 pb-3">Order Summary</h2>

                <ul class="divide-y divide-slate-100 max-h-72 overflow-y-auto">
                    <li v-for="i in cart.items" :key="i.id" class="py-3 flex items-center gap-3">
                        <div class="w-12 h-12 shrink-0">
                            <ProductThumb :product="i" compact />
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-xs font-bold text-slate-800 truncate">{{ i.name }}</p>
                            <p class="text-[11px] text-slate-500">Qty: {{ i.qty || 1 }} × ৳{{ i.price }}</p>
                        </div>
                        <span class="text-sm font-extrabold text-slate-800">৳{{ i.price * (i.qty || 1) }}</span>
                    </li>
                </ul>

                <div class="border-t border-slate-100 pt-3 space-y-2 text-sm">
                    <div class="flex justify-between text-slate-600">
                        <span>Subtotal</span>
                        <span>৳{{ cart.total() }}</span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Digital Delivery</span>
                        <span class="text-emerald-600 font-bold">Free</span>
                    </div>
                    <div class="flex justify-between text-lg font-black text-slate-900 pt-2 border-t border-slate-100">
                        <span>Total</span>
                        <span class="text-orange-600">৳{{ cart.total() }}</span>
                    </div>
                </div>

                <button
                    :disabled="submitting"
                    class="w-full bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-blue-700 hover:to-cyan-600 text-white rounded-lg py-3 font-bold text-sm cursor-pointer transition disabled:opacity-60"
                >
                    {{ store.token ? (submitting ? 'Submitting Order...' : 'Confirm & Submit Payment') : 'Login to Complete Payment' }}
                </button>
            </div>
        </form>
    </div>
</template>
