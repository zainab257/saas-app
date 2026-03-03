<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Top Navbar -->
    <nav class="bg-white border-b border-gray-200">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
          <!-- Left: Logo + Nav Links -->
          <div class="flex items-center space-x-8">
            <router-link to="/app" class="text-xl font-bold text-primary-600">SaaS App</router-link>

            <div class="hidden md:flex space-x-4">
              <router-link
                v-for="link in navLinks"
                :key="link.to"
                :to="link.to"
                class="px-3 py-2 text-sm font-medium rounded-md transition-colors"
                :class="$route.name === link.name
                  ? 'bg-primary-50 text-primary-700'
                  : 'text-gray-600 hover:text-gray-900 hover:bg-gray-50'"
              >
                {{ link.label }}
              </router-link>
            </div>
          </div>

          <!-- Right: Org Switcher + User Menu -->
          <div class="flex items-center space-x-4">
            <!-- Organization Switcher -->
            <OrgSwitcher />

            <!-- User dropdown -->
            <div class="relative" ref="userMenuRef">
              <button
                @click="showUserMenu = !showUserMenu"
                class="flex items-center space-x-2 text-sm text-gray-700 hover:text-gray-900"
              >
                <div class="w-8 h-8 bg-primary-100 text-primary-700 rounded-full flex items-center justify-center font-medium">
                  {{ userInitials }}
                </div>
              </button>

              <div
                v-if="showUserMenu"
                class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg border border-gray-200 py-1 z-50"
              >
                <div class="px-4 py-2 border-b border-gray-100">
                  <p class="text-sm font-medium">{{ authStore.user?.name }}</p>
                  <p class="text-xs text-gray-500">{{ authStore.user?.email }}</p>
                </div>
                <router-link to="/app/settings" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50" @click="showUserMenu = false">
                  Settings
                </router-link>
                <button @click="authStore.logout()" class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                  Sign out
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </nav>

    <!-- Page Content -->
    <main class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
      <router-view />
    </main>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useAuthStore } from '../stores/auth'
import { useOrganizationStore } from '../stores/organization'
import OrgSwitcher from '../components/OrgSwitcher.vue'

const authStore = useAuthStore()
const orgStore = useOrganizationStore()

const showUserMenu = ref(false)
const userMenuRef = ref(null)

const navLinks = [
  { to: '/app', name: 'dashboard', label: 'Dashboard' },
  { to: '/app/projects', name: 'projects', label: 'Projects' },
  { to: '/app/team', name: 'team', label: 'Team' },
  { to: '/app/billing', name: 'billing', label: 'Billing' },
]

const userInitials = computed(() => {
  const name = authStore.user?.name || ''
  return name.split(' ').map(w => w[0]).join('').toUpperCase().slice(0, 2)
})

// Close menu on outside click
function handleClickOutside(e) {
  if (userMenuRef.value && !userMenuRef.value.contains(e.target)) {
    showUserMenu.value = false
  }
}

onMounted(() => {
  document.addEventListener('click', handleClickOutside)
  orgStore.fetchOrganizations()
})

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside)
})
</script>
