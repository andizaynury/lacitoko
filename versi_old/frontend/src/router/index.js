import { createRouter, createWebHistory } from 'vue-router';
import { useAuth } from '@/stores/auth';
const routes = [
    { path: '/login', component: () => import('@/views/auth/LoginView.vue'), meta: { public: true } },
    { path: '/', redirect: '/shop' },
    { path: '/shop', component: () => import('@/layouts/ShopLayout.vue'), children: [
            { path: '', component: () => import('@/views/shop/ShopHome.vue') },
            { path: 'cart', component: () => import('@/views/shop/CartView.vue') },
            { path: 'checkout', component: () => import('@/views/shop/CheckoutView.vue') },
            { path: 'track/:code', component: () => import('@/views/shop/TrackView.vue') },
        ] },
    { path: '/admin', component: () => import('@/layouts/AdminLayout.vue'),
        meta: { requiresAuth: true }, children: [
            { path: '', redirect: '/admin/dashboard' },
            { path: 'dashboard', component: () => import('@/views/admin/DashboardView.vue') },
            { path: 'products', component: () => import('@/views/admin/ProductsView.vue') },
            { path: 'pos', component: () => import('@/views/admin/POSView.vue') },
            { path: 'sales', component: () => import('@/views/admin/SalesView.vue') },
            { path: 'reports', component: () => import('@/views/admin/ReportsView.vue') },
            { path: 'orders', component: () => import('@/views/admin/OrdersView.vue') },
            { path: 'expenses', component: () => import('@/views/admin/ExpensesView.vue') },
            { path: 'inventory', component: () => import('@/views/admin/InventoryView.vue') },
            { path: 'settings', component: () => import('@/views/admin/SettingView.vue') },
        ] },
];
const router = createRouter({ history: createWebHistory(), routes });
router.beforeEach(async (to) => {
    if (to.meta.requiresAuth) {
        const auth = useAuth();
        if (!auth.user)
            await auth.fetchMe();
        if (!auth.user)
            return { path: '/login', query: { redirect: to.fullPath } };
    }
});
export default router;
