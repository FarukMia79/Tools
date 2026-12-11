<script setup>
import { ref, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { api, store } from './api';
import { cart } from './cart';

const route = useRoute();
const router = useRouter();
const quickCategories = ['Windows', 'Software', 'Subscription', 'Antivirus', 'VPN', 'Graphic Services', 'Education'];
const siteSettings = ref({
    site_name: 'ToolVault',
    support_phone: '01790647979',
    address: 'Uttara Sec 12, Dhaka 1230, Bangladesh',
});

onMounted(async () => {
    try {
        const s = await api('/settings');
        if (s) siteSettings.value = s;
    } catch {
        // fallback to defaults
    }
});

async function logout() {
    await api('/logout', {});
    store.set();
    router.push('/');
}

function goCategory(cat) {
    store.selectedCategory = cat;
    router.push('/#products');
}

function submitSearch() {
    router.push('/#products');
}
</script>

<template>
    <RouterView v-if="route.path.startsWith('/admin')" :key="$route.fullPath" />

    <div v-else class="min-h-screen flex flex-col bg-[#f5f7f6] text-slate-800">
        <!-- Top Utility Bar -->
        <div class="bg-gradient-to-r from-slate-900 via-blue-950 to-slate-900 text-slate-200 text-xs">
            <div class="max-w-7xl mx-auto px-4 py-1.5 flex flex-wrap justify-between items-center gap-2">
                <div class="flex items-center gap-3">
                    <span><i class="fa-solid fa-phone mr-1"></i> {{ siteSettings.support_phone }}</span>
                    <span class="opacity-60">|</span>
                    <span class="flex items-center gap-2">
                        Follow Us
                        <a href="#footer" class="hover:opacity-80" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
                        <a href="#footer" class="hover:opacity-80" aria-label="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
                    </span>
                </div>
                <div class="flex items-center gap-4">
                    <RouterLink v-if="store.token" to="/orders" class="hover:underline">
                        <i class="fa-solid fa-key mr-1"></i> My Access & Orders
                    </RouterLink>
                    <RouterLink v-if="store.user?.is_admin" to="/admin" class="bg-white/20 px-2 py-0.5 rounded font-semibold hover:bg-white/30">
                        <i class="fa-solid fa-gauge mr-1"></i> Admin Panel
                    </RouterLink>
                    <button v-if="store.token" @click="logout" class="hover:underline cursor-pointer">
                        <i class="fa-solid fa-right-from-bracket mr-1"></i> Logout
                    </button>
                    <RouterLink v-else to="/login" class="hover:underline">
                        <i class="fa-solid fa-right-to-bracket mr-1"></i> Login
                    </RouterLink>
                </div>
            </div>
        </div>

        <!-- Main Header -->
        <header class="bg-white sticky top-0 z-30 shadow-xs">
            <div class="max-w-7xl mx-auto px-4 py-3 flex flex-wrap items-center gap-4">
                <!-- Brand Logo -->
                <RouterLink to="/" @click="store.selectedCategory = ''; store.search = ''" class="flex items-center gap-2 text-2xl font-black tracking-tight shrink-0">
                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-gradient-to-tr from-blue-600 to-cyan-500 text-white text-sm shadow-xs">
                        <i class="fa-solid fa-cubes"></i>
                    </span>
                    <span>
                        <span class="text-slate-900">Tool</span><span class="bg-gradient-to-r from-blue-600 to-cyan-500 bg-clip-text text-transparent">Vault</span>
                    </span>
                </RouterLink>

                <!-- Search Bar -->
                <form @submit.prevent="submitSearch" class="order-last md:order-none w-full md:w-auto md:flex-1 max-w-2xl mx-auto flex border border-slate-300 rounded-md overflow-hidden focus-within:border-blue-600">
                    <select v-model="store.selectedCategory" class="hidden sm:block bg-slate-50 text-xs font-medium text-slate-600 px-3 py-2.5 border-r border-slate-200 outline-none">
                        <option value="">All Products</option>
                        <option v-for="c in quickCategories" :key="c" :value="c">{{ c }}</option>
                    </select>
                    <input v-model="store.search" type="search" placeholder="Find what you need..." class="flex-1 min-w-0 px-3 py-2 text-sm outline-none" />
                    <button type="submit" class="bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-blue-700 hover:to-cyan-600 text-white px-5 transition cursor-pointer" aria-label="Search">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </button>
                </form>

                <!-- Header Right Actions -->
                <div class="ml-auto flex items-center gap-4 text-sm">
                    <RouterLink v-if="!store.token" to="/login" class="hidden sm:flex items-center gap-1.5 text-slate-700 hover:text-blue-600 font-medium">
                        <i class="fa-regular fa-user"></i>
                        <span>Login/Register</span>
                    </RouterLink>
                    <RouterLink v-else to="/orders" class="hidden sm:flex items-center gap-1.5 text-slate-700 hover:text-blue-600 font-medium">
                        <i class="fa-regular fa-circle-user text-blue-600"></i>
                        <span class="max-w-24 truncate">{{ store.user?.name || 'Account' }}</span>
                    </RouterLink>

                    <RouterLink to="/#products" class="relative text-slate-700 hover:text-blue-600" title="Wishlist">
                        <i class="fa-regular fa-heart text-lg"></i>
                        <span class="absolute -top-2 -right-2 bg-gradient-to-r from-blue-600 to-cyan-500 text-white text-[10px] font-bold w-4 h-4 rounded-full grid place-items-center">{{ store.wishlist.length }}</span>
                    </RouterLink>

                    <RouterLink to="/orders" class="relative text-slate-700 hover:text-blue-600" title="My Purchased Tools">
                        <i class="fa-solid fa-key text-lg"></i>
                    </RouterLink>

                    <RouterLink to="/cart" class="relative flex items-center gap-1.5 text-slate-700 hover:text-blue-600 font-semibold" title="Cart">
                        <span class="relative">
                            <i class="fa-solid fa-bag-shopping text-lg"></i>
                            <span class="absolute -top-2 -right-2 bg-gradient-to-r from-blue-600 to-cyan-500 text-white text-[10px] font-bold w-4 h-4 rounded-full grid place-items-center">{{ cart.items.length }}</span>
                        </span>
                        <span class="text-xs font-bold">৳{{ cart.total() }}</span>
                    </RouterLink>
                </div>
            </div>

            <!-- Sub Navigation Bar -->
            <div class="border-t border-slate-100 bg-white">
                <div class="max-w-7xl mx-auto px-4 flex items-center justify-between text-xs font-bold tracking-wide">
                    <button @click="goCategory('')" class="flex items-center gap-2 py-2.5 text-slate-800 hover:text-blue-600 cursor-pointer">
                        <i class="fa-solid fa-bars"></i>
                        <span>ALL CATEGORIES</span>
                    </button>
                    <nav class="flex items-center gap-5 sm:gap-7 py-2.5 text-slate-600">
                        <a href="/#deals" class="hover:text-blue-600 transition">OFFER</a>
                        <a href="/#products" @click="goCategory('')" class="hover:text-blue-600 transition">ALL PRODUCTS</a>
                        <button @click="goCategory('Graphic Services')" class="hover:text-blue-600 transition cursor-pointer">GRAPHIC SERVICE</button>
                        <RouterLink to="/orders" class="hover:text-blue-600 transition hidden sm:inline">MY ACCESS</RouterLink>
                    </nav>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="w-full max-w-7xl mx-auto px-4 py-5 flex-1">
            <RouterView :key="$route.fullPath" />
        </main>

        <!-- Footer -->
        <footer id="footer" class="mt-10 bg-gradient-to-br from-slate-950 via-blue-950 to-slate-900 text-slate-300">
            <div class="max-w-7xl mx-auto px-4 py-10 grid gap-8 sm:grid-cols-2 lg:grid-cols-5 text-xs">
                <div class="space-y-2">
                    <div class="flex items-center gap-2 text-xl font-black tracking-tight text-white">
                        <span class="inline-flex items-center justify-center w-6 h-6 rounded-md bg-gradient-to-tr from-blue-600 to-cyan-500 text-white text-xs">
                            <i class="fa-solid fa-cubes"></i>
                        </span>
                        <span>Tool<span class="text-cyan-400">Vault</span></span>
                    </div>
                    <p class="text-slate-400">{{ siteSettings.address }}</p>
                    <p class="font-semibold text-white">{{ siteSettings.support_phone }}</p>
                    <p class="uppercase font-bold text-[11px] pt-2 text-slate-400">Social Media</p>
                    <div class="flex gap-2">
                        <a href="#" class="w-7 h-7 rounded-full bg-blue-600 grid place-items-center text-white hover:opacity-90"><i class="fa-brands fa-facebook-f"></i></a>
                        <a href="#" class="w-7 h-7 rounded-full bg-red-600 grid place-items-center text-white hover:opacity-90"><i class="fa-brands fa-youtube"></i></a>
                        <a href="#" class="w-7 h-7 rounded-full bg-green-500 grid place-items-center text-white hover:opacity-90"><i class="fa-brands fa-whatsapp"></i></a>
                    </div>
                </div>

                <div class="space-y-2">
                    <h4 class="font-bold text-white uppercase tracking-wider mb-3">Information</h4>
                    <a href="#footer" class="block text-slate-400 hover:text-white">Contact Us</a>
                    <a href="#perks" class="block text-slate-400 hover:text-white">Refund & Return Policy</a>
                    <a href="#footer" class="block text-slate-400 hover:text-white">Privacy Policy</a>
                    <a href="#footer" class="block text-slate-400 hover:text-white">Terms & Condition</a>
                </div>

                <div class="space-y-2">
                    <h4 class="font-bold text-white uppercase tracking-wider mb-3">My Account</h4>
                    <RouterLink to="/login" class="block text-slate-400 hover:text-white">My Account</RouterLink>
                    <RouterLink to="/orders" class="block text-slate-400 hover:text-white">My Order & Access</RouterLink>
                    <RouterLink to="/login" class="block text-slate-400 hover:text-white">Register</RouterLink>
                    <a href="/#products" class="block text-slate-400 hover:text-white">All Tools</a>
                </div>

                <div class="space-y-2">
                    <h4 class="font-bold text-white uppercase tracking-wider mb-3">Customer Services</h4>
                    <RouterLink to="/cart" class="block text-slate-400 hover:text-white">My Cart</RouterLink>
                    <a href="/#products" class="block text-slate-400 hover:text-white">Wishlist</a>
                    <RouterLink to="/orders" class="block text-slate-400 hover:text-white">Order Tracking</RouterLink>
                    <RouterLink to="/cart" class="block text-slate-400 hover:text-white">Checkout</RouterLink>
                </div>

                <div class="space-y-2">
                    <h4 class="font-bold text-white uppercase tracking-wider mb-3">Accepted Payment</h4>
                    <div class="grid grid-cols-2 gap-2 max-w-44">
                        <span class="bg-white text-orange-600 font-extrabold px-2.5 py-1.5 rounded text-center shadow-xs">Nagad</span>
                        <span class="bg-white text-pink-600 font-extrabold px-2.5 py-1.5 rounded text-center shadow-xs">bKash</span>
                        <span class="bg-white text-purple-700 font-extrabold px-2.5 py-1.5 rounded text-center shadow-xs">Rocket</span>
                        <span class="bg-white text-sky-600 font-extrabold px-2.5 py-1.5 rounded text-center shadow-xs">Upay</span>
                    </div>
                </div>
            </div>
            <div class="bg-[#1f2421] text-slate-400 text-xs text-center py-3">
                Copyright © {{ new Date().getFullYear() }} ToolVault. All rights reserved.
            </div>
        </footer>
    </div>
</template>
