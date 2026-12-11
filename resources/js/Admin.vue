<script setup>
import { ref, reactive, computed, onMounted, onUnmounted } from 'vue';
import Swal from 'sweetalert2';
import { api, downloadOrderFile, store, toast } from './api';
import ProductThumb from './components/ProductThumb.vue';

const data = ref(null);
// Sections: 'overview' | 'products-all' | 'products-create' | 'categories' | 'orders-all' | 'orders-pending' | 'orders-cancelled' | 'delivery-completed' | 'delivery-pending' | 'delivery-cancelled' | 'customers' | 'gateways' | 'settings'
const section = ref('overview');
const openMenus = reactive({ products: true, orders: true, delivery: true });

const orderFiles = ref({});
const productImages = ref({});
const productImagePreview = ref('');
const productAccessFiles = ref({});
const productDataTab = ref('general'); // 'general' | 'access' | 'display'
const catForm = reactive({ id: null, name: '', parent_id: '', icon: 'fa-solid fa-tag', active: true });
const adminForm = reactive({ email: '', password: '' });
const settingsForm = reactive({
    site_name: 'ToolVault',
    support_phone: '01790647979',
    support_email: 'support@toolvault.store',
    address: 'Uttara Sec 12, Dhaka 1230, Bangladesh',
    payment_gateways: [],
});

const sidebarCollapsed = ref(false);
const isMobileOpen = ref(false);
const isNotifOpen = ref(false);
const isProfileOpen = ref(false);
const searchQuery = ref('');
const notifRef = ref(null);
const profileRef = ref(null);

const isAdmin = computed(() => !!(store.token && store.user?.is_admin));

const blankProduct = () => ({
    id: null,
    name: '',
    description: '',
    price: '',
    old_price: '',
    days: 30,
    category: 'Graphic Services',
    badge: '',
    image: '',
    is_featured: true,
    is_flash_deal: false,
    active: true,
    default_access_email: '',
    default_access_password: '',
    default_access_note: '',
    default_access_file_name: '',
});
const draft = ref(blankProduct());

const orderList = computed(() => {
    let list = data.value?.orders || [];
    if (section.value === 'orders-pending' || section.value === 'delivery-pending') {
        list = list.filter((o) => o.status === 'pending');
    } else if (section.value === 'orders-cancelled' || section.value === 'delivery-cancelled') {
        list = list.filter((o) => o.status === 'rejected');
    } else if (section.value === 'delivery-completed') {
        list = list.filter((o) => o.status === 'approved');
    }

    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return list;
    return list.filter(
        (o) =>
            (o.user?.name || '').toLowerCase().includes(q) ||
            (o.user?.email || '').toLowerCase().includes(q) ||
            (o.product?.name || '').toLowerCase().includes(q) ||
            (o.trx_id || '').toLowerCase().includes(q)
    );
});

const filteredProducts = computed(() => {
    const list = data.value?.products || [];
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return list;
    return list.filter(
        (p) =>
            (p.name || '').toLowerCase().includes(q) ||
            (p.category || '').toLowerCase().includes(q)
    );
});

const isOrderSection = computed(() =>
    ['orders-all', 'orders-pending', 'orders-cancelled', 'delivery-completed', 'delivery-pending', 'delivery-cancelled'].includes(section.value)
);

const productSlug = computed(() =>
    (draft.value.name || 'new-product')
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-|-$/g, '') || 'new-product'
);

const descriptionWordCount = computed(() => {
    const text = (draft.value.description || '').trim();
    return text ? text.split(/\s+/).length : 0;
});

const sectionTitle = computed(() => {
    const titles = {
        overview: 'Dashboard Overview',
        'products-all': 'All Products',
        'products-create': draft.value.id ? `Edit Product #${draft.value.id}` : 'Create New Product',
        categories: 'Categories & Subcategories',
        'orders-all': 'All Orders',
        'orders-pending': 'Pending Orders',
        'orders-cancelled': 'Cancelled Orders',
        'delivery-completed': 'Completed Delivery',
        'delivery-pending': 'Pending Delivery',
        'delivery-cancelled': 'Cancelled Delivery',
        customers: 'All Customers',
        gateways: 'Payment Gateways',
        settings: 'Store Settings',
    };
    return titles[section.value] || 'Admin Panel';
});

function go(sec) {
    section.value = sec;
    isMobileOpen.value = false;
}

function startCreateProduct() {
    draft.value = blankProduct();
    productImages.value = {};
    productImagePreview.value = '';
    go('products-create');
}

function editProduct(p) {
    draft.value = {
        ...blankProduct(),
        ...p,
        active: !!p.active,
        is_featured: !!p.is_featured,
        is_flash_deal: !!p.is_flash_deal,
    };
    productImages.value = {};
    productImagePreview.value = p.image || '';
    go('products-create');
}

function handleSidebarToggle() {
    if (window.innerWidth < 768) {
        isMobileOpen.value = !isMobileOpen.value;
    } else {
        sidebarCollapsed.value = !sidebarCollapsed.value;
    }
}

function handleClickOutside(e) {
    if (notifRef.value && !notifRef.value.contains(e.target)) isNotifOpen.value = false;
    if (profileRef.value && !profileRef.value.contains(e.target)) isProfileOpen.value = false;
}

async function adminSignIn() {
    const d = await api('/admin/login', adminForm);
    store.set(d.token, d.user);
    adminForm.password = '';
    toast('Welcome to ToolVault Admin!');
    await load();
}

async function adminLogout() {
    isProfileOpen.value = false;
    try {
        await api('/logout', {});
    } catch {
        // ignore
    } finally {
        store.set();
        data.value = null;
        toast('Signed out', 'info');
    }
}

async function load() {
    if (!isAdmin.value) return;
    const res = await api('/admin');
    res.products.forEach((p) => {
        p.active = !!p.active;
        p.is_featured = !!p.is_featured;
        p.is_flash_deal = !!p.is_flash_deal;
    });
    // Pre-fill pending orders with product default access if empty
    res.orders.forEach((o) => {
        if (o.status === 'pending' && o.product) {
            if (!o.access_email && o.product.default_access_email) o.access_email = o.product.default_access_email;
            if (!o.access_password && o.product.default_access_password) o.access_password = o.product.default_access_password;
            if (!o.access_note && o.product.default_access_note) o.access_note = o.product.default_access_note;
        }
    });
    data.value = res;
    if (res.settings) {
        settingsForm.site_name = res.settings.site_name;
        settingsForm.support_phone = res.settings.support_phone;
        settingsForm.support_email = res.settings.support_email;
        settingsForm.address = res.settings.address;
        settingsForm.payment_gateways = res.settings.payment_gateways || [];
    }
}

function onOrderFileChange(orderId, e) {
    const file = e.target.files?.[0];
    if (file) orderFiles.value[orderId] = file;
}

async function decide(o, status) {
    const fd = new FormData();
    fd.append('status', status);
    if (o.access_email) fd.append('access_email', o.access_email);
    if (o.access_password) fd.append('access_password', o.access_password);
    if (o.access_note) fd.append('access_note', o.access_note);
    if (orderFiles.value[o.id]) fd.append('access_file', orderFiles.value[o.id]);

    await api('/admin/orders/' + o.id, fd);
    delete orderFiles.value[o.id];
    toast(status === 'approved' ? 'Order approved & access delivered!' : 'Order cancelled', status === 'approved' ? 'success' : 'info');
    await load();
}

function onProductImageChange(e) {
    const file = e.target.files?.[0];
    if (file) {
        productImages.value.current = file;
        productImagePreview.value = URL.createObjectURL(file);
    }
}

function clearProductImage() {
    productImages.value = {};
    productImagePreview.value = '';
    draft.value.image = '';
}

async function saveCategory() {
    await api('/admin/categories', {
        id: catForm.id,
        name: catForm.name,
        parent_id: catForm.parent_id || null,
        icon: catForm.icon || 'fa-solid fa-tag',
        active: !!catForm.active,
    });
    Object.assign(catForm, { id: null, name: '', parent_id: '', icon: 'fa-solid fa-tag', active: true });
    toast('Category saved!');
    await load();
}

function editCategory(c) {
    Object.assign(catForm, {
        id: c.id,
        name: c.name,
        parent_id: c.parent_id || '',
        icon: c.icon || 'fa-solid fa-tag',
        active: !!c.active,
    });
}

async function removeCategory(c) {
    const res = await Swal.fire({
        title: `Delete "${c.name}"?`,
        text: 'Subcategories under this category will also be deleted.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e11d48',
        confirmButtonText: 'Yes, delete',
    });
    if (!res.isConfirmed) return;
    await fetch(`/api/admin/categories/${c.id}`, {
        method: 'DELETE',
        headers: { Accept: 'application/json', Authorization: 'Bearer ' + store.token },
    });
    toast('Category deleted');
    await load();
}

function onProductAccessFileChange(e) {
    const file = e.target.files?.[0];
    if (file) productAccessFiles.value.current = file;
}

async function saveProduct() {
    const p = draft.value;
    const fd = new FormData();
    if (p.id) fd.append('id', p.id);
    fd.append('name', p.name || '');
    if (p.description) fd.append('description', p.description);
    fd.append('price', p.price);
    if (p.old_price) fd.append('old_price', p.old_price);
    fd.append('days', p.days || 30);
    if (p.category) fd.append('category', p.category);
    if (p.badge) fd.append('badge', p.badge);
    if (p.image) fd.append('image', p.image);
    fd.append('active', p.active ? '1' : '0');
    fd.append('is_featured', p.is_featured ? '1' : '0');
    fd.append('is_flash_deal', p.is_flash_deal ? '1' : '0');
    if (p.default_access_email) fd.append('default_access_email', p.default_access_email);
    if (p.default_access_password) fd.append('default_access_password', p.default_access_password);
    if (p.default_access_note) fd.append('default_access_note', p.default_access_note);
    if (productImages.value.current) fd.append('image_file', productImages.value.current);
    if (productAccessFiles.value.current) fd.append('default_access_file', productAccessFiles.value.current);

    await api('/admin/products', fd);
    productImages.value = {};
    productImagePreview.value = '';
    productAccessFiles.value = {};
    draft.value = blankProduct();
    toast('Product saved successfully!');
    await load();
    go('products-all');
}

async function removeProduct(p) {
    const res = await Swal.fire({
        title: `Delete "${p.name}"?`,
        text: 'If this product has existing orders, it will be deactivated instead.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e11d48',
        confirmButtonText: 'Yes, delete',
    });
    if (!res.isConfirmed) return;

    await fetch(`/api/admin/products/${p.id}`, {
        method: 'DELETE',
        headers: {
            Accept: 'application/json',
            Authorization: 'Bearer ' + store.token,
        },
    });
    toast('Product removed');
    await load();
}

async function saveSettings() {
    const updated = await api('/admin/settings', settingsForm);
    store.settings = updated;
    toast('Settings & Payment Gateways saved!');
    await load();
}

onMounted(() => {
    document.addEventListener('click', handleClickOutside);
    load();
});
onUnmounted(() => {
    document.removeEventListener('click', handleClickOutside);
});
</script>

<template>
    <!-- Dedicated Admin Login Page at /admin -->
    <div v-if="!isAdmin" class="min-h-screen bg-[#eef2f6] flex items-center justify-center p-4">
        <div class="max-w-md w-full bg-white rounded-2xl border border-slate-200 shadow-lg p-6 sm:p-8">
            <div class="text-center mb-6">
                <div class="w-12 h-12 rounded-xl bg-gradient-to-tr from-blue-600 to-cyan-500 text-white grid place-items-center text-xl mx-auto mb-3 shadow-sm">
                    <i class="fa-solid fa-cubes"></i>
                </div>
                <h1 class="text-2xl font-extrabold text-slate-900">ToolVault Admin</h1>
                <p class="text-xs text-slate-500 mt-1">Sign in with your administrator credentials to manage tools &amp; orders.</p>
            </div>

            <div v-if="store.token && !store.user?.is_admin" class="mb-4 bg-amber-50 border border-amber-200 text-amber-800 text-xs rounded-lg p-3">
                You are currently signed in as a regular user ({{ store.user?.email }}). Please sign in with an admin account below.
            </div>

            <form @submit.prevent="adminSignIn" class="space-y-3.5">
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Admin Email</label>
                    <input v-model="adminForm.email" type="email" required placeholder="farukmia7979@gmail.com" class="w-full border border-slate-300 rounded-xl p-2.5 text-sm outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/15" />
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Password</label>
                    <input v-model="adminForm.password" type="password" required placeholder="Admin password" class="w-full border border-slate-300 rounded-xl p-2.5 text-sm outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/15" />
                </div>
                <button class="w-full bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-blue-700 hover:to-cyan-600 text-white rounded-xl py-2.5 font-bold text-sm cursor-pointer transition shadow-sm">
                    Login to Admin Panel
                </button>
            </form>

            <div class="text-center mt-5 pt-4 border-t border-slate-100">
                <RouterLink to="/" class="text-xs font-bold text-slate-500 hover:text-blue-600">
                    <i class="fa-solid fa-arrow-left mr-1"></i> Back to Storefront
                </RouterLink>
            </div>
        </div>
    </div>

    <!-- SRKhan-Style Admin Portal Layout -->
    <div v-else class="admin-portal h-screen w-screen flex flex-col bg-[#eef2f6] text-slate-800 overflow-hidden font-sans antialiased">
        <!-- Top Navbar -->
        <header class="bg-white border-b border-slate-200/80 h-20 sticky top-0 z-30 flex items-center justify-between shadow-2xs select-none shrink-0">
            <div class="flex items-center h-full flex-1 min-w-0">
                <div
                    :class="[
                        'h-full flex items-center px-4 sm:px-6 shrink-0 transition-all duration-300 ease-in-out border-r border-slate-100',
                        sidebarCollapsed ? 'w-20 justify-center' : 'w-64',
                    ]"
                >
                    <button @click="go('overview')" class="flex items-center gap-2.5 cursor-pointer text-left">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-tr from-blue-600 to-cyan-500 text-white shadow-xs shrink-0">
                            <i class="fa-solid fa-cubes"></i>
                        </span>
                        <span v-if="!sidebarCollapsed" class="border-l border-slate-200 pl-2.5">
                            <span class="block text-sm font-black tracking-tight text-slate-900 leading-none uppercase">
                                {{ settingsForm.site_name || 'TOOLVAULT' }}
                            </span>
                            <span class="block text-[9px] font-bold uppercase tracking-wider text-blue-600 mt-0.5">
                                Admin Panel
                            </span>
                        </span>
                    </button>
                </div>

                <!-- Hamburger & Search -->
                <div class="flex items-center gap-3 sm:gap-4 flex-1 px-4 sm:px-6 min-w-0">
                    <button
                        type="button"
                        aria-label="Toggle sidebar navigation"
                        class="w-9 h-9 rounded-xl flex items-center justify-center bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white border border-blue-200/70 transition-all cursor-pointer shadow-2xs shrink-0"
                        @click="handleSidebarToggle"
                    >
                        <i class="fa-solid fa-bars text-sm"></i>
                    </button>

                    <form class="relative max-w-xs w-full hidden sm:block" @submit.prevent="go(section.startsWith('products') ? 'products-all' : 'orders-all')">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <i class="fa-solid fa-magnifying-glass text-xs"></i>
                        </span>
                        <input
                            v-model="searchQuery"
                            type="search"
                            placeholder="Search orders, trx_id or products..."
                            class="w-full bg-[#f8fafc] hover:bg-slate-100/80 focus:bg-white text-slate-800 text-sm rounded-xl pl-9 pr-10 py-2 border border-slate-200/80 focus:border-blue-600 focus:ring-2 focus:ring-blue-600/15 outline-none transition-all"
                        />
                        <button
                            type="submit"
                            class="absolute inset-y-1.5 right-1.5 px-2 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white flex items-center justify-center transition-colors cursor-pointer border border-blue-200/70"
                        >
                            <i class="fa-solid fa-arrow-right text-xs"></i>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Right Controls -->
            <div class="flex items-center gap-2 sm:gap-3 px-4 sm:px-6 shrink-0">
                <button
                    @click="startCreateProduct"
                    class="hidden md:inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-white bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-blue-700 hover:to-cyan-600 rounded-xl shadow-xs cursor-pointer transition"
                >
                    <i class="fa-solid fa-plus text-[10px]"></i>
                    <span>Create Product</span>
                </button>

                <RouterLink
                    to="/"
                    target="_blank"
                    class="hidden lg:inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:text-blue-600 bg-[#f8fafc] hover:bg-blue-50 rounded-xl border border-slate-200/80 transition-all"
                >
                    <span>Live Site</span>
                    <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                </RouterLink>

                <!-- Notifications -->
                <div ref="notifRef" class="relative">
                    <button
                        type="button"
                        class="w-9 h-9 rounded-xl flex items-center justify-center bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white border border-blue-200/70 transition-colors cursor-pointer relative"
                        @click="isNotifOpen = !isNotifOpen"
                    >
                        <i class="fa-regular fa-bell text-sm"></i>
                        <span v-if="(data?.pending || 0) > 0" class="absolute top-1.5 right-1.5 w-2 h-2 bg-rose-500 rounded-full ring-2 ring-white"></span>
                    </button>

                    <div v-if="isNotifOpen" class="absolute right-0 mt-2 w-72 bg-white rounded-2xl shadow-xl border border-slate-100 py-3 z-50">
                        <div class="px-4 pb-2 border-b border-slate-100 flex items-center justify-between">
                            <h5 class="text-xs font-bold text-slate-800">Notifications</h5>
                            <span class="text-[10px] font-bold text-blue-600 bg-blue-50 px-2 py-0.5 rounded-full border border-blue-200/60">
                                {{ data?.pending || 0 }} pending
                            </span>
                        </div>
                        <div class="p-3 text-xs">
                            <button @click="go('orders-pending'); isNotifOpen = false" class="w-full text-left py-2 flex items-start gap-3 hover:bg-slate-50 rounded-lg px-2 cursor-pointer">
                                <div class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-cart-shopping text-xs"></i>
                                </div>
                                <div>
                                    <p class="font-semibold text-slate-800">{{ data?.pending || 0 }} Pending Orders</p>
                                    <p class="text-[11px] text-slate-400">Waiting for payment verification &amp; delivery</p>
                                </div>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Profile Dropdown -->
                <div ref="profileRef" class="relative">
                    <button
                        type="button"
                        class="flex items-center gap-2 pl-1 pr-2.5 py-1 rounded-full bg-blue-50 hover:bg-blue-100 border border-blue-200/70 transition-all cursor-pointer"
                        @click="isProfileOpen = !isProfileOpen"
                    >
                        <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-blue-600 to-cyan-500 flex items-center justify-center text-white text-xs font-bold shadow-xs">
                            {{ (store.user?.name || 'A')[0] }}
                        </div>
                        <i class="fa-solid fa-gear text-xs text-blue-600"></i>
                    </button>

                    <div v-if="isProfileOpen" class="absolute right-0 mt-2 w-56 bg-white rounded-2xl shadow-xl border border-slate-100 py-2 z-50 text-xs">
                        <div class="px-4 py-2 border-b border-slate-100">
                            <p class="font-bold text-slate-800">{{ store.user?.name || 'Admin' }}</p>
                            <p class="text-[11px] text-slate-400 font-mono truncate">{{ store.user?.email }}</p>
                        </div>
                        <div class="py-1">
                            <button @click="go('overview'); isProfileOpen = false" class="w-full text-left px-4 py-2 text-slate-700 hover:bg-blue-50 hover:text-blue-600 cursor-pointer">Dashboard Overview</button>
                            <button @click="go('gateways'); isProfileOpen = false" class="w-full text-left px-4 py-2 text-slate-700 hover:bg-blue-50 hover:text-blue-600 cursor-pointer">Payment Gateways</button>
                            <button @click="go('settings'); isProfileOpen = false" class="w-full text-left px-4 py-2 text-slate-700 hover:bg-blue-50 hover:text-blue-600 cursor-pointer">Store Settings</button>
                            <button @click="adminLogout" class="w-full text-left px-4 py-2 text-rose-600 hover:bg-rose-50 cursor-pointer">Sign Out</button>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Container -->
        <div class="flex-1 flex overflow-hidden">
            <div v-if="isMobileOpen" class="fixed inset-0 bg-black/40 z-40 md:hidden" @click="isMobileOpen = false"></div>

            <!-- Left Sidebar with Sub-Menus -->
            <aside
                :class="[
                    'bg-white border-r border-slate-200/80 flex flex-col justify-between transition-all duration-300 ease-in-out shrink-0 select-none z-20',
                    sidebarCollapsed ? 'w-20' : 'w-64',
                    isMobileOpen ? 'fixed inset-y-0 left-0 shadow-2xl z-50 flex' : 'hidden md:flex',
                ]"
            >
                <div class="flex-1 overflow-y-auto px-3.5 py-5 space-y-5">
                    <!-- 1. DASHBOARD -->
                    <div>
                        <div v-if="!sidebarCollapsed" class="px-2 mb-1.5 text-[11px] font-bold text-slate-400 uppercase tracking-wider">Dashboard</div>
                        <button
                            @click="go('overview')"
                            :class="[
                                'w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium text-sm text-slate-700 hover:bg-blue-50 hover:text-blue-600 transition-all cursor-pointer',
                                section === 'overview' ? 'admin-nav-active' : '',
                            ]"
                        >
                            <i class="fa-solid fa-chart-pie w-5 text-center shrink-0"></i>
                            <span v-if="!sidebarCollapsed">Overview</span>
                        </button>
                    </div>

                    <!-- 2. PRODUCTS (Submenu: All Products, Create Product) -->
                    <div>
                        <button
                            @click="sidebarCollapsed ? go('products-all') : (openMenus.products = !openMenus.products)"
                            class="w-full flex items-center justify-between px-3.5 py-2 rounded-xl text-xs font-bold text-slate-500 uppercase tracking-wider hover:text-blue-600 cursor-pointer"
                        >
                            <span class="flex items-center gap-2.5">
                                <i class="fa-solid fa-box-open w-5 text-center shrink-0 text-sm"></i>
                                <span v-if="!sidebarCollapsed">Products</span>
                            </span>
                            <i v-if="!sidebarCollapsed" class="fa-solid text-[10px]" :class="openMenus.products ? 'fa-chevron-down' : 'fa-chevron-right'"></i>
                        </button>
                        <ul v-if="!sidebarCollapsed && openMenus.products" class="mt-1 space-y-1 pl-3">
                            <li>
                                <button
                                    @click="go('products-all')"
                                    :class="[
                                        'w-full flex items-center justify-between px-3 py-2 rounded-xl font-medium text-sm text-slate-700 hover:bg-blue-50 hover:text-blue-600 transition-all cursor-pointer',
                                        section === 'products-all' ? 'admin-nav-active' : '',
                                    ]"
                                >
                                    <span><i class="fa-solid fa-list-ul w-4 mr-2 text-xs"></i>All Products</span>
                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full bg-slate-100 text-slate-600">{{ data?.products?.length || 0 }}</span>
                                </button>
                            </li>
                            <li>
                                <button
                                    @click="startCreateProduct"
                                    :class="[
                                        'w-full flex items-center px-3 py-2 rounded-xl font-medium text-sm text-slate-700 hover:bg-blue-50 hover:text-blue-600 transition-all cursor-pointer',
                                        section === 'products-create' ? 'admin-nav-active' : '',
                                    ]"
                                >
                                    <i class="fa-solid fa-circle-plus w-4 mr-2 text-xs"></i>Create Product
                                </button>
                            </li>
                            <li>
                                <button
                                    @click="go('categories')"
                                    :class="[
                                        'w-full flex items-center justify-between px-3 py-2 rounded-xl font-medium text-sm text-slate-700 hover:bg-blue-50 hover:text-blue-600 transition-all cursor-pointer',
                                        section === 'categories' ? 'admin-nav-active' : '',
                                    ]"
                                >
                                    <span><i class="fa-solid fa-folder-tree w-4 mr-2 text-xs"></i>Categories</span>
                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full bg-slate-100 text-slate-600">{{ data?.categories?.length || 0 }}</span>
                                </button>
                            </li>
                        </ul>
                    </div>

                    <!-- 3. ORDERS (Submenu: All Orders, Pending Orders, Cancelled Orders) -->
                    <div>
                        <button
                            @click="sidebarCollapsed ? go('orders-all') : (openMenus.orders = !openMenus.orders)"
                            class="w-full flex items-center justify-between px-3.5 py-2 rounded-xl text-xs font-bold text-slate-500 uppercase tracking-wider hover:text-blue-600 cursor-pointer"
                        >
                            <span class="flex items-center gap-2.5">
                                <i class="fa-solid fa-cart-shopping w-5 text-center shrink-0 text-sm"></i>
                                <span v-if="!sidebarCollapsed">Orders</span>
                            </span>
                            <i v-if="!sidebarCollapsed" class="fa-solid text-[10px]" :class="openMenus.orders ? 'fa-chevron-down' : 'fa-chevron-right'"></i>
                        </button>
                        <ul v-if="!sidebarCollapsed && openMenus.orders" class="mt-1 space-y-1 pl-3">
                            <li>
                                <button
                                    @click="go('orders-all')"
                                    :class="[
                                        'w-full flex items-center justify-between px-3 py-2 rounded-xl font-medium text-sm text-slate-700 hover:bg-blue-50 hover:text-blue-600 transition-all cursor-pointer',
                                        section === 'orders-all' ? 'admin-nav-active' : '',
                                    ]"
                                >
                                    <span><i class="fa-solid fa-receipt w-4 mr-2 text-xs"></i>All Orders</span>
                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full bg-slate-100 text-slate-600">{{ data?.orders?.length || 0 }}</span>
                                </button>
                            </li>
                            <li>
                                <button
                                    @click="go('orders-pending')"
                                    :class="[
                                        'w-full flex items-center justify-between px-3 py-2 rounded-xl font-medium text-sm text-slate-700 hover:bg-blue-50 hover:text-blue-600 transition-all cursor-pointer',
                                        section === 'orders-pending' ? 'admin-nav-active' : '',
                                    ]"
                                >
                                    <span><i class="fa-regular fa-clock w-4 mr-2 text-xs"></i>Pending Orders</span>
                                    <span v-if="(data?.pending || 0) > 0" class="text-[10px] font-bold px-1.5 py-0.5 rounded-full bg-amber-100 text-amber-700">{{ data.pending }}</span>
                                </button>
                            </li>
                            <li>
                                <button
                                    @click="go('orders-cancelled')"
                                    :class="[
                                        'w-full flex items-center justify-between px-3 py-2 rounded-xl font-medium text-sm text-slate-700 hover:bg-blue-50 hover:text-blue-600 transition-all cursor-pointer',
                                        section === 'orders-cancelled' ? 'admin-nav-active' : '',
                                    ]"
                                >
                                    <span><i class="fa-solid fa-ban w-4 mr-2 text-xs"></i>Cancelled Orders</span>
                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full bg-rose-100 text-rose-600">{{ data?.rejected || 0 }}</span>
                                </button>
                            </li>
                        </ul>
                    </div>

                    <!-- 4. DELIVERY (Submenu: Completed Delivery, Pending Delivery, Cancelled Delivery) -->
                    <div>
                        <button
                            @click="sidebarCollapsed ? go('delivery-completed') : (openMenus.delivery = !openMenus.delivery)"
                            class="w-full flex items-center justify-between px-3.5 py-2 rounded-xl text-xs font-bold text-slate-500 uppercase tracking-wider hover:text-blue-600 cursor-pointer"
                        >
                            <span class="flex items-center gap-2.5">
                                <i class="fa-solid fa-key w-5 text-center shrink-0 text-sm"></i>
                                <span v-if="!sidebarCollapsed">Delivery</span>
                            </span>
                            <i v-if="!sidebarCollapsed" class="fa-solid text-[10px]" :class="openMenus.delivery ? 'fa-chevron-down' : 'fa-chevron-right'"></i>
                        </button>
                        <ul v-if="!sidebarCollapsed && openMenus.delivery" class="mt-1 space-y-1 pl-3">
                            <li>
                                <button
                                    @click="go('delivery-completed')"
                                    :class="[
                                        'w-full flex items-center justify-between px-3 py-2 rounded-xl font-medium text-sm text-slate-700 hover:bg-blue-50 hover:text-blue-600 transition-all cursor-pointer',
                                        section === 'delivery-completed' ? 'admin-nav-active' : '',
                                    ]"
                                >
                                    <span><i class="fa-solid fa-circle-check w-4 mr-2 text-xs"></i>Completed</span>
                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700">{{ data?.approved || 0 }}</span>
                                </button>
                            </li>
                            <li>
                                <button
                                    @click="go('delivery-pending')"
                                    :class="[
                                        'w-full flex items-center justify-between px-3 py-2 rounded-xl font-medium text-sm text-slate-700 hover:bg-blue-50 hover:text-blue-600 transition-all cursor-pointer',
                                        section === 'delivery-pending' ? 'admin-nav-active' : '',
                                    ]"
                                >
                                    <span><i class="fa-solid fa-hourglass-half w-4 mr-2 text-xs"></i>Pending</span>
                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full bg-amber-100 text-amber-700">{{ data?.pending || 0 }}</span>
                                </button>
                            </li>
                            <li>
                                <button
                                    @click="go('delivery-cancelled')"
                                    :class="[
                                        'w-full flex items-center justify-between px-3 py-2 rounded-xl font-medium text-sm text-slate-700 hover:bg-blue-50 hover:text-blue-600 transition-all cursor-pointer',
                                        section === 'delivery-cancelled' ? 'admin-nav-active' : '',
                                    ]"
                                >
                                    <span><i class="fa-solid fa-circle-xmark w-4 mr-2 text-xs"></i>Cancelled</span>
                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full bg-rose-100 text-rose-600">{{ data?.rejected || 0 }}</span>
                                </button>
                            </li>
                        </ul>
                    </div>

                    <!-- 5. CUSTOMERS & GATEWAYS & SETTINGS -->
                    <div>
                        <div v-if="!sidebarCollapsed" class="px-2 mb-1.5 text-[11px] font-bold text-slate-400 uppercase tracking-wider">Store &amp; Payments</div>
                        <ul class="space-y-1">
                            <li>
                                <button
                                    @click="go('customers')"
                                    :class="[
                                        'w-full flex items-center justify-between px-3.5 py-2 rounded-xl font-medium text-sm text-slate-700 hover:bg-blue-50 hover:text-blue-600 transition-all cursor-pointer',
                                        section === 'customers' ? 'admin-nav-active' : '',
                                    ]"
                                >
                                    <span class="flex items-center gap-3">
                                        <i class="fa-solid fa-users w-5 text-center shrink-0"></i>
                                        <span v-if="!sidebarCollapsed">Customers</span>
                                    </span>
                                    <span v-if="!sidebarCollapsed" class="text-[10px] font-bold px-1.5 py-0.5 rounded-full bg-slate-100 text-slate-600">{{ data?.customers?.length || 0 }}</span>
                                </button>
                            </li>
                            <li>
                                <button
                                    @click="go('gateways')"
                                    :class="[
                                        'w-full flex items-center gap-3 px-3.5 py-2 rounded-xl font-medium text-sm text-slate-700 hover:bg-blue-50 hover:text-blue-600 transition-all cursor-pointer',
                                        section === 'gateways' ? 'admin-nav-active' : '',
                                    ]"
                                >
                                    <i class="fa-solid fa-credit-card w-5 text-center shrink-0"></i>
                                    <span v-if="!sidebarCollapsed">Payment Gateways</span>
                                </button>
                            </li>
                            <li>
                                <button
                                    @click="go('settings')"
                                    :class="[
                                        'w-full flex items-center gap-3 px-3.5 py-2 rounded-xl font-medium text-sm text-slate-700 hover:bg-blue-50 hover:text-blue-600 transition-all cursor-pointer',
                                        section === 'settings' ? 'admin-nav-active' : '',
                                    ]"
                                >
                                    <i class="fa-solid fa-sliders w-5 text-center shrink-0"></i>
                                    <span v-if="!sidebarCollapsed">Store Settings</span>
                                </button>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Bottom Live Status Card -->
                <div v-if="!sidebarCollapsed" class="p-4">
                    <div class="relative bg-gradient-to-br from-[#fff8e1] to-[#ffecb3] border border-[#ffe082] rounded-2xl p-4 overflow-hidden shadow-xs">
                        <div class="flex items-center gap-2 text-xs font-bold text-amber-900 mb-1">
                            <span class="relative flex h-2.5 w-2.5 shrink-0">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500 shadow-xs"></span>
                            </span>
                            <span>Store Live &amp; Active</span>
                        </div>
                        <p class="text-xs text-slate-700 leading-relaxed mb-2">
                            {{ settingsForm.site_name }} storefront &amp; digital delivery running smoothly.
                        </p>
                        <RouterLink to="/" target="_blank" class="inline-flex items-center gap-1 text-xs font-bold text-blue-600 hover:underline">
                            <span>Visit Front Page</span>
                            <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                        </RouterLink>
                        <div class="absolute -bottom-6 -right-6 w-16 h-16 bg-[#ffb300] rounded-full opacity-30 pointer-events-none"></div>
                    </div>
                </div>
            </aside>

            <!-- Right Scrollable Content Canvas -->
            <main class="flex-1 min-w-0 overflow-y-auto p-4 sm:p-5 lg:p-6 bg-[#eef2f6]">
                <div v-if="data" class="w-full min-w-0 space-y-6">
                    <!-- Section Header -->
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h1 class="text-xl font-extrabold text-slate-900">{{ sectionTitle }}</h1>
                        <div class="flex gap-2">
                            <button v-if="section === 'products-all'" @click="startCreateProduct" class="bg-gradient-to-r from-blue-600 to-cyan-500 text-white text-xs font-bold px-4 py-2 rounded-xl cursor-pointer">
                                <i class="fa-solid fa-plus mr-1"></i> Create Product
                            </button>
                        </div>
                    </div>

                    <!-- OVERVIEW -->
                    <div v-if="section === 'overview'" class="space-y-6">
                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                            <div @click="go('orders-pending')" class="bg-white rounded-2xl border border-slate-200/70 p-5 shadow-xs flex items-center justify-between cursor-pointer hover:border-blue-500 transition">
                                <div>
                                    <span class="text-xs font-bold text-slate-500 uppercase">Pending Orders</span>
                                    <strong class="block text-3xl font-black text-amber-600 mt-1">{{ data.pending }}</strong>
                                </div>
                                <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 grid place-items-center text-lg"><i class="fa-regular fa-clock"></i></div>
                            </div>
                            <div @click="go('delivery-completed')" class="bg-white rounded-2xl border border-slate-200/70 p-5 shadow-xs flex items-center justify-between cursor-pointer hover:border-blue-500 transition">
                                <div>
                                    <span class="text-xs font-bold text-slate-500 uppercase">Completed Delivery</span>
                                    <strong class="block text-3xl font-black text-emerald-600 mt-1">{{ data.approved }}</strong>
                                </div>
                                <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 grid place-items-center text-lg"><i class="fa-solid fa-circle-check"></i></div>
                            </div>
                            <div @click="go('orders-all')" class="bg-white rounded-2xl border border-slate-200/70 p-5 shadow-xs flex items-center justify-between cursor-pointer hover:border-blue-500 transition">
                                <div>
                                    <span class="text-xs font-bold text-slate-500 uppercase">Total Sales</span>
                                    <strong class="block text-3xl font-black text-blue-600 mt-1">৳{{ data.sales }}</strong>
                                </div>
                                <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 grid place-items-center text-lg"><i class="fa-solid fa-bangladeshi-taka-sign"></i></div>
                            </div>
                            <div @click="go('products-all')" class="bg-white rounded-2xl border border-slate-200/70 p-5 shadow-xs flex items-center justify-between cursor-pointer hover:border-blue-500 transition">
                                <div>
                                    <span class="text-xs font-bold text-slate-500 uppercase">Total Products</span>
                                    <strong class="block text-3xl font-black text-slate-800 mt-1">{{ data.products.length }}</strong>
                                </div>
                                <div class="w-11 h-11 rounded-xl bg-slate-100 text-slate-700 grid place-items-center text-lg"><i class="fa-solid fa-cubes"></i></div>
                            </div>
                        </div>

                        <div class="grid gap-4 md:grid-cols-3">
                            <button @click="startCreateProduct" class="bg-white rounded-2xl border border-slate-200/70 p-5 text-left hover:border-blue-600 transition shadow-xs cursor-pointer">
                                <h3 class="font-extrabold text-slate-900 mb-1"><i class="fa-solid fa-circle-plus text-blue-600 mr-2"></i>Create Product &amp; Access</h3>
                                <p class="text-xs text-slate-500">Add a tool with image, price &amp; default Email/Password/File access.</p>
                            </button>
                            <button @click="go('orders-pending')" class="bg-white rounded-2xl border border-slate-200/70 p-5 text-left hover:border-blue-600 transition shadow-xs cursor-pointer">
                                <h3 class="font-extrabold text-slate-900 mb-1"><i class="fa-solid fa-key text-blue-600 mr-2"></i>Deliver Pending Orders</h3>
                                <p class="text-xs text-slate-500">Approve payments and send credentials or files to buyers.</p>
                            </button>
                            <button @click="go('gateways')" class="bg-white rounded-2xl border border-slate-200/70 p-5 text-left hover:border-blue-600 transition shadow-xs cursor-pointer">
                                <h3 class="font-extrabold text-slate-900 mb-1"><i class="fa-solid fa-credit-card text-blue-600 mr-2"></i>Payment Gateways</h3>
                                <p class="text-xs text-slate-500">Manage bKash, Nagad, Rocket, Upay numbers &amp; instructions.</p>
                            </button>
                        </div>
                    </div>

                    <!-- ALL PRODUCTS TABLE -->
                    <div v-if="section === 'products-all'" class="bg-white rounded-2xl border border-slate-200/70 shadow-xs overflow-hidden">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-500 uppercase">
                                    <tr>
                                        <th class="px-4 py-3">Product</th>
                                        <th class="px-4 py-3">Category</th>
                                        <th class="px-4 py-3">Price</th>
                                        <th class="px-4 py-3">Default Access</th>
                                        <th class="px-4 py-3">Status</th>
                                        <th class="px-4 py-3 text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="p in filteredProducts" :key="p.id" class="hover:bg-slate-50/70">
                                        <td class="px-4 py-3 flex items-center gap-3 min-w-56">
                                            <div class="w-11 h-11 shrink-0"><ProductThumb :product="p" compact /></div>
                                            <div class="min-w-0">
                                                <strong class="block text-slate-900 truncate max-w-56">{{ p.name }}</strong>
                                                <span class="text-[11px] text-slate-400">{{ p.days }} Days <span v-if="p.badge">• {{ p.badge }}</span></span>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 text-xs text-slate-600">{{ p.category || '-' }}</td>
                                        <td class="px-4 py-3 font-bold text-orange-600">
                                            ৳{{ p.price }}
                                            <span v-if="p.old_price" class="text-xs text-slate-400 line-through font-normal ml-1">৳{{ p.old_price }}</span>
                                        </td>
                                        <td class="px-4 py-3 text-xs">
                                            <span v-if="p.default_access_email || p.default_access_file_name || p.default_access_note" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-semibold">
                                                <i class="fa-solid fa-key text-[10px]"></i> Configured
                                            </span>
                                            <span v-else class="text-slate-400">Manual</span>
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="text-[11px] font-bold px-2 py-0.5 rounded-full" :class="p.active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500'">
                                                {{ p.active ? 'Active' : 'Hidden' }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                            <button @click="editProduct(p)" class="text-xs font-bold px-3 py-1.5 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white cursor-pointer transition">Edit</button>
                                            <button @click="removeProduct(p)" class="text-xs font-bold px-3 py-1.5 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-600 hover:text-white cursor-pointer transition">Delete</button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- CREATE / EDIT PRODUCT (WordPress / WooCommerce 2-Column Layout) -->
                    <form v-if="section === 'products-create'" @submit.prevent="saveProduct" class="grid gap-5 lg:grid-cols-12 items-start">
                        <!-- Left Main Editor Column (8 cols) -->
                        <div class="lg:col-span-8 space-y-5">
                            <!-- 1. Product Name & Permalink -->
                            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-4 space-y-2">
                                <input
                                    v-model="draft.name"
                                    required
                                    placeholder="Product name (e.g. Adobe Creative Cloud Subscription)"
                                    class="w-full text-lg font-bold text-slate-900 placeholder:text-slate-400 border border-slate-300 rounded-xl px-4 py-3 outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/15"
                                />
                                <p class="text-xs text-slate-500 px-1">
                                    <span class="font-semibold">Permalink:</span>
                                    <span class="text-blue-600 underline ml-1">/product/{{ draft.id || productSlug }}</span>
                                </p>
                            </div>

                            <!-- 2. Product Description Editor Box -->
                            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                                <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                                    <span class="text-xs font-extrabold text-slate-700 uppercase tracking-wider">Product description</span>
                                    <div class="flex items-center gap-1.5 text-[11px] font-bold">
                                        <span class="px-2 py-0.5 rounded bg-white border border-slate-200 text-slate-700">Visual</span>
                                        <span class="px-2 py-0.5 rounded text-slate-400">Text</span>
                                    </div>
                                </div>
                                <div class="px-4 py-2 border-b border-slate-100 flex flex-wrap items-center gap-3 text-slate-500 text-xs bg-white">
                                    <span class="font-serif font-bold">B</span>
                                    <span class="italic font-serif">I</span>
                                    <i class="fa-solid fa-list-ul"></i>
                                    <i class="fa-solid fa-list-ol"></i>
                                    <i class="fa-solid fa-quote-left"></i>
                                    <i class="fa-solid fa-link"></i>
                                </div>
                                <textarea
                                    v-model="draft.description"
                                    rows="6"
                                    placeholder="Write detailed product description, features, and instructions..."
                                    class="w-full p-4 text-sm text-slate-700 outline-none resize-y"
                                ></textarea>
                                <div class="px-4 py-2 bg-slate-50 border-t border-slate-200 flex items-center justify-between text-[11px] text-slate-500">
                                    <span>Word count: <strong>{{ descriptionWordCount }}</strong></span>
                                    <span>Digital Tool Description</span>
                                </div>
                            </div>

                            <!-- 3. Product Data Metabox (WooCommerce Style Vertical Tabs) -->
                            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                                <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                                    <span class="text-xs font-extrabold text-slate-700 uppercase tracking-wider">Product data — Digital Tool</span>
                                    <span class="text-[11px] font-bold text-blue-600 bg-blue-50 px-2 py-0.5 rounded-full">Virtual &amp; Downloadable</span>
                                </div>
                                <div class="grid md:grid-cols-12 min-h-64">
                                    <!-- Vertical Tabs -->
                                    <div class="md:col-span-4 bg-slate-50/70 border-b md:border-b-0 md:border-r border-slate-200 divide-y divide-slate-100 text-xs font-bold">
                                        <button
                                            type="button"
                                            @click="productDataTab = 'general'"
                                            class="w-full text-left px-4 py-3 flex items-center gap-2.5 cursor-pointer transition"
                                            :class="productDataTab === 'general' ? 'bg-white text-blue-600 border-l-4 border-blue-600' : 'text-slate-600 hover:bg-slate-100'"
                                        >
                                            <i class="fa-solid fa-sliders w-4"></i> General &amp; Pricing
                                        </button>
                                        <button
                                            type="button"
                                            @click="productDataTab = 'access'"
                                            class="w-full text-left px-4 py-3 flex items-center gap-2.5 cursor-pointer transition"
                                            :class="productDataTab === 'access' ? 'bg-white text-blue-600 border-l-4 border-blue-600' : 'text-slate-600 hover:bg-slate-100'"
                                        >
                                            <i class="fa-solid fa-key w-4"></i> Tool Access (Delivery)
                                        </button>
                                        <button
                                            type="button"
                                            @click="productDataTab = 'display'"
                                            class="w-full text-left px-4 py-3 flex items-center gap-2.5 cursor-pointer transition"
                                            :class="productDataTab === 'display' ? 'bg-white text-blue-600 border-l-4 border-blue-600' : 'text-slate-600 hover:bg-slate-100'"
                                        >
                                            <i class="fa-solid fa-tags w-4"></i> Badges &amp; Visibility
                                        </button>
                                    </div>

                                    <!-- Tab Content -->
                                    <div class="md:col-span-8 p-5 space-y-4">
                                        <div v-if="productDataTab === 'general'" class="space-y-4">
                                            <div class="grid gap-4 sm:grid-cols-2">
                                                <div>
                                                    <label class="block text-xs font-bold text-slate-600 mb-1">Sale Price (৳) *</label>
                                                    <input v-model="draft.price" type="number" required placeholder="150" class="w-full border border-slate-300 rounded-xl p-2.5 text-sm outline-none focus:border-blue-600" />
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-bold text-slate-600 mb-1">Regular / Old Price (৳)</label>
                                                    <input v-model="draft.old_price" type="number" placeholder="350" class="w-full border border-slate-300 rounded-xl p-2.5 text-sm outline-none focus:border-blue-600" />
                                                </div>
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-slate-600 mb-1">Subscription Validity (Days) *</label>
                                                <input v-model="draft.days" type="number" required placeholder="30" class="w-full max-w-48 border border-slate-300 rounded-xl p-2.5 text-sm outline-none focus:border-blue-600" />
                                            </div>
                                        </div>

                                        <div v-else-if="productDataTab === 'access'" class="space-y-3.5">
                                            <p class="text-[11px] text-slate-500 bg-blue-50 border border-blue-100 rounded-lg p-2.5">
                                                Pre-configure credentials or a file here. They auto-fill when approving orders for this product.
                                            </p>
                                            <div class="grid gap-3 sm:grid-cols-2">
                                                <div>
                                                    <label class="block text-xs font-bold text-slate-600 mb-1">Access Email / Username</label>
                                                    <input v-model="draft.default_access_email" placeholder="account@tool.com" class="w-full border border-slate-300 rounded-xl p-2 text-sm outline-none focus:border-blue-600" />
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-bold text-slate-600 mb-1">Access Password</label>
                                                    <input v-model="draft.default_access_password" placeholder="ToolPassword123" class="w-full border border-slate-300 rounded-xl p-2 text-sm outline-none focus:border-blue-600" />
                                                </div>
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-slate-600 mb-1">Downloadable File (Optional, max 20MB)</label>
                                                <input type="file" @change="onProductAccessFileChange" class="w-full border border-slate-300 rounded-xl p-2 text-xs bg-slate-50" />
                                                <p v-if="draft.default_access_file_name" class="text-xs text-emerald-700 mt-1">Current: {{ draft.default_access_file_name }}</p>
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-slate-600 mb-1">License Key / Invite Link / Note</label>
                                                <textarea v-model="draft.default_access_note" rows="2" placeholder="Invite link or setup instructions..." class="w-full border border-slate-300 rounded-xl p-2 text-sm outline-none focus:border-blue-600"></textarea>
                                            </div>
                                        </div>

                                        <div v-else class="space-y-4">
                                            <div>
                                                <label class="block text-xs font-bold text-slate-600 mb-1">Promo Badge</label>
                                                <input v-model="draft.badge" placeholder="Hot Sale / Mega Offer / 25% Discount" class="w-full border border-slate-300 rounded-xl p-2.5 text-sm outline-none focus:border-blue-600" />
                                            </div>
                                            <div class="space-y-2.5 text-xs font-bold text-slate-700 pt-1">
                                                <label class="flex items-center gap-2 cursor-pointer"><input v-model="draft.is_flash_deal" type="checkbox" /> Show in Flash Deal Section</label>
                                                <label class="flex items-center gap-2 cursor-pointer"><input v-model="draft.is_featured" type="checkbox" /> Show in Feature Products</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Right Sidebar Metaboxes (4 cols) -->
                        <div class="lg:col-span-4 space-y-5">
                            <!-- 1. Publish Metabox -->
                            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                                <div class="px-4 py-3 bg-slate-50 border-b border-slate-200">
                                    <span class="text-xs font-extrabold text-slate-700 uppercase tracking-wider">Publish</span>
                                </div>
                                <div class="p-4 space-y-3 text-xs text-slate-600">
                                    <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-100">
                                        <button type="button" @click="draft.active = false; saveProduct()" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-slate-50 hover:bg-slate-100 font-bold text-slate-700 cursor-pointer">
                                            Save Draft
                                        </button>
                                        <RouterLink v-if="draft.id" :to="`/product/${draft.id}`" target="_blank" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-slate-50 hover:bg-slate-100 font-bold text-slate-700">
                                            Preview
                                        </RouterLink>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <span><i class="fa-solid fa-thumbtack text-slate-400 mr-1.5"></i> Status:</span>
                                        <label class="font-bold text-slate-800 flex items-center gap-1.5 cursor-pointer">
                                            <input v-model="draft.active" type="checkbox" />
                                            <span>{{ draft.active ? 'Published' : 'Draft (Hidden)' }}</span>
                                        </label>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <span><i class="fa-regular fa-eye text-slate-400 mr-1.5"></i> Visibility:</span>
                                        <strong class="text-slate-800">{{ draft.active ? 'Public' : 'Private' }}</strong>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <span><i class="fa-solid fa-bolt text-slate-400 mr-1.5"></i> Delivery:</span>
                                        <strong class="text-emerald-600">Digital Access</strong>
                                    </div>
                                </div>
                                <div class="px-4 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-between gap-2">
                                    <button v-if="draft.id" type="button" @click="removeProduct(draft).then(() => go('products-all'))" class="text-xs font-bold text-rose-600 hover:underline cursor-pointer">
                                        Move to Trash
                                    </button>
                                    <button v-else type="button" @click="go('products-all')" class="text-xs font-bold text-rose-600 hover:underline cursor-pointer">
                                        Cancel
                                    </button>
                                    <button @click="draft.active = true" class="bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-blue-700 hover:to-cyan-600 text-white text-xs font-bold rounded-xl px-5 py-2.5 cursor-pointer shadow-xs">
                                        {{ draft.id ? 'Update' : 'Publish' }}
                                    </button>
                                </div>
                            </div>

                            <!-- 2. Product Image Metabox (with Live Preview) -->
                            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                                <div class="px-4 py-3 bg-slate-50 border-b border-slate-200">
                                    <span class="text-xs font-extrabold text-slate-700 uppercase tracking-wider">Product image</span>
                                </div>
                                <div class="p-4 space-y-3">
                                    <div v-if="productImagePreview || draft.image" class="space-y-2">
                                        <label class="block aspect-square w-full max-w-52 mx-auto rounded-xl overflow-hidden border border-slate-200 bg-slate-50 cursor-pointer">
                                            <img :src="productImagePreview || draft.image" alt="Product Preview" class="w-full h-full object-cover" />
                                            <input type="file" accept="image/*" @change="onProductImageChange" class="hidden" />
                                        </label>
                                        <p class="text-[11px] text-center italic text-slate-400">Click the image to edit or update</p>
                                        <div class="text-center">
                                            <button type="button" @click="clearProductImage" class="text-xs font-bold text-rose-600 hover:underline cursor-pointer">
                                                Remove product image
                                            </button>
                                        </div>
                                    </div>

                                    <label v-else class="block border-2 border-dashed border-slate-300 hover:border-blue-500 rounded-xl p-4 text-center cursor-pointer transition bg-slate-50/50">
                                        <i class="fa-regular fa-image text-2xl text-blue-600 mb-1 block"></i>
                                        <span class="text-xs font-bold text-blue-600 hover:underline">Set product image</span>
                                        <span class="block text-[11px] text-slate-400 mt-0.5">PNG, JPG up to 5MB</span>
                                        <input type="file" accept="image/*" @change="onProductImageChange" class="hidden" />
                                    </label>

                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-500 mb-1">Or paste Image URL</label>
                                        <input v-model="draft.image" @input="productImagePreview = draft.image" placeholder="https://..." class="w-full border border-slate-300 rounded-xl p-2 text-xs outline-none focus:border-blue-600" />
                                    </div>
                                </div>
                            </div>

                            <!-- 3. Product Categories Metabox -->
                            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                                <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                                    <span class="text-xs font-extrabold text-slate-700 uppercase tracking-wider">Product categories</span>
                                    <button type="button" @click="go('categories')" class="text-[11px] font-bold text-blue-600 hover:underline cursor-pointer">+ Add new</button>
                                </div>
                                <div class="p-4 space-y-3">
                                    <select v-model="draft.category" class="w-full border border-slate-300 rounded-xl p-2.5 text-sm outline-none focus:border-blue-600 bg-white">
                                        <option value="">Select Category</option>
                                        <template v-for="cat in (data?.categories || [])" :key="cat.id">
                                            <option :value="cat.name">{{ cat.name }}</option>
                                            <option v-for="sub in (cat.children || [])" :key="sub.id" :value="sub.name">
                                                &nbsp;&nbsp;↳ {{ sub.name }}
                                            </option>
                                        </template>
                                    </select>
                                    <div class="max-h-40 overflow-y-auto border border-slate-100 rounded-xl p-2.5 space-y-1.5 text-xs bg-slate-50/50">
                                        <template v-for="cat in (data?.categories || [])" :key="'chk-' + cat.id">
                                            <label class="flex items-center gap-2 font-semibold text-slate-700 cursor-pointer">
                                                <input type="radio" :value="cat.name" v-model="draft.category" />
                                                <span>{{ cat.name }}</span>
                                            </label>
                                            <label v-for="sub in (cat.children || [])" :key="'chk-' + sub.id" class="flex items-center gap-2 pl-5 text-slate-600 cursor-pointer">
                                                <input type="radio" :value="sub.name" v-model="draft.category" />
                                                <span>{{ sub.name }}</span>
                                            </label>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>

                    <!-- CATEGORIES & SUBCATEGORIES -->
                    <div v-if="section === 'categories'" class="grid gap-6 lg:grid-cols-12">
                        <form @submit.prevent="saveCategory" class="lg:col-span-4 bg-white rounded-2xl border border-slate-200/70 p-5 shadow-xs space-y-4 self-start">
                            <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">
                                {{ catForm.id ? `Edit Category #${catForm.id}` : '+ Add Category / Subcategory' }}
                            </h2>
                            <div>
                                <label class="block text-xs font-bold text-slate-600 mb-1">Category Name *</label>
                                <input v-model="catForm.name" required placeholder="e.g. AI Tools" class="w-full border border-slate-300 rounded-xl p-2.5 text-sm outline-none focus:border-blue-600" />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-600 mb-1">Parent Category (for Subcategory)</label>
                                <select v-model="catForm.parent_id" class="w-full border border-slate-300 rounded-xl p-2.5 text-sm outline-none focus:border-blue-600 bg-white">
                                    <option value="">None (Main Category)</option>
                                    <option v-for="c in (data?.categories || [])" :key="c.id" :value="c.id">{{ c.name }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-600 mb-1">FontAwesome Icon Class</label>
                                <div class="flex items-center gap-2">
                                    <span class="w-9 h-9 rounded-lg bg-blue-50 text-blue-600 grid place-items-center shrink-0"><i :class="catForm.icon || 'fa-solid fa-tag'"></i></span>
                                    <input v-model="catForm.icon" placeholder="fa-solid fa-tag" class="w-full border border-slate-300 rounded-xl p-2.5 text-sm outline-none focus:border-blue-600" />
                                </div>
                            </div>
                            <label class="flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                                <input v-model="catForm.active" type="checkbox" /> Active
                            </label>
                            <div class="flex gap-2">
                                <button class="flex-1 bg-gradient-to-r from-blue-600 to-cyan-500 text-white text-xs font-bold rounded-xl py-2.5 cursor-pointer">
                                    {{ catForm.id ? 'Update' : 'Save Category' }}
                                </button>
                                <button v-if="catForm.id" type="button" @click="Object.assign(catForm, { id: null, name: '', parent_id: '', icon: 'fa-solid fa-tag', active: true })" class="px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-600 cursor-pointer">
                                    Cancel
                                </button>
                            </div>
                        </form>

                        <div class="lg:col-span-8 space-y-3">
                            <div v-for="cat in (data?.categories || [])" :key="cat.id" class="bg-white rounded-2xl border border-slate-200/70 p-4 shadow-xs">
                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        <span class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 grid place-items-center"><i :class="cat.icon || 'fa-solid fa-folder'"></i></span>
                                        <div>
                                            <strong class="text-slate-900">{{ cat.name }}</strong>
                                            <span class="block text-[11px] text-slate-400">{{ (cat.children || []).length }} subcategories</span>
                                        </div>
                                    </div>
                                    <div class="flex gap-2">
                                        <button @click="editCategory(cat)" class="text-xs font-bold px-3 py-1 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white cursor-pointer">Edit</button>
                                        <button @click="removeCategory(cat)" class="text-xs font-bold px-3 py-1 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-600 hover:text-white cursor-pointer">Delete</button>
                                    </div>
                                </div>

                                <div v-if="cat.children?.length" class="mt-3 pl-10 space-y-2 border-t border-slate-100 pt-3">
                                    <div v-for="sub in cat.children" :key="sub.id" class="flex items-center justify-between text-xs bg-slate-50 rounded-xl px-3 py-2">
                                        <span class="font-semibold text-slate-700"><i class="fa-solid fa-turn-up rotate-90 text-slate-400 mr-2"></i>{{ sub.name }}</span>
                                        <div class="flex gap-2">
                                            <button @click="editCategory(sub)" class="font-bold text-blue-600 hover:underline cursor-pointer">Edit</button>
                                            <button @click="removeCategory(sub)" class="font-bold text-rose-600 hover:underline cursor-pointer">Delete</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ORDERS & DELIVERY VIEWS -->
                    <div v-if="isOrderSection || section === 'overview'" class="space-y-4">
                        <h2 v-if="section === 'overview'" class="text-lg font-extrabold text-slate-900">Recent Orders ({{ orderList.length }})</h2>

                        <div v-if="!orderList.length" class="bg-white rounded-2xl border border-slate-200/70 p-8 text-center text-sm text-slate-500">
                            No orders in this category.
                        </div>

                        <div v-for="o in (section === 'overview' ? orderList.slice(0, 5) : orderList)" :key="o.id" class="bg-white rounded-2xl border border-slate-200/70 p-5 shadow-xs space-y-3">
                            <div class="flex flex-wrap justify-between items-start gap-2">
                                <div>
                                    <strong class="text-slate-900">#{{ o.id }} — {{ o.product?.name }}</strong>
                                    <p class="text-xs text-slate-500">
                                        Customer: {{ o.user?.name }} ({{ o.user?.email }}) • ৳{{ o.amount }} • {{ o.method }} <span class="font-mono font-bold">{{ o.trx_id }}</span>
                                    </p>
                                </div>
                                <span class="text-xs font-bold px-2.5 py-1 rounded-full uppercase" :class="o.status === 'approved' ? 'bg-emerald-100 text-emerald-800' : o.status === 'rejected' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800'">
                                    {{ o.status === 'approved' ? 'Completed' : o.status === 'rejected' ? 'Cancelled' : 'Pending' }}
                                </span>
                            </div>

                            <div class="grid gap-3 md:grid-cols-2">
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Access Email / Username</label>
                                    <input v-model="o.access_email" placeholder="tool-account@example.com" class="w-full border border-slate-300 rounded-xl p-2 text-sm outline-none focus:border-blue-600" />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Access Password</label>
                                    <input v-model="o.access_password" placeholder="Password" class="w-full border border-slate-300 rounded-xl p-2 text-sm outline-none focus:border-blue-600" />
                                </div>
                            </div>

                            <div class="grid gap-3 md:grid-cols-2 items-start">
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Upload Tool / License File (Optional, max 20MB)</label>
                                    <input type="file" @change="onOrderFileChange(o.id, $event)" class="w-full border border-slate-300 rounded-xl p-1.5 text-xs bg-slate-50" />
                                    <p v-if="o.access_file_name" class="text-xs text-emerald-700 mt-1">
                                        Attached:
                                        <button type="button" @click="downloadOrderFile(o.id, o.access_file_name)" class="underline font-semibold cursor-pointer">
                                            {{ o.access_file_name }}
                                        </button>
                                    </p>
                                    <p v-else-if="o.product?.default_access_file_name" class="text-xs text-blue-600 mt-1">
                                        Will use product default file: {{ o.product.default_access_file_name }}
                                    </p>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Access Note / License Key / Invite Link</label>
                                    <textarea v-model="o.access_note" rows="2" placeholder="Invite link, license key, or setup instructions..." class="w-full border border-slate-300 rounded-xl p-2 text-sm outline-none focus:border-blue-600"></textarea>
                                </div>
                            </div>

                            <div class="flex gap-2 pt-1">
                                <button @click="decide(o, 'approved')" class="bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-blue-700 hover:to-cyan-600 text-white text-xs font-bold rounded-xl px-4 py-2 cursor-pointer">
                                    <i class="fa-solid fa-check mr-1"></i> Approve &amp; Complete Delivery
                                </button>
                                <button @click="decide(o, 'rejected')" class="bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl px-4 py-2 cursor-pointer">
                                    <i class="fa-solid fa-xmark mr-1"></i> Cancel Order
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- CUSTOMERS -->
                    <div v-if="section === 'customers'" class="bg-white rounded-2xl border border-slate-200/70 shadow-xs overflow-hidden">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-500 uppercase">
                                    <tr>
                                        <th class="px-4 py-3">Customer</th>
                                        <th class="px-4 py-3">Email</th>
                                        <th class="px-4 py-3">Orders</th>
                                        <th class="px-4 py-3">Total Spent</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="c in data.customers" :key="c.id">
                                        <td class="px-4 py-3 font-bold text-slate-800">{{ c.name }}</td>
                                        <td class="px-4 py-3 text-xs text-slate-600">{{ c.email }}</td>
                                        <td class="px-4 py-3 text-xs font-bold">{{ c.orders_count }}</td>
                                        <td class="px-4 py-3 font-bold text-blue-600">৳{{ c.total_spent || 0 }}</td>
                                    </tr>
                                    <tr v-if="!data.customers?.length">
                                        <td colspan="4" class="px-4 py-8 text-center text-slate-500 text-xs">No registered customers yet.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- PAYMENT GATEWAYS -->
                    <form v-if="section === 'gateways'" @submit.prevent="saveSettings" class="space-y-4">
                        <div class="grid gap-4 md:grid-cols-2">
                            <div v-for="gw in settingsForm.payment_gateways" :key="gw.name" class="bg-white rounded-2xl border border-slate-200/70 p-5 shadow-xs space-y-3">
                                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                                    <strong class="text-base font-extrabold text-slate-900">{{ gw.name }}</strong>
                                    <label class="flex items-center gap-2 text-xs font-bold cursor-pointer">
                                        <input v-model="gw.enabled" type="checkbox" />
                                        <span :class="gw.enabled ? 'text-emerald-600' : 'text-slate-400'">{{ gw.enabled ? 'Enabled' : 'Disabled' }}</span>
                                    </label>
                                </div>
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-500 mb-1">Account Number</label>
                                        <input v-model="gw.number" placeholder="01790647979" class="w-full border border-slate-300 rounded-xl p-2 text-sm outline-none focus:border-blue-600" />
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-500 mb-1">Account Type</label>
                                        <select v-model="gw.type" class="w-full border border-slate-300 rounded-xl p-2 text-sm outline-none focus:border-blue-600">
                                            <option>Personal</option>
                                            <option>Merchant</option>
                                            <option>Agent</option>
                                        </select>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Payment Instructions</label>
                                    <input v-model="gw.note" placeholder="Send Money to this number..." class="w-full border border-slate-300 rounded-xl p-2 text-sm outline-none focus:border-blue-600" />
                                </div>
                            </div>
                        </div>
                        <button class="bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-blue-700 hover:to-cyan-600 text-white text-xs font-bold rounded-xl px-6 py-2.5 cursor-pointer shadow-xs">
                            Save Payment Gateways
                        </button>
                    </form>

                    <!-- STORE SETTINGS -->
                    <form v-if="section === 'settings'" @submit.prevent="saveSettings" class="bg-white rounded-2xl border border-slate-200/70 p-6 shadow-xs space-y-4 max-w-2xl">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="block text-xs font-bold text-slate-600 mb-1">Store Name</label>
                                <input v-model="settingsForm.site_name" required class="w-full border border-slate-300 rounded-xl p-2.5 text-sm outline-none focus:border-blue-600" />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-600 mb-1">Support Phone</label>
                                <input v-model="settingsForm.support_phone" required class="w-full border border-slate-300 rounded-xl p-2.5 text-sm outline-none focus:border-blue-600" />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-600 mb-1">Support Email</label>
                                <input v-model="settingsForm.support_email" type="email" required class="w-full border border-slate-300 rounded-xl p-2.5 text-sm outline-none focus:border-blue-600" />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-600 mb-1">Store Address</label>
                                <input v-model="settingsForm.address" required class="w-full border border-slate-300 rounded-xl p-2.5 text-sm outline-none focus:border-blue-600" />
                            </div>
                        </div>
                        <button class="bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-blue-700 hover:to-cyan-600 text-white text-xs font-bold rounded-xl px-6 py-2.5 cursor-pointer shadow-xs">
                            Save Store Settings
                        </button>
                    </form>
                </div>
            </main>
        </div>
    </div>
</template>
