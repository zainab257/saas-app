<template>
  <div>
    <h1 class="text-2xl font-bold text-gray-900">Settings</h1>

    <AlertBanner v-if="success" :message="success" type="success" class="mt-4" @dismiss="success = ''" />

    <!-- Organization Settings -->
    <div class="mt-6 card">
      <h2 class="text-lg font-semibold">Organization Settings</h2>
      <form @submit.prevent="handleUpdateOrg" class="mt-4 space-y-4 max-w-md">
        <div>
          <label class="block text-sm font-medium text-gray-700">Organization Name</label>
          <input v-model="orgForm.name" class="input mt-1" required />
        </div>
        <button type="submit" class="btn-primary">Save Changes</button>
      </form>
    </div>

    <!-- Profile Section -->
    <div class="mt-6 card">
      <h2 class="text-lg font-semibold">Your Profile</h2>
      <div class="mt-4 max-w-md space-y-3">
        <div>
          <label class="block text-sm font-medium text-gray-700">Name</label>
          <p class="text-gray-900">{{ authStore.user?.name }}</p>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">Email</label>
          <p class="text-gray-900">{{ authStore.user?.email }}</p>
        </div>
      </div>
    </div>

    <!-- Danger Zone -->
    <div class="mt-6 card border-red-200">
      <h2 class="text-lg font-semibold text-red-600">Danger Zone</h2>
      <p class="mt-2 text-sm text-gray-500">
        Deleting your organization will permanently remove all data associated with it.
      </p>
      <button class="btn-danger mt-4" @click="handleDeleteOrg">
        Delete Organization
      </button>
    </div>
  </div>
</template>

<script setup>
import { reactive, ref, onMounted } from 'vue'
import { useAuthStore } from '../../stores/auth'
import { useOrganizationStore } from '../../stores/organization'
import AlertBanner from '../../components/AlertBanner.vue'
import api from '../../lib/axios'
import router from '../../router'

const authStore = useAuthStore()
const orgStore = useOrganizationStore()
const success = ref('')

const orgForm = reactive({ name: '' })

onMounted(async () => {
  if (!orgStore.current) await orgStore.fetchOrganizations()
  orgForm.name = orgStore.current?.name || ''
})

async function handleUpdateOrg() {
  await orgStore.updateOrganization({ name: orgForm.name })
  success.value = 'Organization updated successfully.'
}

async function handleDeleteOrg() {
  if (!confirm('Are you sure? This cannot be undone.')) return
  await api.delete(`/organizations/${orgStore.currentId}`)
  await orgStore.fetchOrganizations()
  router.push({ name: 'dashboard' })
}
</script>
