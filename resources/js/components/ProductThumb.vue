<script setup>
import { computed } from 'vue';

const props = defineProps({
    product: { type: Object, required: true },
    compact: { type: Boolean, default: false },
});

const theme = computed(() => {
    const n = (props.product.name || '').toLowerCase();
    if (n.includes('bundle')) return { bg: 'bg-gradient-to-br from-blue-100/80 via-slate-50 to-emerald-100/80', type: 'bundle' };
    if (n.includes('canva') && n.includes('admin')) return { bg: 'bg-gradient-to-br from-indigo-600 via-purple-600 to-cyan-500', text: 'Canva PRO', sub: 'ADMIN', color: 'text-white' };
    if (n.includes('canva')) return { bg: 'bg-gradient-to-br from-cyan-400 to-indigo-600', text: 'Canva', color: 'text-white' };
    if (n.includes('adobe')) return { bg: 'bg-gradient-to-br from-rose-100/70 via-white to-amber-100/70', type: 'adobe' };
    if (n.includes('storyblocks')) return { bg: 'bg-gradient-to-br from-amber-300 to-amber-500', text: 'S', sub: 'Storyblocks', color: 'text-slate-900' };
    if (n.includes('envato')) return { bg: 'bg-gradient-to-br from-lime-100 via-emerald-50 to-teal-100', type: 'envato' };
    if (n.includes('freepik') || n.includes('magnific')) return { bg: 'bg-gradient-to-br from-blue-600 to-indigo-700', type: 'freepik' };
    if (n.includes('grammarly')) return { bg: 'bg-gradient-to-br from-emerald-400 to-teal-600', text: 'G', sub: 'Grammarly', color: 'text-white' };
    if (n.includes('chatgpt')) return { bg: 'bg-gradient-to-br from-emerald-100 via-teal-50 to-cyan-100', type: 'chatgpt' };
    if (n.includes('windows 11')) return { bg: 'bg-gradient-to-br from-blue-900 via-blue-600 to-sky-400', text: 'Windows 11', type: 'windows', color: 'text-white' };
    if (n.includes('windows')) return { bg: 'bg-gradient-to-br from-sky-100 via-blue-50 to-indigo-100', type: 'windows-light' };
    if (n.includes('nordvpn') || n.includes('vpn')) return { bg: 'bg-gradient-to-br from-slate-100 via-blue-50 to-indigo-100', type: 'vpn' };
    if (n.includes('scribd')) return { bg: 'bg-gradient-to-br from-teal-800 to-slate-900', text: 'S', sub: 'SCRIBD', color: 'text-white' };
    if (n.includes('invideo')) return { bg: 'bg-gradient-to-br from-fuchsia-600 to-indigo-600', text: 'invideo', color: 'text-white' };
    if (n.includes('epidemic')) return { bg: 'bg-gradient-to-br from-slate-800 to-slate-950', text: 'Epidemic', sub: 'SOUND', color: 'text-white' };
    if (n.includes('motion array')) return { bg: 'bg-gradient-to-br from-violet-600 to-fuchsia-500', text: 'Ma', sub: 'Motion Array', color: 'text-white' };
    if (n.includes('quillbot')) return { bg: 'bg-gradient-to-br from-emerald-500 to-green-600', text: 'QuillBot', color: 'text-white' };
    if (n.includes('png tree') || n.includes('pngtree')) return { bg: 'bg-gradient-to-br from-emerald-100 via-green-50 to-lime-100', text: 'P', sub: 'Pngtree', color: 'text-emerald-700' };
    if (n.includes('kaspersky') || n.includes('antivirus')) return { bg: 'bg-gradient-to-br from-emerald-600 to-teal-800', text: 'K', sub: 'Antivirus', color: 'text-white' };
    if (n.includes('office')) return { bg: 'bg-gradient-to-br from-orange-500 to-red-600', text: 'Office', sub: '365', color: 'text-white' };
    return { bg: 'bg-gradient-to-br from-slate-100 to-blue-100', text: props.product.name?.[0] || 'T', color: 'text-blue-700' };
});
</script>

<template>
    <div class="w-full h-full flex items-center justify-center overflow-hidden rounded-lg select-none" :class="!product.image ? theme.bg : 'bg-white'">
        <img v-if="product.image" :src="product.image" :alt="product.name" class="w-full h-full object-cover rounded-lg" />

        <div v-else-if="theme.type === 'bundle'" class="w-full h-full p-1.5 flex flex-col items-center justify-center gap-1.5">
            <span v-if="!compact" class="bg-gradient-to-r from-blue-600 to-emerald-600 text-white text-[10px] font-bold px-2.5 py-0.5 rounded-full shadow-xs">BUNDLE PACK</span>
            <div class="flex items-center gap-1">
                <span :class="compact ? 'w-6 h-6 text-[11px]' : 'w-8 h-8 text-sm'" class="rounded-lg bg-lime-500 text-white font-black grid place-items-center shadow">e</span>
                <span :class="compact ? 'w-6 h-6 text-[11px]' : 'w-8 h-8 text-sm'" class="rounded-lg bg-amber-400 text-slate-900 font-black grid place-items-center shadow">S</span>
                <span :class="compact ? 'w-6 h-6 text-[11px]' : 'w-8 h-8 text-sm'" class="rounded-lg bg-blue-600 text-white font-black grid place-items-center shadow">F</span>
            </div>
        </div>

        <div v-else-if="theme.type === 'adobe'" class="w-full h-full p-2.5 flex flex-col items-center justify-center gap-1.5">
            <div class="w-10 h-10 rounded-full bg-gradient-to-tr from-rose-500 via-amber-400 to-sky-500 p-0.5 shadow">
                <div class="w-full h-full bg-white rounded-full grid place-items-center font-black text-rose-600 text-sm">CC</div>
            </div>
            <div class="grid grid-cols-4 gap-1">
                <span class="px-1 py-0.5 text-[9px] font-bold rounded bg-sky-950 text-sky-300">Ps</span>
                <span class="px-1 py-0.5 text-[9px] font-bold rounded bg-amber-950 text-amber-400">Ai</span>
                <span class="px-1 py-0.5 text-[9px] font-bold rounded bg-violet-950 text-violet-300">Pr</span>
                <span class="px-1 py-0.5 text-[9px] font-bold rounded bg-indigo-950 text-indigo-300">Ae</span>
            </div>
            <span class="text-[9px] font-bold bg-rose-600 text-white px-2 py-0.5 rounded">All Apps</span>
        </div>

        <div v-else-if="theme.type === 'envato'" class="flex flex-col items-center justify-center gap-1">
            <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-lime-500 to-emerald-600 text-white grid place-items-center text-3xl shadow-md">
                <i class="fa-solid fa-leaf"></i>
            </div>
            <span class="text-xs font-bold text-emerald-800">envato</span>
        </div>

        <div v-else-if="theme.type === 'freepik'" class="flex flex-col items-center justify-center text-white gap-1">
            <i class="fa-solid fa-robot text-4xl"></i>
            <span class="text-[11px] font-bold tracking-wide">FREEPIK</span>
        </div>

        <div v-else-if="theme.type === 'chatgpt'" class="flex flex-col items-center justify-center text-emerald-700 gap-1">
            <div class="w-14 h-14 rounded-full bg-emerald-600 text-white grid place-items-center text-2xl shadow">
                <i class="fa-solid fa-wand-magic-sparkles"></i>
            </div>
            <span class="text-xs font-bold">ChatGPT Plus</span>
        </div>

        <div v-else-if="theme.type === 'windows'" class="flex flex-col items-center justify-center text-white gap-1.5">
            <i class="fa-brands fa-windows text-4xl drop-shadow"></i>
            <span class="text-xs font-bold tracking-wide">{{ theme.text }}</span>
        </div>

        <div v-else-if="theme.type === 'windows-light'" class="flex flex-col items-center justify-center text-sky-500 gap-1">
            <i class="fa-brands fa-windows text-5xl"></i>
            <span class="text-[11px] font-bold text-slate-700">Windows 10</span>
        </div>

        <div v-else-if="theme.type === 'vpn'" class="flex flex-col items-center justify-center text-blue-600 gap-1">
            <i class="fa-solid fa-shield-halved text-4xl"></i>
            <span class="text-xs font-extrabold text-slate-800">NordVPN</span>
        </div>

        <div v-else class="flex flex-col items-center justify-center text-center px-2" :class="theme.color">
            <span class="font-extrabold leading-none tracking-tight" :class="compact ? 'text-lg' : 'text-2xl'">{{ theme.text }}</span>
            <span v-if="theme.sub" class="text-[10px] font-bold tracking-widest uppercase mt-1 opacity-90">{{ theme.sub }}</span>
        </div>
    </div>
</template>
