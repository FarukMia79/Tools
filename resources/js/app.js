import { createApp } from 'vue';
import { createRouter, createWebHistory } from 'vue-router';
import '@fortawesome/fontawesome-free/css/all.min.css';
import { store } from './api';
import App from './App.vue';
import Home from './Home.vue';
import ProductDetail from './ProductDetail.vue';
import Login from './Login.vue';
import Orders from './Orders.vue';
import Admin from './Admin.vue';
import Cart from './Cart.vue';
import Checkout from './Checkout.vue';

const router = createRouter({
    history: createWebHistory(),
    routes: [
        { path: '/', component: Home },
        { path: '/product/:id', component: ProductDetail },
        { path: '/cart', component: Cart },
        { path: '/checkout', component: Checkout },
        { path: '/login', component: Login },
        { path: '/orders', component: Orders, meta: { auth: true } },
        { path: '/admin', component: Admin },
    ],
});
router.beforeEach((to) => (to.meta.auth && !store.token ? '/login' : true));

createApp(App).use(router).mount('#app');
