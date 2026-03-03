<template>
  <div>
    <!-- Top bar: Filters + Create -->
    <div class="mb-6 flex items-center justify-between">
      <div class="flex items-center space-x-4">
        <input
          v-model="search"
          @input="debouncedFetch"
          class="input max-w-sm bg-gray-800 border-gray-600 text-white placeholder-gray-400"
          placeholder="Search projects..."
        />
        <select v-model="statusFilter" @change="fetchProjects()" class="input w-40 bg-gray-800 border-gray-600 text-white">
          <option value="">All Statuses</option>
          <option value="active">Active</option>
          <option value="draft">Draft</option>
          <option value="archived">Archived</option>
        </select>
      </div>
      <button @click="openCreateModal" class="btn-primary">+ Add Project</button>
    </div>

    <DataTable
      title="All Projects"
      :columns="columns"
      :rows="projects"
      :loading="loading"
    >
      <template #cell-organization="{ row }">
        <span class="text-gray-300">{{ row.organization?.name || 'N/A' }}</span>
      </template>
      <template #cell-status="{ value }">
        <span :class="{
          'badge-green': value === 'active',
          'badge-yellow': value === 'draft',
          'badge-gray': value === 'archived',
        }">{{ value }}</span>
      </template>
      <template #cell-created_at="{ value }">
        {{ new Date(value).toLocaleDateString() }}
      </template>
    </DataTable>

    <!-- Pagination -->
    <div v-if="pagination.last_page > 1" class="mt-4 flex justify-center space-x-2">
      <button
        v-for="page in pagination.last_page"
        :key="page"
        @click="fetchProjects(page)"
        class="px-3 py-1 text-sm rounded"
        :class="page === pagination.current_page ? 'bg-primary-600 text-white' : 'bg-gray-700 text-gray-300 hover:bg-gray-600'"
      >{{ page }}</button>
    </div>

    <!-- Create Project Modal -->
    <Modal :show="showCreateModal" title="Add New Project" @close="showCreateModal = false">
      <AlertBanner v-if="formError" :message="formError" type="error" class="mb-4" @dismiss="formError = ''" />
      <form @submit.prevent="handleCreateProject" class="space-y-4">
        <div>
          <label class="block text-sm font-medium text-gray-700">Organization</label>
          <select v-model="form.organization_id" class="input mt-1" required>
            <option value="" disabled>Select organization</option>
            <option v-for="org in allOrgs" :key="org.id" :value="org.id">{{ org.name }}</option>
          </select>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">Project Name</label>
          <input v-model="form.name" class="input mt-1" required placeholder="My New Project" />
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">Description</label>
          <textarea v-model="form.description" class="input mt-1" rows="3" placeholder="Optional description..." />
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">Status</label>
          <select v-model="form.status" class="input mt-1">
            <option value="active">Active</option>
            <option value="draft">Draft</option>
            <option value="archived">Archived</option>
          </select>
        </div>
      </form>
      <template #footer>
        <button @click="showCreateModal = false" class="btn-secondary">Cancel</button>
        <button @click="handleCreateProject" class="btn-primary">Create Project</button>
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

const projects = ref([])
const loading = ref(true)
const search = ref('')
const statusFilter = ref('')
const pagination = ref({})
const showCreateModal = ref(false)
const formError = ref('')
const allOrgs = ref([])

const form = reactive({ name: '', description: '', status: 'active', organization_id: '' })

let debounceTimer = null

const columns = [
  { key: 'name', label: 'Project Name' },
  { key: 'organization', label: 'Organization' },
  { key: 'status', label: 'Status' },
  { key: 'description', label: 'Description' },
  { key: 'created_at', label: 'Created' },
]

async function fetchProjects(page = 1) {
  loading.value = true
  try {
    const { data } = await api.get('/admin/projects', {
      params: { page, search: search.value, status: statusFilter.value || undefined },
    })
    projects.value = data.data
    pagination.value = { current_page: data.current_page, last_page: data.last_page }
  } finally {
    loading.value = false
  }
}

async function loadOrgs() {
  const { data } = await api.get('/admin/organizations', { params: { per_page: 100 } })
  allOrgs.value = data.data
}

function openCreateModal() {
  form.name = ''
  form.description = ''
  form.status = 'active'
  form.organization_id = ''
  formError.value = ''
  showCreateModal.value = true
  if (!allOrgs.value.length) loadOrgs()
}

async function handleCreateProject() {
  formError.value = ''
  try {
    await api.post('/admin/projects', { ...form })
    showCreateModal.value = false
    await fetchProjects()
  } catch (e) {
    const errors = e.response?.data?.errors
    formError.value = errors ? Object.values(errors).flat().join(' ') : (e.response?.data?.message || 'Failed to create project.')
  }
}

function debouncedFetch() {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(() => fetchProjects(), 300)
}

onMounted(() => fetchProjects())
</script>
