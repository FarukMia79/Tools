<script setup>
import { ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { api, store } from './api';
import { cart } from './cart';
import ProductThumb from './components/ProductThumb.vue';

const route = useRoute();
const router = useRouter();

const product = ref(null);
const related = ref([]);
const loading = ref(true);
const qty = ref(1);
const accountEmail = ref('');
const activeTab = ref('description');
const addedNotice = ref(false);

async function loadProduct(id) {
    loading.value = true;
    qty.value = 1;
    addedNotice.value = false;
    try {
        const d = await api(`/products/${id}`);
        product.value = d.product;
        related.value = d.related || [];
    } finally {
        loading.value = false;
    }
}

watch(() => route.params.id, (id) => id && loadProduct(id), { immediate: true });

function addToCart() {
    if (!product.value) return;
    cart.add(product.value, qty.value, accountEmail.value);
    addedNotice.value = true;
    setTimeout(() => (addedNotice.value = false), 2500);
}

function buyNow() {
    if (!product.value) return;
    cart.add(product.value, qty.value, accountEmail.value);
    router.push('/checkout');
}
</script>

<template>
    <div v-if="loading" class="bg-white rounded-xl p-12 text-center text-slate-500">
        <i class="fa-solid fa-spinner fa-spin text-2xl text-blue-600 mb-2"></i>
        <p class="text-sm">Loading product details...</p>
    </div>

    <div v-else-if="product" class="space-y-6">
        <!-- Breadcrumb -->
        <nav class="text-xs text-slate-500 flex flex-wrap items-center gap-2">
            <RouterLink to="/" class="hover:text-blue-600 font-semibold">Home</RouterLink>
            <span>&raquo;</span>
            <button @click="store.selectedCategory = product.category || ''; router.push('/#products')" class="hover:text-blue-600 font-semibold cursor-pointer">
                {{ product.category || 'All Products' }}
            </button>
            <span>&raquo;</span>
            <span class="text-slate-800 font-semibold truncate">{{ product.name }}</span>
        </nav>

        <!-- Main Product Overview -->
        <section class="bg-white rounded-xl border border-slate-100 shadow-xs p-5 md:p-8 grid gap-8 md:grid-cols-12">
            <!-- Left Image -->
            <div class="md:col-span-5 relative">
                <span v-if="product.badge" class="absolute top-3 left-3 z-10 bg-gradient-to-r from-blue-600 to-cyan-500 text-white text-xs font-bold px-3 py-1 rounded">
                    {{ product.badge }}
                </span>
                <button
                    @click="store.toggleWishlist(product.id)"
                    class="absolute top-3 right-3 z-10 w-9 h-9 rounded-full bg-white shadow grid place-items-center cursor-pointer"
                    :class="store.hasWishlist(product.id) ? 'text-rose-500' : 'text-slate-400 hover:text-rose-500'"
                >
                    <i :class="store.hasWishlist(product.id) ? 'fa-solid fa-heart' : 'fa-regular fa-heart'"></i>
                </button>
                <div class="aspect-square rounded-xl overflow-hidden border border-slate-100">
                    <ProductThumb :product="product" />
                </div>
            </div>

            <!-- Right Details -->
            <div class="md:col-span-7 flex flex-col">
                <h1 class="text-2xl md:text-3xl font-extrabold text-slate-900 mb-2">{{ product.name }}</h1>

                <div class="flex items-center gap-2 text-xs mb-3">
                    <div class="text-amber-400">
                        <i v-for="n in 5" :key="n" class="fa-solid fa-star"></i>
                    </div>
                    <span class="text-slate-500">({{ product.reviews_count || 0 }} customer review)</span>
                    <span class="text-slate-300">|</span>
                    <span class="text-emerald-600 font-bold"><i class="fa-solid fa-circle-check mr-1"></i> In Stock</span>
                </div>

                <div class="flex items-baseline gap-3 mb-4">
                    <span class="text-3xl font-black text-orange-600">৳{{ product.price }}</span>
                    <span v-if="product.old_price" class="text-lg text-slate-400 line-through">৳{{ product.old_price }}</span>
                    <span v-if="product.old_price && product.old_price > product.price" class="text-xs font-bold bg-orange-100 text-orange-700 px-2 py-0.5 rounded">
                        Save {{ Math.round(((product.old_price - product.price) / product.old_price) * 100) }}%
                    </span>
                </div>

                <p class="text-sm text-slate-600 mb-5 leading-relaxed">
                    {{ product.description || 'Official digital tool subscription with fast delivery.' }}
                </p>

                <!-- Plan / Duration Selector -->
                <div class="mb-4">
                    <span class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Validity Plan</span>
                    <div class="flex flex-wrap gap-2">
                        <span class="px-3.5 py-2 rounded-lg text-xs font-bold border-2 border-blue-600 bg-blue-50 text-blue-700">
                            {{ product.days || 30 }} Days Access
                        </span>
                        <span class="px-3.5 py-2 rounded-lg text-xs font-semibold border border-slate-200 text-slate-500">
                            Instant Digital Delivery
                        </span>
                    </div>
                </div>

                <!-- Optional Account Email -->
                <div class="mb-5">
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Enter your email for account (optional)</label>
                    <input
                        v-model="accountEmail"
                        type="email"
                        placeholder="you@example.com"
                        class="w-full max-w-md border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm outline-none focus:border-blue-600"
                    />
                </div>

                <!-- Quantity + Add to Cart + Buy Now -->
                <div class="flex flex-wrap items-center gap-3 mb-5">
                    <div class="flex items-center border border-slate-300 rounded-lg overflow-hidden">
                        <button @click="qty = Math.max(1, qty - 1)" class="px-3.5 py-2.5 bg-slate-50 hover:bg-slate-100 text-slate-700 font-bold cursor-pointer">-</button>
                        <span class="px-4 py-2.5 text-sm font-bold min-w-10 text-center">{{ qty }}</span>
                        <button @click="qty++" class="px-3.5 py-2.5 bg-slate-50 hover:bg-slate-100 text-slate-700 font-bold cursor-pointer">+</button>
                    </div>

                    <button
                        @click="addToCart"
                        class="flex-1 min-w-36 bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-blue-700 hover:to-cyan-600 text-white font-bold text-sm py-3 px-5 rounded-lg shadow-xs cursor-pointer transition"
                    >
                        <i class="fa-solid fa-cart-plus mr-1.5"></i> ADD TO CART
                    </button>

                    <button
                        @click="buyNow"
                        class="flex-1 min-w-36 bg-slate-900 hover:bg-slate-800 text-white font-bold text-sm py-3 px-5 rounded-lg shadow-xs cursor-pointer transition"
                    >
                        <i class="fa-solid fa-bolt mr-1.5"></i> BUY NOW
                    </button>
                </div>

                <div v-if="addedNotice" class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold rounded-lg px-4 py-2.5 flex items-center justify-between">
                    <span><i class="fa-solid fa-circle-check mr-1.5"></i> Added to your cart!</span>
                    <RouterLink to="/cart" class="underline font-bold">View Cart &rarr;</RouterLink>
                </div>

                <!-- Delivery Info -->
                <div class="mt-auto bg-blue-50 border border-blue-200 rounded-lg p-3.5 text-xs text-blue-900 space-y-1">
                    <p class="font-bold"><i class="fa-solid fa-key mr-1.5"></i> What You Will Receive:</p>
                    <p>After payment verification, you will receive your <strong>Email & Password</strong>, <strong>License Key</strong>, or <strong>Downloadable File</strong> directly in <strong>My Access & Orders</strong>.</p>
                </div>
            </div>
        </section>

        <!-- Description & Reviews Tabs -->
        <section class="bg-white rounded-xl border border-slate-100 shadow-xs p-5 md:p-8">
            <div class="flex gap-6 border-b border-slate-200 mb-5 text-sm font-bold">
                <button
                    @click="activeTab = 'description'"
                    class="pb-3 border-b-2 transition cursor-pointer"
                    :class="activeTab === 'description' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-800'"
                >
                    Description
                </button>
                <button
                    @click="activeTab = 'reviews'"
                    class="pb-3 border-b-2 transition cursor-pointer"
                    :class="activeTab === 'reviews' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-800'"
                >
                    Reviews ({{ product.reviews_count || 0 }})
                </button>
            </div>

            <div v-if="activeTab === 'description'" class="text-sm text-slate-700 space-y-4 leading-relaxed">
                <p>{{ product.description || 'Get genuine, verified access with full validity support.' }}</p>
                <ul class="space-y-2 text-xs text-slate-600">
                    <li><i class="fa-solid fa-check text-blue-600 mr-2"></i> Validity: <strong>{{ product.days || 30 }} Days</strong> full warranty & replacement guarantee.</li>
                    <li><i class="fa-solid fa-check text-blue-600 mr-2"></i> Delivery Method: Email & Password credentials, Invite Link, or Downloadable File in your dashboard.</li>
                    <li><i class="fa-solid fa-check text-blue-600 mr-2"></i> Support Hotline / WhatsApp: <strong>01790647979</strong></li>
                </ul>
            </div>

            <div v-else class="text-sm text-slate-600 space-y-3">
                <div class="flex items-center gap-3">
                    <span class="text-3xl font-black text-slate-900">5.0</span>
                    <div>
                        <div class="text-amber-400 text-sm"><i v-for="n in 5" :key="n" class="fa-solid fa-star"></i></div>
                        <p class="text-xs text-slate-500">Based on {{ product.reviews_count || 0 }} verified customer ratings</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Related Products -->
        <section v-if="related.length">
            <h2 class="text-xl font-extrabold text-slate-800 mb-4">Related Products</h2>
            <div class="grid gap-4 grid-cols-2 md:grid-cols-4">
                <article
                    v-for="r in related"
                    :key="r.id"
                    @click="router.push(`/product/${r.id}`)"
                    class="bg-white rounded-md border border-slate-100 hover:border-blue-600 hover:shadow-md transition p-3 flex flex-col cursor-pointer"
                >
                    <div class="aspect-square mb-3">
                        <ProductThumb :product="r" />
                    </div>
                    <h3 class="text-sm font-semibold text-slate-800 line-clamp-2 min-h-10 hover:text-blue-600">{{ r.name }}</h3>
                    <div class="text-amber-400 text-[11px] my-1.5">
                        <i v-for="n in 5" :key="n" class="fa-solid fa-star"></i>
                        <span class="text-slate-500 ml-1">({{ r.reviews_count || 0 }})</span>
                    </div>
                    <div class="flex items-baseline gap-2">
                        <span class="text-base font-extrabold text-orange-600">৳{{ r.price }}</span>
                        <span v-if="r.old_price" class="text-xs text-slate-400 line-through">৳{{ r.old_price }}</span>
                    </div>
                </article>
            </div>
        </section>
    </div>
</template>
