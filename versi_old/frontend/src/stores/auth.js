import { defineStore } from 'pinia';
import { ref } from 'vue';
import { api } from '@/lib/api';
export const useAuth = defineStore('auth', () => {
    const user = ref(null);
    const loading = ref(false);
    async function fetchMe() {
        try {
            user.value = await api.get('/api/auth/me');
        }
        catch {
            user.value = null;
        }
    }
    async function login(email, password) {
        user.value = await api.post('/api/auth/login', { email, password });
    }
    async function logout() {
        try {
            await api.post('/api/auth/logout');
        }
        catch { }
        user.value = null;
    }
    return { user, loading, fetchMe, login, logout };
});
