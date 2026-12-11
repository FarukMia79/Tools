import { reactive } from 'vue';
import Swal from 'sweetalert2';

export function toast(title, icon = 'success') {
    Swal.fire({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 2500,
        timerProgressBar: true,
        icon,
        title,
    });
}

export const store = reactive({
    token: localStorage.getItem('token'),
    user: JSON.parse(localStorage.getItem('user') || 'null'),
    search: '',
    selectedCategory: '',
    wishlist: JSON.parse(localStorage.getItem('wishlist') || '[]'),
    set(token = null, user = null) {
        this.token = token;
        this.user = user;
        token ? localStorage.setItem('token', token) : localStorage.removeItem('token');
        localStorage.setItem('user', JSON.stringify(user));
    },
    toggleWishlist(id) {
        const idx = this.wishlist.indexOf(id);
        if (idx >= 0) this.wishlist.splice(idx, 1);
        else this.wishlist.push(id);
        localStorage.setItem('wishlist', JSON.stringify(this.wishlist));
    },
    hasWishlist(id) {
        return this.wishlist.includes(id);
    },
});

export async function api(path, body) {
    const isForm = body instanceof FormData;
    const res = await fetch('/api' + path, {
        method: body ? 'POST' : 'GET',
        headers: {
            Accept: 'application/json',
            ...(!isForm && { 'Content-Type': 'application/json' }),
            ...(store.token && { Authorization: 'Bearer ' + store.token }),
        },
        body: body ? (isForm ? body : JSON.stringify(body)) : undefined,
    });
    const data = res.status === 204 ? null : await res.json();
    if (res.status === 401) {
        store.set();
        location.href = '/login';
    }
    if (!res.ok) {
        await Swal.fire({
            icon: 'error',
            title: 'Error',
            text: data?.message || 'Request failed',
            confirmButtonColor: '#2563eb',
        });
        throw new Error(data?.message || 'Request failed');
    }
    return data;
}

export async function downloadOrderFile(orderId, filename) {
    const res = await fetch(`/api/orders/${orderId}/download`, {
        headers: {
            ...(store.token && { Authorization: 'Bearer ' + store.token }),
        },
    });
    if (!res.ok) {
        Swal.fire({
            icon: 'error',
            title: 'Download Failed',
            text: 'ফাইল ডাউনলোড করা যায়নি।',
            confirmButtonColor: '#2563eb',
        });
        return;
    }
    const blob = await res.blob();
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename || `order-${orderId}-access`;
    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(url);
}
