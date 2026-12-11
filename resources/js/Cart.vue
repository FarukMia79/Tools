<script setup>
import { useRouter } from 'vue-router';
import { cart } from './cart';
import ProductThumb from './components/ProductThumb.vue';

const router = useRouter();
</script>

<template>
    <div class="max-w-5xl mx-auto">
        <nav class="text-xs text-slate-500 flex items-center gap-2 mb-4">
            <RouterLink to="/" class="hover:text-blue-600 font-semibold">Home</RouterLink>
            <span>&raquo;</span>
            <span class="text-slate-800 font-semibold">Shopping Cart</span>
        </nav>

        <h1 class="text-2xl font-extrabold text-slate-800 mb-4">Shopping Cart</h1>

        <div v-if="!cart.items.length" class="bg-white rounded-xl border border-slate-100 p-10 text-center">
            <i class="fa-solid fa-cart-shopping text-4xl text-slate-300 mb-3"></i>
            <p class="text-slate-600 mb-4">Your cart is empty.</p>
            <RouterLink to="/" class="inline-block bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-blue-700 hover:to-cyan-600 text-white text-sm font-bold px-5 py-2.5 rounded-lg">
                Explore Tools
            </RouterLink>
        </div>

        <div v-else class="grid gap-6 md:grid-cols-3">
            <ul class="md:col-span-2 space-y-3">
                <li v-for="i in cart.items" :key="i.id" class="bg-white rounded-xl border border-slate-100 p-4 flex flex-wrap sm:flex-nowrap gap-4 items-center shadow-xs">
                    <div @click="router.push(`/product/${i.id}`)" class="w-16 h-16 shrink-0 cursor-pointer">
                        <ProductThumb :product="i" compact />
                    </div>
                    <div class="flex-1 min-w-0">
                        <strong @click="router.push(`/product/${i.id}`)" class="block text-slate-800 truncate cursor-pointer hover:text-blue-600">{{ i.name }}</strong>
                        <span class="text-xs text-slate-500">{{ i.days || 30 }} Days • ৳{{ i.price }} each</span>
                    </div>

                    <div class="flex items-center border border-slate-200 rounded-lg overflow-hidden">
                        <button @click="cart.setQty(i.id, (i.qty || 1) - 1)" class="px-2.5 py-1 bg-slate-50 hover:bg-slate-100 text-xs font-bold cursor-pointer">-</button>
                        <span class="px-3 py-1 text-xs font-bold">{{ i.qty || 1 }}</span>
                        <button @click="cart.setQty(i.id, (i.qty || 1) + 1)" class="px-2.5 py-1 bg-slate-50 hover:bg-slate-100 text-xs font-bold cursor-pointer">+</button>
                    </div>

                    <span class="font-extrabold text-orange-600 min-w-16 text-right">৳{{ i.price * (i.qty || 1) }}</span>
                    <button class="text-rose-500 hover:text-rose-700 text-sm cursor-pointer" @click="cart.remove(i.id)" title="Remove">
                        <i class="fa-solid fa-trash-can"></i>
                    </button>
                </li>
            </ul>

            <div class="bg-white rounded-xl border border-slate-100 p-5 space-y-4 self-start shadow-xs">
                <h2 class="text-base font-extrabold text-slate-900 border-b border-slate-100 pb-3">Cart Totals</h2>
                <div class="flex items-center justify-between text-sm text-slate-600">
                    <span>Items ({{ cart.items.length }})</span>
                    <span>৳{{ cart.total() }}</span>
                </div>
                <div class="flex items-center justify-between border-t border-slate-100 pt-3">
                    <span class="text-sm font-bold text-slate-800">Total Payable</span>
                    <span class="text-2xl font-black text-orange-600">৳{{ cart.total() }}</span>
                </div>

                <button @click="router.push('/checkout')" class="w-full bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-blue-700 hover:to-cyan-600 text-white rounded-lg py-3 font-bold text-sm cursor-pointer transition">
                    Proceed to Checkout <i class="fa-solid fa-arrow-right ml-1"></i>
                </button>
                <RouterLink to="/" class="block text-center text-xs font-bold text-slate-500 hover:text-blue-600">
                    Continue Shopping
                </RouterLink>
            </div>
        </div>
    </div>
</template>
