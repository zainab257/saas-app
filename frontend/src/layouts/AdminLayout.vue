<template>
  <div class="min-h-screen bg-gray-900">
    <!-- Admin Sidebar -->
    <aside class="fixed inset-y-0 left-0 w-64 bg-gray-800 text-white flex flex-col">
      <div class="p-6">
        <h1 class="text-xl font-bold text-white">Admin Panel</h1>
        <p class="text-xs text-gray-400 mt-1">SaaS Management</p>
      </div>

      <nav class="flex-1 px-3 space-y-6 overflow-y-auto">
        <!-- Main -->
        <div>
          <p class="px-3 text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Overview</p>
          <div class="space-y-1">
            <SidebarLink v-for="link in overviewLinks" :key="link.to" v-bind="link" />
          </div>
        </div>

        <!-- Management -->
        <div>
          <p class="px-3 text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Management</p>
          <div class="space-y-1">
            <SidebarLink v-for="link in managementLinks" :key="link.to" v-bind="link" />
          </div>
        </div>

        <!-- System -->
        <div>
          <p class="px-3 text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">System</p>
          <div class="space-y-1">
            <SidebarLink v-for="link in systemLinks" :key="link.to" v-bind="link" />
          </div>
        </div>
      </nav>

      <!-- Bottom section -->
      <div class="p-4 border-t border-gray-700 space-y-2">
        <div class="px-3 py-2">
          <p class="text-sm font-medium text-gray-200 truncate">{{ authStore.user?.name }}</p>
          <p class="text-xs text-gray-500 truncate">{{ authStore.user?.email }}</p>
        </div>
        <button
          @click="authStore.logout()"
          class="w-full flex items-center px-3 py-2 text-sm text-gray-400 hover:text-white hover:bg-gray-700 rounded-lg transition-colors"
        >
          <span class="mr-3">&#8592;</span>
          Sign out
        </button>
      </div>
    </aside>

    <!-- Main content area -->
    <div class="ml-64">
      <!-- Top bar -->
      <header class="bg-gray-800 border-b border-gray-700 px-8 py-4">
        <div class="flex items-center justify-between">
          <div>
            <h2 class="text-lg font-semibold text-white">{{ pageTitle }}</h2>
            <p class="text-xs text-gray-500 mt-0.5">{{ pageSubtitle }}</p>
          </div>
          <div class="flex items-center space-x-3">
            <span class="text-xs text-gray-500 bg-gray-700 px-2 py-1 rounded">Admin</span>
          </div>
        </div>
      </header>

      <!-- Page Content -->
      <main class="p-8">
        <router-view />
      </main>
    </div>
  </div>
</template>

<script setup>
import { computed, h } from 'vue'
import { useRoute, RouterLink } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const route = useRoute()
const authStore = useAuthStore()

const overviewLinks = [
  { to: '/admin', name: 'admin.dashboard', label: 'Dashboard', icon: '&#9632;' },
  { to: '/admin/activity', name: 'admin.activity', label: 'Activity Log', icon: '&#9830;' },
]

const managementLinks = [
  { to: '/admin/users', name: 'admin.users', label: 'Users', icon: '&#9679;' },
  { to: '/admin/organizations', name: 'admin.organizations', label: 'Organizations', icon: '&#9670;' },
  { to: '/admin/projects', name: 'admin.projects', label: 'Projects', icon: '&#9654;' },
  { to: '/admin/subscriptions', name: 'admin.subscriptions', label: 'Subscriptions', icon: '&#9733;' },
]

const systemLinks = [
  { to: '/admin/settings', name: 'admin.settings', label: 'Settings', icon: '&#9881;' },
]

const pageMeta = {
  'admin.dashboard': { title: 'Dashboard Overview', subtitle: 'Platform metrics and recent activity' },
  'admin.activity': { title: 'Activity Log', subtitle: 'Recent events across the platform' },
  'admin.users': { title: 'User Management', subtitle: 'View and manage all registered users' },
  'admin.organizations': { title: 'Organization Management', subtitle: 'View and manage all workspaces' },
  'admin.projects': { title: 'Projects Overview', subtitle: 'All projects across all organizations' },
  'admin.subscriptions': { title: 'Subscriptions', subtitle: 'Stripe subscription management' },
  'admin.settings': { title: 'Platform Settings', subtitle: 'Application configuration and system info' },
}

const pageTitle = computed(() => pageMeta[route.name]?.title || 'Admin')
const pageSubtitle = computed(() => pageMeta[route.name]?.subtitle || '')

// Inline sidebar link component
const SidebarLink = {
  props: ['to', 'name', 'label', 'icon'],
  setup(props) {
    const route = useRoute()
    const isActive = computed(() => route.name === props.name)
    return () => h(
      RouterLink,
      {
        to: props.to,
        class: [
          'flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition-colors',
          isActive.value
            ? 'bg-primary-600/20 text-primary-400 border-l-2 border-primary-400'
            : 'text-gray-300 hover:bg-gray-700 hover:text-white',
        ],
      },
      () => [
        h('span', { class: 'mr-3 text-base', innerHTML: props.icon }),
        props.label,
      ]
    )
  },
}
</script>
