<script setup>
import { ref } from 'vue';
import { api, downloadOrderFile } from './api';
import ProductThumb from './components/ProductThumb.vue';

const orders = ref([]);
const revealed = ref({});
const copied = ref('');

const statusMeta = {
    pending: { label: 'Pending Verification', cls: 'bg-amber-100 text-amber-800 border-amber-200' },
    approved: { label: 'Approved • Access Ready', cls: 'bg-emerald-100 text-emerald-800 border-emerald-200' },
    rejected: { label: 'Rejected', cls: 'bg-rose-100 text-rose-800 border-rose-200' },
};

api('/orders').then((d) => (orders.value = d));

async function copyText(text, key) {
    if (!text) return;
    await navigator.clipboard.writeText(text);
    copied.value = key;
    setTimeout(() => {
        if (copied.value === key) copied.value = '';
    }, 1500);
}
</script>

<template>
    <div class="max-w-4xl mx-auto">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-800">My Orders & Tool Access</h1>
                <p class="text-xs text-slate-500">Once your payment is approved, your Email, Password, License Key, or File appears here.</p>
            </div>
            <RouterLink to="/" class="text-xs font-bold text-blue-600 hover:underline">
                <i class="fa-solid fa-arrow-left mr-1"></i> Continue Shopping
            </RouterLink>
        </div>

        <div v-if="!orders.length" class="bg-white rounded-xl border border-slate-100 p-10 text-center">
            <i class="fa-solid fa-box-open text-4xl text-slate-300 mb-3"></i>
            <p class="text-slate-600 mb-4">You haven't placed any orders yet.</p>
            <RouterLink to="/" class="inline-block bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold px-5 py-2.5 rounded-lg">
                Browse Digital Tools
            </RouterLink>
        </div>

        <div v-for="o in orders" :key="o.id" class="bg-white rounded-xl border border-slate-100 shadow-xs p-5 mb-4">
            <div class="flex flex-wrap items-center gap-4 pb-4 border-b border-slate-100">
                <div class="w-16 h-16 shrink-0">
                    <ProductThumb v-if="o.product" :product="o.product" compact />
                </div>
                <div class="flex-1 min-w-0">
                    <h2 class="font-bold text-slate-800 truncate">{{ o.product?.name || 'Tool' }}</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Order #{{ o.id }} • ৳{{ o.amount }} • {{ o.method }} (TrxID: <span class="font-mono font-semibold">{{ o.trx_id }}</span>)
                    </p>
                </div>
                <span class="text-xs font-bold px-3 py-1 rounded-full border" :class="statusMeta[o.status]?.cls || 'bg-slate-100'">
                    {{ statusMeta[o.status]?.label || o.status }}
                </span>
            </div>

            <!-- Approved Tool Access Box -->
            <div v-if="o.status === 'approved'" class="mt-4 bg-emerald-50/70 border border-emerald-200 rounded-xl p-4 space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-extrabold text-emerald-900">
                        <i class="fa-solid fa-unlock-keyhole mr-1.5 text-[#3da755]"></i> Tool Access Credentials & Files
                    </h3>
                    <span class="text-[11px] font-semibold text-emerald-700">{{ o.product?.days || 30 }} Days Validity</span>
                </div>

                <div class="grid gap-3 sm:grid-cols-2" v-if="o.access_email || o.access_password">
                    <div v-if="o.access_email" class="bg-white rounded-lg border border-emerald-200 p-3 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <span class="block text-[10px] uppercase font-bold text-slate-400">Access Email / Username</span>
                            <span class="text-sm font-mono font-semibold text-slate-800 break-all">{{ o.access_email }}</span>
                        </div>
                        <button @click="copyText(o.access_email, `email-${o.id}`)" class="shrink-0 text-xs font-bold px-2.5 py-1.5 rounded bg-emerald-100 text-emerald-800 hover:bg-emerald-200 cursor-pointer">
                            {{ copied === `email-${o.id}` ? 'Copied!' : 'Copy' }}
                        </button>
                    </div>

                    <div v-if="o.access_password" class="bg-white rounded-lg border border-emerald-200 p-3 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <span class="block text-[10px] uppercase font-bold text-slate-400">Access Password</span>
                            <span class="text-sm font-mono font-semibold text-slate-800 break-all">
                                {{ revealed[o.id] ? o.access_password : '••••••••••••' }}
                            </span>
                        </div>
                        <div class="flex gap-1.5 shrink-0">
                            <button @click="revealed[o.id] = !revealed[o.id]" class="text-xs px-2 py-1.5 rounded bg-slate-100 text-slate-700 hover:bg-slate-200 cursor-pointer" title="Toggle Password">
                                <i :class="revealed[o.id] ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye'"></i>
                            </button>
                            <button @click="copyText(o.access_password, `pass-${o.id}`)" class="text-xs font-bold px-2.5 py-1.5 rounded bg-emerald-100 text-emerald-800 hover:bg-emerald-200 cursor-pointer">
                                {{ copied === `pass-${o.id}` ? 'Copied!' : 'Copy' }}
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Downloadable File -->
                <div v-if="o.access_file_name" class="bg-white rounded-lg border border-emerald-200 p-3 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-9 h-9 rounded-lg bg-emerald-100 text-[#3da755] grid place-items-center shrink-0">
                            <i class="fa-solid fa-file-arrow-down"></i>
                        </div>
                        <div class="min-w-0">
                            <span class="block text-[10px] uppercase font-bold text-slate-400">Attached File</span>
                            <span class="text-sm font-semibold text-slate-800 truncate block">{{ o.access_file_name }}</span>
                        </div>
                    </div>
                    <button @click="downloadOrderFile(o.id, o.access_file_name)" class="bg-[#3da755] hover:bg-[#348f49] text-white text-xs font-bold px-4 py-2 rounded-lg cursor-pointer transition">
                        <i class="fa-solid fa-download mr-1.5"></i> Download File
                    </button>
                </div>

                <!-- Access Note / Invite Link / License Key -->
                <div v-if="o.access_note" class="bg-white rounded-lg border border-emerald-200 p-3 flex items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <span class="block text-[10px] uppercase font-bold text-slate-400 mb-1">Instructions / License Key / Invite Link</span>
                        <p class="text-sm text-slate-700 whitespace-pre-line break-words">{{ o.access_note }}</p>
                    </div>
                    <button @click="copyText(o.access_note, `note-${o.id}`)" class="shrink-0 text-xs font-bold px-2.5 py-1.5 rounded bg-emerald-100 text-emerald-800 hover:bg-emerald-200 cursor-pointer">
                        {{ copied === `note-${o.id}` ? 'Copied!' : 'Copy' }}
                    </button>
                </div>
            </div>

            <div v-else-if="o.status === 'pending'" class="mt-3 text-xs text-amber-700 bg-amber-50 rounded-lg px-3 py-2">
                <i class="fa-regular fa-clock mr-1"></i> Your payment is being verified. Credentials or files will appear here once approved.
            </div>
        </div>
    </div>
</template>
