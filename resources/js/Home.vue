<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { useRouter } from 'vue-router';
import { api, store } from './api';
import { cart } from './cart';
import ProductThumb from './components/ProductThumb.vue';

const router = useRouter();
const products = ref([]);
const apiCategories = ref([]);
const showAllCategories = ref(false);
const activeSlide = ref(0);
const sliderPaused = ref(false);

const slides = [
    {
        badge: 'Instant Digital Delivery',
        title: 'Unleash Creativity with',
        highlight: 'Digital Subscriptions!',
        desc: 'Buy tools and receive Email, Password, License Key, or downloadable File directly in your account.',
        cta: 'Explore Tools',
        bg: 'from-slate-100 via-blue-50 to-sky-100 border-slate-200',
        highlightCls: 'text-blue-600',
        type: 'browser',
    },
    {
        badge: 'Mega Offer • Save 38%',
        title: 'Adobe Creative Cloud',
        highlight: 'All 20+ Apps — ৳750',
        desc: 'Photoshop, Illustrator, Premiere Pro & After Effects activated directly with cloud storage.',
        cta: 'Get Adobe CC',
        match: 'adobe',
        bg: 'from-rose-50 via-amber-50 to-orange-100 border-rose-200',
        highlightCls: 'text-rose-600',
        type: 'adobe',
    },
    {
        badge: 'AI Powerhouse • Stock Limited',
        title: 'ChatGPT Plus Subscription',
        highlight: 'GPT-4o & o1 — ৳1,299',
        desc: 'Unlock faster responses, image generation, coding & data analysis with instant credentials.',
        cta: 'Get ChatGPT Plus',
        match: 'chatgpt',
        bg: 'from-emerald-50 via-teal-50 to-cyan-100 border-emerald-200',
        highlightCls: 'text-emerald-700',
        type: 'chatgpt',
    },
    {
        badge: 'Designers Choice • From ৳150',
        title: 'Canva Pro & Envato',
        highlight: 'Unlimited Creative Assets!',
        desc: 'Premium templates, stock videos, fonts & graphics for creators, agencies & freelancers.',
        cta: 'Shop Graphic Tools',
        category: 'Graphic Services',
        bg: 'from-cyan-50 via-indigo-50 to-violet-100 border-indigo-200',
        highlightCls: 'text-indigo-600',
        type: 'design',
    },
    {
        badge: '55% Off • Official Keys',
        title: 'Windows 11 & NordVPN',
        highlight: 'Genuine Keys — From ৳499',
        desc: 'Official retail activation keys with setup guide file & high-speed VPN privacy protection.',
        cta: 'Shop Software & VPN',
        category: 'Windows',
        bg: 'from-sky-50 via-blue-50 to-slate-200 border-sky-200',
        highlightCls: 'text-blue-700',
        type: 'windows',
    },
];

function handleSlideAction(slide) {
    if (slide.match) {
        const found = products.value.find((p) => p.name.toLowerCase().includes(slide.match));
        if (found) {
            router.push(`/product/${found.id}`);
            return;
        }
    }
    if (slide.category) {
        store.selectedCategory = slide.category;
    } else {
        store.selectedCategory = '';
    }
    document.getElementById('products')?.scrollIntoView({ behavior: 'smooth' });
}

function nextSlide() {
    activeSlide.value = (activeSlide.value + 1) % slides.length;
}
function prevSlide() {
    activeSlide.value = (activeSlide.value - 1 + slides.length) % slides.length;
}

api('/products').then((d) => (products.value = d));
api('/categories').then((d) => (apiCategories.value = d || []));

const dynamicCategories = computed(() => {
    const base = [{ name: '', label: 'All Products', icon: 'fa-solid fa-border-all', children: [] }];
    if (apiCategories.value.length) {
        return [
            ...base,
            ...apiCategories.value.map((c) => ({
                name: c.name,
                label: c.name,
                icon: c.icon || 'fa-solid fa-tag',
                children: c.children || [],
            })),
        ];
    }
    return base;
});

const flashDeals = computed(() => {
    const deals = products.value.filter((p) => p.is_flash_deal);
    return (deals.length ? deals : products.value).slice(0, 2);
});

const topSelling = computed(() =>
    [...products.value]
        .sort((a, b) => (b.reviews_count || 0) + (b.sold || 0) - ((a.reviews_count || 0) + (a.sold || 0)))
        .slice(0, 4)
);

const shown = computed(() =>
    products.value.filter((p) => {
        let matchCat = !store.selectedCategory;
        if (store.selectedCategory) {
            const parent = apiCategories.value.find((c) => c.name === store.selectedCategory);
            const subNames = parent?.children?.map((s) => s.name) || [];
            matchCat = p.category === store.selectedCategory || subNames.includes(p.category);
        }
        const q = (store.search || '').trim().toLowerCase();
        const matchSearch = !q || p.name.toLowerCase().includes(q) || (p.category || '').toLowerCase().includes(q);
        return matchCat && matchSearch;
    })
);

function buyNow(p) {
    cart.add(p);
    router.push('/checkout');
}

function badgeClass(badge) {
    const b = (badge || '').toLowerCase();
    if (b.includes('limited') || b.includes('stock')) return 'bg-gradient-to-r from-rose-600 to-pink-500 text-white';
    if (b.includes('admin')) return 'bg-gradient-to-r from-amber-400 to-orange-400 text-slate-900';
    return 'bg-gradient-to-r from-blue-600 to-cyan-500 text-white';
}

// Live Flash Deal Countdown + Hero Auto Slider
const countdown = ref({ days: 1, hours: 17, mins: 22, secs: 33 });
let timer = null;
let slideTimer = null;
onMounted(() => {
    let total = 1 * 86400 + 17 * 3600 + 22 * 60 + 33;
    timer = setInterval(() => {
        if (total > 0) total--;
        countdown.value = {
            days: Math.floor(total / 86400),
            hours: Math.floor((total % 86400) / 3600),
            mins: Math.floor((total % 3600) / 60),
            secs: total % 60,
        };
    }, 1000);
    slideTimer = setInterval(() => {
        if (!sliderPaused.value) nextSlide();
    }, 4500);
});
onUnmounted(() => {
    clearInterval(timer);
    clearInterval(slideTimer);
});

const perks = [
    { title: 'Fast Delivery all across the country', sub: 'Instant digital credentials & file access', icon: 'fa-solid fa-truck-fast', color: 'text-blue-600' },
    { title: 'Safe Payment', sub: 'bKash, Nagad, Rocket & Upay', icon: 'fa-solid fa-money-check-dollar', color: 'text-slate-700' },
    { title: 'Return Policy', sub: 'Full replacement guarantee', icon: 'fa-solid fa-rotate-left', color: 'text-amber-500' },
    { title: '100% Authentic Products', sub: 'Verified subscriptions & keys', icon: 'fa-solid fa-certificate', color: 'text-blue-600' },
];
</script>

<template>
    <!-- Hero: Categories Sidebar + Banner -->
    <section class="grid gap-4 lg:grid-cols-12 mb-5">
        <aside class="lg:col-span-3 bg-white rounded-md border border-slate-100 shadow-xs overflow-hidden self-start">
            <div class="divide-y divide-slate-100 text-sm">
                <button
                    v-for="c in showAllCategories ? dynamicCategories : dynamicCategories.slice(0, 8)"
                    :key="c.label"
                    @click="store.selectedCategory = c.name"
                    class="w-full flex items-center gap-3 px-4 py-2.5 text-left transition hover:bg-blue-50 hover:text-blue-600 cursor-pointer"
                    :class="store.selectedCategory === c.name ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-slate-700'"
                >
                    <i :class="[c.icon, 'w-4 text-center text-slate-500']"></i>
                    <span>{{ c.label }}</span>
                </button>
                <button
                    v-if="dynamicCategories.length > 8"
                    @click="showAllCategories = !showAllCategories"
                    class="w-full flex items-center justify-between px-4 py-2.5 text-xs font-semibold text-slate-500 hover:text-blue-600 cursor-pointer"
                >
                    <span>{{ showAllCategories ? 'Show Less' : 'View More' }}</span>
                    <span>&raquo;</span>
                </button>
            </div>
        </aside>

        <!-- Hero Promo Slider (5 Slides) -->
        <div
            @mouseenter="sliderPaused = true"
            @mouseleave="sliderPaused = false"
            class="lg:col-span-9 rounded-md border overflow-hidden relative min-h-[340px] md:h-[340px] flex items-center transition-colors duration-500 bg-gradient-to-r"
            :class="slides[activeSlide].bg"
        >
            <div class="w-full h-full px-10 py-6 md:px-12 flex flex-col md:flex-row items-center justify-between gap-6">
                <div class="max-w-md z-10">
                    <span class="inline-block bg-white text-slate-800 text-xs font-bold px-3 py-1 rounded-full mb-3 shadow-xs border border-slate-200">
                        {{ slides[activeSlide].badge }}
                    </span>
                    <h1 class="text-2xl md:text-3xl font-extrabold text-slate-900 leading-tight mb-2">
                        {{ slides[activeSlide].title }}
                        <span class="block italic font-serif" :class="slides[activeSlide].highlightCls">{{ slides[activeSlide].highlight }}</span>
                    </h1>
                    <p class="text-sm text-slate-600 mb-5 line-clamp-2 min-h-10">
                        {{ slides[activeSlide].desc }}
                    </p>
                    <div class="flex flex-wrap gap-3">
                        <button @click="handleSlideAction(slides[activeSlide])" class="bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-blue-700 hover:to-cyan-600 text-white text-sm font-bold px-5 py-2.5 rounded-md shadow-sm transition cursor-pointer">
                            {{ slides[activeSlide].cta }}
                        </button>
                        <RouterLink to="/orders" class="bg-white hover:bg-slate-50 text-slate-800 text-sm font-bold px-5 py-2.5 rounded-md border border-slate-200 transition">
                            My Access
                        </RouterLink>
                    </div>
                </div>

                <!-- Slide Visuals (Uniform Size) -->
                <div v-if="slides[activeSlide].type === 'browser'" class="bg-white/95 rounded-xl shadow-lg border border-slate-200 w-full max-w-sm h-[220px] flex flex-col overflow-hidden z-10 shrink-0">
                    <div class="bg-slate-100 px-3 py-2 flex items-center justify-between border-b border-slate-200">
                        <div class="flex gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-rose-400"></span>
                            <span class="w-2.5 h-2.5 rounded-full bg-amber-400"></span>
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-400"></span>
                        </div>
                        <span class="text-[10px] text-slate-400 font-mono">toolvault.store</span>
                    </div>
                    <div class="p-3.5 flex-1 grid grid-cols-4 gap-2 items-center">
                        <div class="h-16 rounded-lg bg-amber-400 text-slate-900 font-black grid place-items-center text-sm shadow-xs">S</div>
                        <div class="h-16 rounded-lg bg-violet-600 text-white font-black grid place-items-center text-sm shadow-xs">Ma</div>
                        <div class="h-16 rounded-lg bg-cyan-500 text-white font-bold grid place-items-center text-xs shadow-xs">Canva</div>
                        <div class="h-16 rounded-lg bg-emerald-600 text-white grid place-items-center text-sm shadow-xs"><i class="fa-solid fa-wand-magic-sparkles"></i></div>
                        <div class="h-16 rounded-lg bg-blue-600 text-white font-black grid place-items-center text-sm shadow-xs">Ps</div>
                        <div class="h-16 rounded-lg bg-lime-500 text-white grid place-items-center text-sm shadow-xs"><i class="fa-solid fa-leaf"></i></div>
                        <div class="h-16 rounded-lg bg-sky-500 text-white grid place-items-center text-sm shadow-xs"><i class="fa-brands fa-windows"></i></div>
                        <div class="h-16 rounded-lg bg-emerald-500 text-white font-black grid place-items-center text-sm shadow-xs">G</div>
                    </div>
                </div>

                <div v-else-if="slides[activeSlide].type === 'adobe'" class="bg-white/95 rounded-2xl shadow-lg border border-rose-100 p-5 w-full max-w-sm h-[220px] flex flex-col justify-center items-center text-center z-10 shrink-0">
                    <div class="w-14 h-14 rounded-full bg-gradient-to-tr from-rose-500 via-amber-400 to-sky-500 p-0.5 mb-3 shadow">
                        <div class="w-full h-full bg-white rounded-full grid place-items-center font-black text-rose-600 text-lg">CC</div>
                    </div>
                    <div class="grid grid-cols-4 gap-2 w-full max-w-60 mb-3">
                        <span class="py-1.5 text-xs font-bold rounded bg-sky-950 text-sky-300">Ps</span>
                        <span class="py-1.5 text-xs font-bold rounded bg-amber-950 text-amber-400">Ai</span>
                        <span class="py-1.5 text-xs font-bold rounded bg-violet-950 text-violet-300">Pr</span>
                        <span class="py-1.5 text-xs font-bold rounded bg-indigo-950 text-indigo-300">Ae</span>
                    </div>
                    <span class="inline-block text-xs font-bold bg-rose-600 text-white px-3 py-1 rounded-full">All Apps • ৳750/mo</span>
                </div>

                <div v-else-if="slides[activeSlide].type === 'chatgpt'" class="bg-white/95 rounded-2xl shadow-lg border border-emerald-100 p-5 w-full max-w-sm h-[220px] flex flex-col justify-center items-center text-center z-10 shrink-0">
                    <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white grid place-items-center text-2xl mb-3 shadow">
                        <i class="fa-solid fa-wand-magic-sparkles"></i>
                    </div>
                    <h3 class="font-extrabold text-slate-900">ChatGPT Plus</h3>
                    <p class="text-xs text-slate-500 mt-1 mb-3">GPT-4o • o1 • DALL·E • Data Analysis</p>
                    <span class="inline-block text-xs font-bold bg-emerald-600 text-white px-3 py-1 rounded-full">Instant Login • ৳1,299</span>
                </div>

                <div v-else-if="slides[activeSlide].type === 'design'" class="bg-white/95 rounded-2xl shadow-lg border border-indigo-100 p-5 w-full max-w-sm h-[220px] flex flex-col justify-center z-10 shrink-0">
                    <div class="grid grid-cols-2 gap-3 mb-3">
                        <div class="rounded-xl bg-gradient-to-br from-cyan-400 to-indigo-600 text-white p-4 text-center font-extrabold shadow-xs">Canva Pro<span class="block text-[11px] font-normal opacity-90">৳150</span></div>
                        <div class="rounded-xl bg-gradient-to-br from-lime-500 to-emerald-600 text-white p-4 text-center font-extrabold shadow-xs">Envato<span class="block text-[11px] font-normal opacity-90">৳199</span></div>
                    </div>
                    <p class="text-center text-xs font-semibold text-slate-600">Unlimited Creative Downloads</p>
                </div>

                <div v-else class="bg-white/95 rounded-2xl shadow-lg border border-sky-100 p-5 w-full max-w-sm h-[220px] flex flex-col justify-center z-10 shrink-0">
                    <div class="grid grid-cols-2 gap-3 mb-3">
                        <div class="rounded-xl bg-gradient-to-br from-blue-700 to-sky-500 text-white p-4 text-center font-extrabold shadow-xs"><i class="fa-brands fa-windows text-2xl block mb-1"></i>Win 11<span class="block text-[11px] font-normal opacity-90">৳499</span></div>
                        <div class="rounded-xl bg-gradient-to-br from-slate-800 to-blue-900 text-white p-4 text-center font-extrabold shadow-xs"><i class="fa-solid fa-shield-halved text-2xl block mb-1"></i>NordVPN<span class="block text-[11px] font-normal opacity-90">৳1,050</span></div>
                    </div>
                    <p class="text-center text-xs font-semibold text-slate-600">Official Keys & Secure Access</p>
                </div>
            </div>

            <!-- Prev / Next Arrows -->
            <button @click="prevSlide" aria-label="Previous slide" class="absolute left-2 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-white/80 hover:bg-white text-slate-700 shadow grid place-items-center cursor-pointer z-20 transition">
                <i class="fa-solid fa-chevron-left text-xs"></i>
            </button>
            <button @click="nextSlide" aria-label="Next slide" class="absolute right-2 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-white/80 hover:bg-white text-slate-700 shadow grid place-items-center cursor-pointer z-20 transition">
                <i class="fa-solid fa-chevron-right text-xs"></i>
            </button>

            <!-- Slide Dots -->
            <div class="absolute bottom-3 left-1/2 -translate-x-1/2 flex items-center gap-2 z-20">
                <button
                    v-for="(s, idx) in slides"
                    :key="s.title"
                    @click="activeSlide = idx"
                    :aria-label="`Go to slide ${idx + 1}`"
                    class="h-2 rounded-full transition-all cursor-pointer"
                    :class="activeSlide === idx ? 'w-6 bg-blue-600' : 'w-2 bg-slate-400/60 hover:bg-slate-600'"
                ></button>
            </div>
        </div>
    </section>

    <!-- Flash Deal Strip -->
    <section id="deals" class="bg-white rounded-md border border-slate-100 shadow-xs p-4 mb-7">
        <div class="flex flex-col lg:flex-row items-center gap-4">
            <!-- Countdown Box -->
            <div class="shrink-0 text-center lg:text-left lg:pr-4 lg:border-r border-slate-100">
                <h2 class="text-lg font-extrabold text-slate-800 mb-2">Flash Deal</h2>
                <div class="flex items-center gap-2">
                    <div v-for="(val, label) in { Day: countdown.days, Hours: countdown.hours, Min: countdown.mins, Sec: countdown.secs }" :key="label" class="bg-gradient-to-b from-slate-800 to-slate-950 text-white rounded px-2.5 py-1.5 min-w-12 text-center shadow-xs">
                        <span class="block text-sm font-extrabold leading-none">{{ String(val).padStart(2, '0') }}</span>
                        <span class="text-[10px] opacity-90">{{ label }}</span>
                    </div>
                </div>
            </div>

            <!-- Deal Cards -->
            <div class="flex-1 grid gap-3 sm:grid-cols-2 w-full">
                <div
                    v-for="p in flashDeals"
                    :key="p.id"
                    @click="router.push(`/product/${p.id}`)"
                    class="flex items-center gap-3 border border-slate-100 hover:border-blue-600 rounded-md p-2.5 cursor-pointer transition bg-slate-50/40"
                >
                    <div class="w-24 h-20 shrink-0">
                        <ProductThumb :product="p" compact />
                    </div>
                    <div class="min-w-0 flex-1">
                        <span class="inline-block bg-gradient-to-r from-blue-600 to-cyan-500 text-white text-[10px] font-bold px-2 py-0.5 rounded mb-1">
                            {{ p.badge || 'Hot Deal' }}
                        </span>
                        <h3 class="text-xs font-bold text-slate-800 truncate">{{ p.name }}</h3>
                        <div class="text-amber-400 text-[11px] my-1">
                            <i v-for="n in 5" :key="n" class="fa-solid fa-star"></i>
                            <span class="text-slate-500 ml-1">({{ p.reviews_count || 0 }})</span>
                        </div>
                        <div class="flex items-baseline gap-2">
                            <span class="text-sm font-extrabold text-orange-600">৳{{ p.price }}</span>
                            <span v-if="p.old_price" class="text-xs text-slate-400 line-through">৳{{ p.old_price }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- View All Button -->
            <a href="#products" @click="store.selectedCategory = ''" class="shrink-0 bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-blue-700 hover:to-cyan-600 text-white text-xs font-bold px-4 py-2.5 rounded-md transition shadow-xs">
                View All
            </a>
        </div>
    </section>

    <!-- Top Selling Products -->
    <section class="mb-8">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-xl font-extrabold text-slate-800">Top Selling Products</h2>
            <a href="#products" @click="store.selectedCategory = ''" class="text-xs font-bold text-blue-600 hover:underline">
                View All Products <i class="fa-solid fa-arrow-right ml-1"></i>
            </a>
        </div>
        <div class="grid gap-4 grid-cols-2 md:grid-cols-4">
            <article
                v-for="p in topSelling"
                :key="'top-' + p.id"
                class="bg-white rounded-md border border-slate-100 hover:border-blue-600 hover:shadow-md transition p-3 flex flex-col relative group"
            >
                <span v-if="p.badge" class="absolute top-3 left-3 z-10 text-[10px] font-bold px-2 py-0.5 rounded" :class="badgeClass(p.badge)">
                    {{ p.badge }}
                </span>
                <button
                    @click.stop="store.toggleWishlist(p.id)"
                    class="absolute top-3 right-3 z-10 w-7 h-7 rounded-full bg-white/90 shadow-xs grid place-items-center text-xs cursor-pointer"
                    :class="store.hasWishlist(p.id) ? 'text-rose-500' : 'text-slate-400 hover:text-rose-500'"
                    aria-label="Wishlist"
                >
                    <i :class="store.hasWishlist(p.id) ? 'fa-solid fa-heart' : 'fa-regular fa-heart'"></i>
                </button>

                <div @click="router.push(`/product/${p.id}`)" class="aspect-square mb-3 cursor-pointer">
                    <ProductThumb :product="p" />
                </div>

                <h3 @click="router.push(`/product/${p.id}`)" class="text-sm font-semibold text-slate-800 line-clamp-2 min-h-10 cursor-pointer hover:text-blue-600">
                    {{ p.name }}
                </h3>
                <div class="text-amber-400 text-[11px] my-1.5">
                    <i v-for="n in 5" :key="n" class="fa-solid fa-star"></i>
                    <span class="text-slate-500 ml-1">({{ p.reviews_count || 0 }})</span>
                </div>
                <div class="flex items-baseline gap-2 mb-3">
                    <span class="text-base font-extrabold text-orange-600">৳{{ p.price }}</span>
                    <span v-if="p.old_price" class="text-xs text-slate-400 line-through">৳{{ p.old_price }}</span>
                </div>

                <div class="mt-auto flex gap-2">
                    <RouterLink v-if="cart.has(p.id)" to="/cart" class="flex-1 text-center text-xs font-bold py-2 rounded border border-blue-600 text-blue-600 hover:bg-blue-50">
                        View Cart
                    </RouterLink>
                    <button v-else @click="cart.add(p)" class="flex-1 text-xs font-bold py-2 rounded bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-blue-700 hover:to-cyan-600 text-white cursor-pointer transition">
                        Add to Cart
                    </button>
                </div>
            </article>
        </div>
    </section>

    <!-- Feature Products -->
    <section id="products" class="scroll-mt-32 mb-8">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <h2 class="text-xl font-extrabold text-slate-800">Feature Products</h2>
            <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                <button
                    @click="store.selectedCategory = ''"
                    class="px-3 py-1.5 rounded-md transition cursor-pointer"
                    :class="store.selectedCategory === '' ? 'bg-gradient-to-r from-blue-600 to-cyan-500 text-white' : 'bg-white text-slate-600 hover:text-blue-600'"
                >
                    All Product
                </button>
                <button
                    v-for="cat in ['Windows', 'Graphic Services', 'Subscription', 'Education', 'VPN']"
                    :key="cat"
                    @click="store.selectedCategory = cat"
                    class="px-3 py-1.5 rounded-md transition cursor-pointer"
                    :class="store.selectedCategory === cat ? 'bg-gradient-to-r from-blue-600 to-cyan-500 text-white' : 'bg-white text-slate-600 hover:text-blue-600'"
                >
                    {{ cat }}
                </button>
            </div>
        </div>

        <p v-if="!shown.length" class="bg-white rounded-md p-10 text-center text-slate-500">
            No matching tools found.
            <button @click="store.selectedCategory = ''; store.search = ''" class="text-blue-600 font-bold underline ml-1 cursor-pointer">Reset Filter</button>
        </p>

        <div class="grid gap-4 grid-cols-2 md:grid-cols-4">
            <article
                v-for="p in shown"
                :key="p.id"
                class="bg-white rounded-md border border-slate-100 hover:border-blue-600 hover:shadow-md transition p-3 flex flex-col relative"
            >
                <span v-if="p.badge" class="absolute top-3 left-3 z-10 text-[10px] font-bold px-2 py-0.5 rounded" :class="badgeClass(p.badge)">
                    {{ p.badge }}
                </span>
                <button
                    @click.stop="store.toggleWishlist(p.id)"
                    class="absolute top-3 right-3 z-10 w-7 h-7 rounded-full bg-white/90 shadow-xs grid place-items-center text-xs cursor-pointer"
                    :class="store.hasWishlist(p.id) ? 'text-rose-500' : 'text-slate-400 hover:text-rose-500'"
                    aria-label="Wishlist"
                >
                    <i :class="store.hasWishlist(p.id) ? 'fa-solid fa-heart' : 'fa-regular fa-heart'"></i>
                </button>

                <div @click="router.push(`/product/${p.id}`)" class="aspect-square mb-3 cursor-pointer">
                    <ProductThumb :product="p" />
                </div>

                <h3 @click="router.push(`/product/${p.id}`)" class="text-sm font-semibold text-slate-800 line-clamp-2 min-h-10 cursor-pointer hover:text-blue-600">
                    {{ p.name }}
                </h3>
                <div class="text-amber-400 text-[11px] my-1.5">
                    <i v-for="n in 5" :key="n" class="fa-solid fa-star"></i>
                    <span class="text-slate-500 ml-1">({{ p.reviews_count || 0 }})</span>
                </div>
                <div class="flex items-baseline gap-2 mb-3">
                    <span class="text-base font-extrabold text-orange-600">৳{{ p.price }}</span>
                    <span v-if="p.old_price" class="text-xs text-slate-400 line-through">৳{{ p.old_price }}</span>
                </div>

                <div class="mt-auto flex gap-2">
                    <RouterLink v-if="cart.has(p.id)" to="/cart" class="flex-1 text-center text-xs font-bold py-2 rounded border border-blue-600 text-blue-600 hover:bg-blue-50">
                        View Cart
                    </RouterLink>
                    <button v-else @click="cart.add(p)" class="flex-1 text-xs font-bold py-2 rounded bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-blue-700 hover:to-cyan-600 text-white cursor-pointer transition">
                        Add to Cart
                    </button>
                    <button @click="buyNow(p)" class="px-3 text-xs font-bold py-2 rounded bg-slate-900 hover:bg-slate-800 text-white cursor-pointer transition">
                        Buy
                    </button>
                </div>
            </article>
        </div>

        <div class="text-center mt-6">
            <button @click="store.selectedCategory = ''; store.search = ''" class="bg-white border border-slate-200 hover:border-blue-600 text-slate-700 hover:text-blue-600 text-xs font-bold px-6 py-2.5 rounded-md shadow-xs cursor-pointer transition">
                All Products <i class="fa-solid fa-arrow-right ml-1"></i>
            </button>
        </div>
    </section>

    <!-- Trust Perks & Info Strip matching PDF -->
    <section id="perks" class="space-y-4 mb-8">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div v-for="perk in perks" :key="perk.title" class="bg-white rounded-md border border-slate-100 p-4 flex items-center gap-3 shadow-xs">
                <i :class="[perk.icon, perk.color, 'text-2xl shrink-0']"></i>
                <div>
                    <h3 class="text-xs font-bold text-slate-800">{{ perk.title }}</h3>
                    <p class="text-[11px] text-slate-500">{{ perk.sub }}</p>
                </div>
            </div>
        </div>

        <div class="grid gap-3 sm:grid-cols-3">
            <a href="#footer" class="bg-white rounded-md border border-slate-100 p-5 text-center hover:border-blue-600 transition shadow-xs">
                <i class="fa-solid fa-building text-2xl text-blue-600 mb-2"></i>
                <span class="block text-xs font-bold text-slate-700">ABOUT US</span>
            </a>
            <a href="#footer" class="bg-white rounded-md border border-slate-100 p-5 text-center hover:border-blue-600 transition shadow-xs">
                <i class="fa-solid fa-headset text-2xl text-blue-600 mb-2"></i>
                <span class="block text-xs font-bold text-slate-700">CONTACT US</span>
            </a>
            <RouterLink to="/orders" class="bg-white rounded-md border border-slate-100 p-5 text-center hover:border-blue-600 transition shadow-xs">
                <i class="fa-solid fa-circle-question text-2xl text-amber-500 mb-2"></i>
                <span class="block text-xs font-bold text-slate-700">FAQ & ACCESS GUIDE</span>
            </RouterLink>
        </div>
    </section>

    <!-- Brand Logos Strip -->
    <section class="bg-white rounded-md border border-slate-100 px-6 py-4 flex flex-wrap items-center justify-around gap-6 text-slate-400 font-bold text-sm">
        <span class="flex items-center gap-1.5"><i class="fa-solid fa-robot text-blue-500"></i> freepik</span>
        <span class="flex items-center gap-1.5"><i class="fa-brands fa-microsoft text-sky-600"></i> Microsoft</span>
        <span class="flex items-center gap-1.5"><i class="fa-solid fa-a text-rose-600"></i> Adobe</span>
        <span class="flex items-center gap-1.5"><i class="fa-solid fa-film text-amber-500"></i> Storyblocks</span>
        <span class="flex items-center gap-1.5"><i class="fa-solid fa-shield-halved text-emerald-600"></i> ExpressVPN</span>
    </section>
</template>
