<template>
  <div class="card">
    <h2 class="text-2xl font-bold text-center text-gray-900">Create your account</h2>

    <AlertBanner v-if="error" :message="error" type="error" class="mt-4" @dismiss="error = ''" />

    <form @submit.prevent="handleRegister" class="mt-6 space-y-4">
      <div>
        <label for="name" class="block text-sm font-medium text-gray-700">Full Name</label>
        <input id="name" v-model="form.name" type="text" required class="input mt-1" placeholder="Jane Doe" />
      </div>

      <div>
        <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
        <input id="email" v-model="form.email" type="email" required class="input mt-1" placeholder="you@example.com" />
      </div>

      <div>
        <label for="org" class="block text-sm font-medium text-gray-700">Organization Name</label>
        <input id="org" v-model="form.organization_name" type="text" required class="input mt-1" placeholder="My Company" />
      </div>

      <div>
        <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
        <input id="password" v-model="form.password" type="password" required class="input mt-1" placeholder="Min. 8 characters" />
      </div>

      <div>
        <label for="password_confirmation" class="block text-sm font-medium text-gray-700">Confirm Password</label>
        <input id="password_confirmation" v-model="form.password_confirmation" type="password" required class="input mt-1" />
      </div>

      <button type="submit" :disabled="authStore.loading" class="btn-primary w-full">
        {{ authStore.loading ? 'Creating account...' : 'Create account' }}
      </button>
    </form>

    <p class="mt-4 text-center text-sm text-gray-500">
      Already have an account?
      <router-link to="/login" class="text-primary-600 hover:text-primary-700 font-medium">Sign in</router-link>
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
  name: '',
  email: '',
  organization_name: '',
  password: '',
  password_confirmation: '',
})

async function handleRegister() {
  error.value = ''
  try {
    await authStore.register(form)
  } catch (e) {
    const errors = e.response?.data?.errors
    if (errors) {
      error.value = Object.values(errors).flat().join(' ')
    } else {
      error.value = e.response?.data?.message || 'Registration failed.'
    }
  }
}
</script>
