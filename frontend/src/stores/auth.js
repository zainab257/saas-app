import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '../lib/axios'
import router from '../router'

export const useAuthStore = defineStore('auth', () => {
  const user = ref(null)
  const token = ref(localStorage.getItem('token'))
  const loading = ref(false)

  const isAuthenticated = computed(() => !!token.value)
  const isAdmin = computed(() => user.value?.is_admin === true)

  async function register(form) {
    loading.value = true
    try {
      const { data } = await api.post('/register', form)
      token.value = data.token
      user.value = data.user
      localStorage.setItem('token', data.token)
      router.push({ name: 'dashboard' })
    } finally {
      loading.value = false
    }
  }

  async function login(form) {
    loading.value = true
    try {
      const { data } = await api.post('/login', form)
      token.value = data.token
      user.value = data.user
      localStorage.setItem('token', data.token)

      if (data.user.is_admin) {
        router.push({ name: 'admin.dashboard' })
      } else {
        router.push({ name: 'dashboard' })
      }
    } finally {
      loading.value = false
    }
  }

  async function fetchUser() {
    if (!token.value) return
    try {
      const { data } = await api.get('/user')
      user.value = data.user
    } catch {
      logout()
    }
  }

  async function logout() {
    try {
      await api.post('/logout')
    } catch {
      // ignore errors on logout
    }
    token.value = null
    user.value = null
    localStorage.removeItem('token')
    router.push({ name: 'login' })
  }

  return {
    user,
    token,
    loading,
    isAuthenticated,
    isAdmin,
    register,
    login,
    fetchUser,
    logout,
  }
})
