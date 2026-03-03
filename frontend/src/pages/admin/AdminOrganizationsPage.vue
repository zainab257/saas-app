<template>
  <div>
    <!-- Top bar: Search + Create -->
    <div class="mb-6 flex items-center justify-between">
      <input
        v-model="search"
        @input="debouncedFetch"
        class="input max-w-md bg-gray-800 border-gray-600 text-white placeholder-gray-400"
        placeholder="Search organizations..."
      />
      <button @click="openCreateModal" class="btn-primary">+ Add Organization</button>
    </div>

    <DataTable
      title="All Organizations"
      :columns="columns"
      :rows="organizations"
      :loading="loading"
    >
      <template #cell-users_count="{ value }">{{ value }} member(s)</template>
      <template #cell-projects_count="{ value }">{{ value }} project(s)</template>
      <template #cell-created_at="{ value }">{{ new Date(value).toLocaleDateString() }}</template>
      <template #cell-actions="{ row }">
        <div class="flex space-x-2">
          <button @click="viewOrg(row)" class="text-blue-400 hover:text-blue-300 text-xs">View</button>
          <button @click="confirmDelete(row)" class="text-red-400 hover:text-red-300 text-xs">Delete</button>
        </div>
      </template>
    </DataTable>

    <!-- Pagination -->
    <div v-if="pagination.last_page > 1" class="mt-4 flex justify-center space-x-2">
      <button
        v-for="page in pagination.last_page"
        :key="page"
        @click="fetchOrgs(page)"
        class="px-3 py-1 text-sm rounded"
        :class="page === pagination.current_page ? 'bg-primary-600 text-white' : 'bg-gray-700 text-gray-300 hover:bg-gray-600'"
      >{{ page }}</button>
    </div>

    <!-- View Organization Modal -->
    <Modal :show="!!selectedOrg" title="Organization Details" @close="selectedOrg = null">
      <div v-if="selectedOrg" class="space-y-4">
        <div class="grid grid-cols-2 gap-4">
          <div>
            <p class="text-xs text-gray-500">Name</p>
            <p class="font-medium">{{ selectedOrg.name }}</p>
          </div>
          <div>
            <p class="text-xs text-gray-500">Slug</p>
            <p class="font-medium text-gray-500">{{ selectedOrg.slug }}</p>
          </div>
          <div>
            <p class="text-xs text-gray-500">Created</p>
            <p class="font-medium">{{ new Date(selectedOrg.created_at).toLocaleDateString() }}</p>
          </div>
          <div>
            <p class="text-xs text-gray-500">Stripe ID</p>
            <p class="font-medium">{{ selectedOrg.stripe_id || 'None' }}</p>
          </div>
        </div>
        <div v-if="selectedOrg.users?.length">
          <p class="text-xs text-gray-500 mb-2">Members ({{ selectedOrg.users.length }})</p>
          <div class="space-y-1 max-h-40 overflow-y-auto">
            <div v-for="u in selectedOrg.users" :key="u.id"
              class="flex items-center justify-between bg-gray-50 rounded-lg px-3 py-2 text-sm">
              <div>
                <span class="font-medium">{{ u.name }}</span>
                <span class="text-gray-400 ml-2">{{ u.email }}</span>
              </div>
              <span class="badge-gray">{{ u.pivot.role }}</span>
            </div>
          </div>
        </div>
        <div v-if="selectedOrg.projects?.length">
          <p class="text-xs text-gray-500 mb-2">Projects ({{ selectedOrg.projects.length }})</p>
          <div class="space-y-1 max-h-40 overflow-y-auto">
            <div v-for="p in selectedOrg.projects" :key="p.id"
              class="flex items-center justify-between bg-gray-50 rounded-lg px-3 py-2 text-sm">
              <span>{{ p.name }}</span>
              <span :class="{
                'badge-green': p.status === 'active',
                'badge-yellow': p.status === 'draft',
                'badge-gray': p.status === 'archived',
              }">{{ p.status }}</span>
            </div>
          </div>
        </div>
      </div>
    </Modal>

    <!-- Create Organization Modal -->
    <Modal :show="showCreateModal" title="Add New Organization" @close="showCreateModal = false">
      <AlertBanner v-if="formError" :message="formError" type="error" class="mb-4" @dismiss="formError = ''" />
      <form @submit.prevent="handleCreateOrg" class="space-y-4">
        <div>
          <label class="block text-sm font-medium text-gray-700">Organization Name</label>
          <input v-model="form.name" class="input mt-1" required placeholder="Acme Inc" />
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">Owner (optional)</label>
          <select v-model="form.owner_id" class="input mt-1">
            <option value="">No owner</option>
            <option v-for="u in allUsers" :key="u.id" :value="u.id">{{ u.name }} ({{ u.email }})</option>
          </select>
          <p class="text-xs text-gray-400 mt-1">Assign an existing user as the owner of this organization.</p>
        </div>
      </form>
      <template #footer>
        <button @click="showCreateModal = false" class="btn-secondary">Cancel</button>
        <button @click="handleCreateOrg" class="btn-primary">Create Organization</button>
      </template>
    </Modal>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import api from '../../lib/axios'
import DataTable from '../../components/DataTable.vue'
import Modal from '../../components/Modal.vue'
import AlertBanner from '../../components/AlertBanner.vue'

const organizations = ref([])
const loading = ref(true)
const search = ref('')
const pagination = ref({})
const selectedOrg = ref(null)
const showCreateModal = ref(false)
const formError = ref('')
const allUsers = ref([])

const form = reactive({ name: '', owner_id: '' })

let debounceTimer = null

const columns = [
  { key: 'name', label: 'Name' },
  { key: 'slug', label: 'Slug' },
  { key: 'users_count', label: 'Members' },
  { key: 'projects_count', label: 'Projects' },
  { key: 'created_at', label: 'Created' },
  { key: 'actions', label: '' },
]

async function fetchOrgs(page = 1) {
  loading.value = true
  try {
    const { data } = await api.get('/admin/organizations', { params: { page, search: search.value } })
    organizations.value = data.data
    pagination.value = { current_page: data.current_page, last_page: data.last_page }
  } finally {
    loading.value = false
  }
}

async function loadUsers() {
  const { data } = await api.get('/admin/users', { params: { per_page: 100 } })
  allUsers.value = data.data
}

function openCreateModal() {
  form.name = ''
  form.owner_id = ''
  formError.value = ''
  showCreateModal.value = true
  if (!allUsers.value.length) loadUsers()
}

async function handleCreateOrg() {
  formError.value = ''
  try {
    const payload = { name: form.name }
    if (form.owner_id) payload.owner_id = form.owner_id
    await api.post('/admin/organizations', payload)
    showCreateModal.value = false
    await fetchOrgs()
  } catch (e) {
    const errors = e.response?.data?.errors
    formError.value = errors ? Object.values(errors).flat().join(' ') : (e.response?.data?.message || 'Failed to create organization.')
  }
}

async function viewOrg(org) {
  const { data } = await api.get(`/admin/organizations/${org.id}`)
  selectedOrg.value = data.organization
}

async function confirmDelete(org) {
  if (!confirm(`Delete organization "${org.name}" and all its data? This cannot be undone.`)) return
  await api.delete(`/admin/organizations/${org.id}`)
  await fetchOrgs(pagination.value.current_page)
}

function debouncedFetch() {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(() => fetchOrgs(), 300)
}

onMounted(() => fetchOrgs())
</script>
