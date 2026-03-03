import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'

// Layouts
import AuthLayout from '../layouts/AuthLayout.vue'
import AppLayout from '../layouts/AppLayout.vue'
import AdminLayout from '../layouts/AdminLayout.vue'

const routes = [
  // ─── Auth (guest only) ───────────────────────
  {
    path: '/',
    component: AuthLayout,
    meta: { guest: true },
    children: [
      { path: '', redirect: '/login' },
      { path: 'login', name: 'login', component: () => import('../pages/auth/LoginPage.vue') },
      { path: 'register', name: 'register', component: () => import('../pages/auth/RegisterPage.vue') },
    ],
  },

  // ─── Customer App (authenticated) ────────────
  {
    path: '/app',
    component: AppLayout,
    meta: { auth: true },
    children: [
      { path: '', name: 'dashboard', component: () => import('../pages/app/DashboardPage.vue') },
      { path: 'projects', name: 'projects', component: () => import('../pages/app/ProjectsPage.vue') },
      { path: 'team', name: 'team', component: () => import('../pages/app/TeamPage.vue') },
      { path: 'billing', name: 'billing', component: () => import('../pages/app/BillingPage.vue') },
      { path: 'settings', name: 'settings', component: () => import('../pages/app/SettingsPage.vue') },
    ],
  },

  // ─── Admin Panel (super admin only) ──────────
  {
    path: '/admin',
    component: AdminLayout,
    meta: { auth: true, admin: true },
    children: [
      { path: '', name: 'admin.dashboard', component: () => import('../pages/admin/AdminDashboardPage.vue') },
      { path: 'users', name: 'admin.users', component: () => import('../pages/admin/AdminUsersPage.vue') },
      { path: 'organizations', name: 'admin.organizations', component: () => import('../pages/admin/AdminOrganizationsPage.vue') },
      { path: 'projects', name: 'admin.projects', component: () => import('../pages/admin/AdminProjectsPage.vue') },
      { path: 'subscriptions', name: 'admin.subscriptions', component: () => import('../pages/admin/AdminSubscriptionsPage.vue') },
      { path: 'activity', name: 'admin.activity', component: () => import('../pages/admin/AdminActivityPage.vue') },
      { path: 'settings', name: 'admin.settings', component: () => import('../pages/admin/AdminSettingsPage.vue') },
    ],
  },

  // ─── Catch-all ───────────────────────────────
  { path: '/:pathMatch(.*)*', redirect: '/login' },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
})

// Navigation guards
router.beforeEach(async (to) => {
  const authStore = useAuthStore()

  // Load user if we have a token but no user data yet
  if (authStore.token && !authStore.user) {
    await authStore.fetchUser()
  }

  // Redirect authenticated users away from guest routes
  if (to.meta.guest && authStore.isAuthenticated) {
    return authStore.isAdmin ? { name: 'admin.dashboard' } : { name: 'dashboard' }
  }

  // Redirect unauthenticated users to login
  if (to.meta.auth && !authStore.isAuthenticated) {
    return { name: 'login' }
  }

  // Redirect non-admin users away from admin routes
  if (to.meta.admin && !authStore.isAdmin) {
    return { name: 'dashboard' }
  }
})

export default router
