import { defineStore } from 'pinia';
import api from '../services/api';

export const useAuthStore = defineStore('auth', {
    state: () => ({
        user: JSON.parse(sessionStorage.getItem('wms_user') || 'null'),
        token: sessionStorage.getItem('wms_token') || null,
        loading: false,
        error: null,
    }),

    getters: {
        isAuthenticated: (state) => !!state.token,
        isSuperAdmin: (state) => state.user?.role === 'superadmin',
        isGudangPusat: (state) => state.user?.role === 'superadmin' || state.user?.role === 'gudang_pusat',
        isRuangDokter: (state) => state.user?.role === 'ruang_dokter',
        isGudangCabang: (state) => state.user?.role === 'gudang_cabang',
        isApotek: (state) => state.user?.role === 'apotek',
        isMarketplace: (state) => state.user?.role === 'marketplace' || state.user?.email === 'marketplace@wms.com',
        userCabang: (state) => state.user?.cabang || 'Gudang Pusat',
        userSlug: (state) => {
            const email = (state.user?.email || '').trim().toLowerCase();
            if (email && email.includes('@')) {
                return email.split('@')[0].replace(/[^a-z0-9_-]/g, '');
            }
            const cab = (state.user?.cabang || '').trim().toLowerCase().replace(/[^a-z0-9]+/g, '');
            return cab || 'cabang';
        },
    },

    actions: {
        async login(email, password) {
            this.loading = true;
            this.error = null;
            try {
                const response = await api.post('/login', { email, password });
                const { access_token, user } = response.data;

                this.token = access_token;
                this.user = user;

                // Simpan terisolasi per tab agar beberapa akun bisa login bersamaan di beda tab tanpa saling menimpa
                sessionStorage.setItem('wms_token', access_token);
                sessionStorage.setItem('wms_user', JSON.stringify(user));

                // Bersihkan sisa key localStorage lama jika ada
                localStorage.removeItem('token');
                localStorage.removeItem('user');

                return { success: true };
            } catch (err) {
                this.error = err.response?.data?.message || 'Gagal masuk. Periksa email & kata sandi Anda.';
                return { success: false, message: this.error };
            } finally {
                this.loading = false;
            }
        },

        async fetchMe() {
            if (!this.token) return;
            try {
                const response = await api.get('/me');
                this.user = response.data.user;
                sessionStorage.setItem('wms_user', JSON.stringify(this.user));
            } catch (err) {
                this.logout();
            }
        },

        async logout() {
            try {
                if (this.token) {
                    await api.post('/logout');
                }
            } catch (e) {
                // Ignore error on logout
            } finally {
                this.token = null;
                this.user = null;
                sessionStorage.removeItem('wms_token');
                sessionStorage.removeItem('wms_user');
                localStorage.removeItem('token');
                localStorage.removeItem('user');
                window.location.href = '/login';
            }
        },
    },
});
