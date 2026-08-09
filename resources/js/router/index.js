import { createRouter, createWebHistory } from 'vue-router';
import Home from '../pages/Home.vue';
import Search from '../pages/Search.vue';
import ChangePassword from '../pages/ChangePassword.vue';
import AdminDashboard from '../pages/admin/Dashboard.vue';
import AdminClinics from '../pages/admin/Clinics.vue';
import { hasRole, isAuthenticated, mustChangePassword } from '../utils/auth';

const router = createRouter({
    history: createWebHistory(),
    routes: [
        { path: '/', name: 'home', component: Home },
        { path: '/search', name: 'search', component: Search },
        { path: '/change-password', name: 'change-password', component: ChangePassword, meta: { requiresAuth: true } },
        { path: '/admin', name: 'admin-dashboard', component: AdminDashboard, meta: { requiresAuth: true, role: 'global_admin' } },
        { path: '/admin/clinics', name: 'admin-clinics', component: AdminClinics, meta: { requiresAuth: true, role: 'global_admin' } },
    ],
});

router.beforeEach((to) => {
    if (to.meta.requiresAuth && !isAuthenticated.value) {
        return { name: 'home' };
    }

    if (to.meta.role && !hasRole(to.meta.role)) {
        return { name: 'home' };
    }

    if (isAuthenticated.value && mustChangePassword.value && to.name !== 'change-password') {
        return { name: 'change-password' };
    }

    return true;
});

export default router;
