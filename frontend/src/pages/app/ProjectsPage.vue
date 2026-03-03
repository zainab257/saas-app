<template>
  <div>
    <div class="flex items-center justify-between">
      <h1 class="text-2xl font-bold text-gray-900">Projects</h1>
      <button @click="showCreate = true" class="btn-primary">New Project</button>
    </div>

    <div class="mt-6">
      <DataTable
        title="All Projects"
        :columns="columns"
        :rows="projectStore.projects"
        :loading="projectStore.loading"
      >
        <template #cell-status="{ value }">
          <span :class="{
            'badge-green': value === 'active',
            'badge-yellow': value === 'draft',
            'badge-gray': value === 'archived',
          }">{{ value }}</span>
        </template>
        <template #cell-actions="{ row }">
          <div class="flex space-x-2">
            <button @click="editProject(row)" class="text-primary-600 hover:text-primary-800 text-xs">Edit</button>
            <button @click="confirmDelete(row)" class="text-red-600 hover:text-red-800 text-xs">Delete</button>
          </div>
        </template>
      </DataTable>
    </div>

    <!-- Create / Edit Modal -->
    <Modal :show="showCreate || !!editing" :title="editing ? 'Edit Project' : 'New Project'" @close="closeModal">
      <form @submit.prevent="handleSave" class="space-y-4">
        <div>
          <label class="block text-sm font-medium text-gray-700">Name</label>
          <input v-model="form.name" class="input mt-1" required />
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">Description</label>
          <textarea v-model="form.description" class="input mt-1" rows="3" />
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
        <button @click="closeModal" class="btn-secondary">Cancel</button>
        <button @click="handleSave" class="btn-primary">{{ editing ? 'Update' : 'Create' }}</button>
      </template>
    </Modal>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { useProjectStore } from '../../stores/project'
import { useOrganizationStore } from '../../stores/organization'
import DataTable from '../../components/DataTable.vue'
import Modal from '../../components/Modal.vue'

const projectStore = useProjectStore()
const orgStore = useOrganizationStore()

const showCreate = ref(false)
const editing = ref(null)

const form = reactive({ name: '', description: '', status: 'active' })

const columns = [
  { key: 'name', label: 'Name' },
  { key: 'description', label: 'Description' },
  { key: 'status', label: 'Status' },
  { key: 'actions', label: '' },
]

onMounted(async () => {
  if (!orgStore.current) await orgStore.fetchOrganizations()
  if (orgStore.current) projectStore.fetchProjects()
})

function editProject(project) {
  editing.value = project
  form.name = project.name
  form.description = project.description || ''
  form.status = project.status
}

function closeModal() {
  showCreate.value = false
  editing.value = null
  form.name = ''
  form.description = ''
  form.status = 'active'
}

async function handleSave() {
  if (editing.value) {
    await projectStore.updateProject(editing.value.id, { ...form })
  } else {
    await projectStore.createProject({ ...form })
  }
  closeModal()
}

async function confirmDelete(project) {
  if (confirm(`Delete "${project.name}"?`)) {
    await projectStore.deleteProject(project.id)
  }
}
</script>
