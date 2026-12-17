import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '../stores/auth';

import LoginView from '../views/LoginView.vue';
import UsersView from '../views/UsersView.vue';
import BarangMasukView from '../views/BarangMasukView.vue';
import BarangKeluarView from '../views/BarangKeluarView.vue';
import PermintaanBarangView from '../views/PermintaanBarangView.vue';
import MarketplaceView from '../views/MarketplaceView.vue';

const routes = [
  {
    path: '/login',
    name: 'login',
    component: LoginView,
    meta: { guestOnly: true },
  },
  {
    path: '/',
    redirect: () => {
      const auth = useAuthStore();
      if (!auth.isAuthenticated) {
        return { name: 'login' };
      }
      if (auth.isSuperAdmin) {
        return { name: 'users' };
      }
      if (auth.isMarketplace) {
        return { name: 'marketplace' };
      }
      return { name: 'barang-masuk', params: { userSlug: auth.userSlug } };
    },
  },
  {
    path: '/users',
    name: 'users',
    component: UsersView,
    meta: { requiresAuth: true, superAdminOnly: true },
  },
  {
    path: '/marketplace',
    name: 'marketplace',
    component: MarketplaceView,
    meta: { requiresAuth: true, marketplaceOnly: true },
  },
  // Redirect kompatibilitas dari URL lama tanpa prefix user -> /:userSlug/...
  {
    path: '/barang-masuk',
    redirect: () => {
      const auth = useAuthStore();
      return auth.isAuthenticated
        ? { name: 'barang-masuk', params: { userSlug: auth.userSlug } }
        : { name: 'login' };
    },
  },
  {
    path: '/barang-keluar',
    redirect: () => {
      const auth = useAuthStore();
      return auth.isAuthenticated
        ? { name: 'barang-keluar', params: { userSlug: auth.userSlug } }
        : { name: 'login' };
    },
  },
  {
    path: '/permintaan-barang',
    redirect: () => {
      const auth = useAuthStore();
      return auth.isAuthenticated
        ? { name: 'permintaan-barang', params: { userSlug: auth.userSlug } }
        : { name: 'login' };
    },
  },
  // Rute halaman cabang dengan prefix per akun user (contoh: /gudangpwk/barang-masuk)
  {
    path: '/:userSlug/barang-masuk',
    name: 'barang-masuk',
    component: BarangMasukView,
    meta: { requiresAuth: true, cabangOnly: true },
  },
  {
    path: '/:userSlug/barang-keluar',
    name: 'barang-keluar',
    component: BarangKeluarView,
    meta: { requiresAuth: true, cabangOnly: true },
  },
  {
    path: '/:userSlug/permintaan-barang',
    name: 'permintaan-barang',
    component: PermintaanBarangView,
    meta: { requiresAuth: true, cabangOnly: true },
  },
  {
    path: '/:pathMatch(.*)*',
    redirect: '/',
  },
];

const router = createRouter({
  history: createWebHistory(),
  routes,
});

router.beforeEach(async (to, from, next) => {
  const authStore = useAuthStore();

  // Jika ada token tersimpan tapi data user belum di-load
  if (authStore.token && !authStore.user) {
    await authStore.fetchMe();
  }

  // Jika user adalah Gudang Pusat, mereka khusus untuk portal Filament /admin
  if (authStore.user?.role === 'gudang_pusat' || authStore.user?.email === 'gudangpusat@wms.com') {
    authStore.logout();
    window.location.replace('/admin');
    return;
  }

  const isAuthenticated = authStore.isAuthenticated;

  // Halaman khusus tamu (contoh: /login)
  if (to.meta.guestOnly && isAuthenticated) {
    if (authStore.isSuperAdmin) {
      return next({ name: 'users' });
    }
    if (authStore.isMarketplace) {
      return next({ name: 'marketplace' });
    }
    return next({ name: 'barang-masuk', params: { userSlug: authStore.userSlug } });
  }

  // Halaman yang butuh login
  if (to.meta.requiresAuth && !isAuthenticated) {
    return next({ name: 'login' });
  }

  // Halaman khusus superadmin
  if (to.meta.superAdminOnly && !authStore.isSuperAdmin) {
    return next(
      authStore.isMarketplace
        ? { name: 'marketplace' }
        : { name: 'barang-masuk', params: { userSlug: authStore.userSlug } }
    );
  }

  // Halaman khusus akun Marketplace (hanya marketplace@wms.com / role marketplace)
  if (to.meta.marketplaceOnly && !authStore.isMarketplace) {
    return next(
      authStore.isSuperAdmin
        ? { name: 'users' }
        : { name: 'barang-masuk', params: { userSlug: authStore.userSlug } }
    );
  }

  // Akun Marketplace hanya boleh mengakses halaman Marketplace
  if (to.meta.cabangOnly && authStore.isMarketplace) {
    return next({ name: 'marketplace' });
  }

  // Pastikan prefix URL /:userSlug selalu sesuai dengan akun cabang yang sedang login
  if (to.meta.cabangOnly && isAuthenticated) {
    const expectedSlug = authStore.userSlug;
    if (to.params.userSlug !== expectedSlug) {
      return next({
        name: to.name,
        params: { userSlug: expectedSlug },
        query: to.query,
        replace: true,
      });
    }
  }

  next();
});

export default router;
