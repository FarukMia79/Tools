<script setup>
import { ref, reactive } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { api, store, toast } from './api';

const route = useRoute();
const router = useRouter();
const register = ref(false);
const form = reactive({ name: '', email: '', password: '' });

async function submit() {
    const d = await api(register.value ? '/register' : '/login', form);
    store.set(d.token, d.user);
    toast(register.value ? 'Account created!' : 'Logged in successfully!');
    router.push(route.query.redirect || '/');
}
</script>

<template>
    <div class="max-w-md mx-auto my-8 bg-white rounded-xl border border-slate-100 shadow-sm p-6 sm:p-8">
        <div class="text-center mb-6">
            <div class="w-12 h-12 rounded-full bg-blue-50 text-blue-600 grid place-items-center text-xl mx-auto mb-3">
                <i class="fa-solid fa-user-lock"></i>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-800">{{ register ? 'Create Account' : 'Welcome Back' }}</h1>
            <p class="text-xs text-slate-500 mt-1">
                {{ register ? 'Sign up to purchase tools & access your credentials' : 'Login to view your purchased tools, credentials & files' }}
            </p>
        </div>

        <form @submit.prevent="submit" class="space-y-3.5">
            <div v-if="register">
                <label class="block text-xs font-bold text-slate-600 mb-1">Full Name</label>
                <input v-model="form.name" required placeholder="Your name" class="w-full border border-slate-300 rounded-lg p-2.5 text-sm outline-none focus:border-blue-600" />
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Email Address</label>
                <input v-model="form.email" type="email" required placeholder="you@example.com" class="w-full border border-slate-300 rounded-lg p-2.5 text-sm outline-none focus:border-blue-600" />
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Password</label>
                <input v-model="form.password" type="password" required placeholder="Minimum 8 characters" class="w-full border border-slate-300 rounded-lg p-2.5 text-sm outline-none focus:border-blue-600" />
            </div>

            <button class="w-full bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-blue-700 hover:to-cyan-600 text-white rounded-lg py-2.5 font-bold text-sm cursor-pointer transition">
                {{ register ? 'Register Account' : 'Login' }}
            </button>
        </form>

        <div class="text-center mt-5 pt-4 border-t border-slate-100">
            <button type="button" class="text-xs font-bold text-blue-600 hover:underline cursor-pointer" @click="register = !register">
                {{ register ? 'Already have an account? Login here' : "Don't have an account? Create one" }}
            </button>
        </div>
    </div>
</template>
