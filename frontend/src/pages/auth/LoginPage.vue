<template>
  <div class="card">
    <h2 class="text-2xl font-bold text-center text-gray-900">Sign in to your account</h2>

    <AlertBanner v-if="error" :message="error" type="error" class="mt-4" @dismiss="error = ''" />

    <form @submit.prevent="handleLogin" class="mt-6 space-y-4">
      <div>
        <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
        <input id="email" v-model="form.email" type="email" required class="input mt-1" placeholder="you@example.com" />
      </div>

      <div>
        <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
        <input id="password" v-model="form.password" type="password" required class="input mt-1" placeholder="********" />
      </div>

      <button type="submit" :disabled="authStore.loading" class="btn-primary w-full">
        {{ authStore.loading ? 'Signing in...' : 'Sign in' }}
      </button>
    </form>

    <p class="mt-4 text-center text-sm text-gray-500">
      Don't have an account?
      <router-link to="/register" class="text-primary-600 hover:text-primary-700 font-medium">Sign up</router-link>
    </p>
  </div>
</template>

<script setup>
import { reactive, ref } from 'vue'
import { useAuthStore } from '../../stores/auth'
import AlertBanner from '../../components/AlertBanner.vue'

const authStore = useAuthStore()
const error = ref('')

const form = reactive({
  email: '',
  password: '',
})

async function handleLogin() {
  error.value = ''
  try {
    await authStore.login(form)
  } catch (e) {
    error.value = e.response?.data?.message || 'Login failed. Please try again.'
  }
}
</script>
