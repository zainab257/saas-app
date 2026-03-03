<template>
  <div>
    <!-- Top bar: Search + Create -->
    <div class="mb-6 flex items-center justify-between">
      <input
        v-model="search"
        @input="debouncedFetch"
        class="input max-w-md bg-gray-800 border-gray-600 text-white placeholder-gray-400"
        placeholder="Search users by name or email..."
      />
      <button @click="openCreateModal" class="btn-primary">+ Add User</button>
    </div>

    <DataTable
      title="All Users"
      :columns="columns"
      :rows="users"
      :loading="loading"
    >
      <template #cell-is_admin="{ value }">
        <span :class="value ? 'badge-green' : 'badge-gray'">{{ value ? 'Admin' : 'User' }}</span>
      </template>
      <template #cell-organizations_count="{ value }">
        {{ value }} org(s)
      </template>
      <template #cell-created_at="{ value }">
        {{ new Date(value).toLocaleDateString() }}
      </template>
      <template #cell-actions="{ row }">
        <div class="flex space-x-2">
          <button @click="viewUser(row)" class="text-blue-400 hover:text-blue-300 text-xs">View</button>
          <button @click="openEditModal(row)" class="text-green-400 hover:text-green-300 text-xs">Edit</button>
          <button @click="toggleAdmin(row)" class="text-yellow-400 hover:text-yellow-300 text-xs">
            {{ row.is_admin ? 'Demote' : 'Promote' }}
          </button>
          <button v-if="!row.is_admin" @click="confirmDelete(row)" class="text-red-400 hover:text-red-300 text-xs">Delete</button>
        </div>
      </template>
    </DataTable>

    <!-- Pagination -->
    <div v-if="pagination.last_page > 1" class="mt-4 flex justify-center space-x-2">
      <button
        v-for="page in pagination.last_page"
        :key="page"
        @click="fetchUsers(page)"
        class="px-3 py-1 text-sm rounded"
        :class="page === pagination.current_page ? 'bg-primary-600 text-white' : 'bg-gray-700 text-gray-300 hover:bg-gray-600'"
      >{{ page }}</button>
    </div>

    <!-- View User Modal -->
    <Modal :show="!!selectedUser" title="User Details" @close="selectedUser = null">
      <div v-if="selectedUser" class="space-y-4">
        <div class="grid grid-cols-2 gap-4">
          <div>
            <p class="text-xs text-gray-500">Name</p>
            <p class="font-medium">{{ selectedUser.name }}</p>
          </div>
          <div>
            <p class="text-xs text-gray-500">Email</p>
            <p class="font-medium">{{ selectedUser.email }}</p>
          </div>
          <div>
            <p class="text-xs text-gray-500">Role</p>
            <span :class="selectedUser.is_admin ? 'badge-green' : 'badge-gray'">{{ selectedUser.is_admin ? 'Admin' : 'User' }}</span>
          </div>
          <div>
            <p class="text-xs text-gray-500">Joined</p>
            <p class="font-medium">{{ new Date(selectedUser.created_at).toLocaleDateString() }}</p>
          </div>
        </div>
        <div v-if="selectedUser.organizations?.length">
          <p class="text-xs text-gray-500 mb-2">Organizations</p>
          <div class="space-y-1">
            <div v-for="org in selectedUser.organizations" :key="org.id"
              class="flex items-center justify-between bg-gray-50 rounded-lg px-3 py-2 text-sm">
              <span>{{ org.name }}</span>
              <span class="badge-gray">{{ org.pivot.role }}</span>
            </div>
          </div>
        </div>
      </div>
    </Modal>

    <!-- Create / Edit User Modal -->
    <Modal :show="showFormModal" :title="editingUser ? 'Edit User' : 'Add New User'" @close="closeFormModal">
      <AlertBanner v-if="formError" :message="formError" type="error" class="mb-4" @dismiss="formError = ''" />
      <form @submit.prevent="handleSaveUser" class="space-y-4">
        <div>
          <label class="block text-sm font-medium text-gray-700">Full Name</label>
          <input v-model="form.name" class="input mt-1" required placeholder="John Doe" />
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">Email</label>
          <input v-model="form.email" type="email" class="input mt-1" required placeholder="john@example.com" />
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">
            Password <span v-if="editingUser" class="text-gray-400 font-normal">(leave blank to keep current)</span>
          </label>
          <input v-model="form.password" type="password" class="input mt-1" :required="!editingUser" placeholder="Min 8 characters" />
        </div>
        <div class="flex items-center space-x-2">
          <input id="is_admin" v-model="form.is_admin" type="checkbox" class="rounded border-gray-300 text-primary-600" />
          <label for="is_admin" class="text-sm text-gray-700">Admin privileges</label>
        </div>
      </form>
      <template #footer>
        <button @click="closeFormModal" class="btn-secondary">Cancel</button>
        <button @click="handleSaveUser" class="btn-primary">{{ editingUser ? 'Update User' : 'Create User' }}</button>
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

const users = ref([])
const loading = ref(true)
const search = ref('')
const pagination = ref({})
const selectedUser = ref(null)
const showFormModal = ref(false)
const editingUser = ref(null)
const formError = ref('')

const form = reactive({ name: '', email: '', password: '', is_admin: false })

let debounceTimer = null

const columns = [
  { key: 'name', label: 'Name' },
  { key: 'email', label: 'Email' },
  { key: 'is_admin', label: 'Role' },
  { key: 'organizations_count', label: 'Organizations' },
  { key: 'created_at', label: 'Joined' },
  { key: 'actions', label: '' },
]

async function fetchUsers(page = 1) {
  loading.value = true
  try {
    const { data } = await api.get('/admin/users', { params: { page, search: search.value } })
    users.value = data.data
    pagination.value = { current_page: data.current_page, last_page: data.last_page }
  } finally {
    loading.value = false
  }
}

function openCreateModal() {
  editingUser.value = null
  form.name = ''
  form.email = ''
  form.password = ''
  form.is_admin = false
  formError.value = ''
  showFormModal.value = true
}

function openEditModal(user) {
  editingUser.value = user
  form.name = user.name
  form.email = user.email
  form.password = ''
  form.is_admin = user.is_admin
  formError.value = ''
  showFormModal.value = true
}

function closeFormModal() {
  showFormModal.value = false
  editingUser.value = null
}

async function handleSaveUser() {
  formError.value = ''
  try {
    const payload = { name: form.name, email: form.email, is_admin: form.is_admin }
    if (form.password) payload.password = form.password

    if (editingUser.value) {
      await api.put(`/admin/users/${editingUser.value.id}`, payload)
    } else {
      payload.password = form.password
      await api.post('/admin/users', payload)
    }
    closeFormModal()
    await fetchUsers(pagination.value.current_page || 1)
  } catch (e) {
    const errors = e.response?.data?.errors
    formError.value = errors ? Object.values(errors).flat().join(' ') : (e.response?.data?.message || 'Failed to save user.')
  }
}

async function viewUser(user) {
  const { data } = await api.get(`/admin/users/${user.id}`)
  selectedUser.value = data.user
}

async function toggleAdmin(user) {
  const action = user.is_admin ? 'demote' : 'promote'
  if (!confirm(`Are you sure you want to ${action} ${user.name}?`)) return
  await api.post(`/admin/users/${user.id}/toggle-admin`)
  await fetchUsers(pagination.value.current_page)
}

async function confirmDelete(user) {
  if (!confirm(`Delete user "${user.name}"? This cannot be undone.`)) return
  await api.delete(`/admin/users/${user.id}`)
  await fetchUsers(pagination.value.current_page)
}

function debouncedFetch() {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(() => fetchUsers(), 300)
}

onMounted(() => fetchUsers())
</script>
