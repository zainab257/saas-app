<template>
  <div>
    <div class="flex items-center justify-between">
      <h1 class="text-2xl font-bold text-gray-900">Team Members</h1>
      <button @click="showInvite = true" class="btn-primary">Invite Member</button>
    </div>

    <div class="mt-6">
      <DataTable
        title="Members"
        :columns="columns"
        :rows="orgStore.members"
        :loading="loading"
      >
        <template #cell-role="{ value }">
          <span :class="{
            'badge-green': value === 'owner',
            'badge-yellow': value === 'admin',
            'badge-gray': value === 'member',
          }">{{ value }}</span>
        </template>
        <template #cell-actions="{ row }">
          <button
            v-if="row.role !== 'owner' && row.id !== authStore.user?.id"
            @click="handleRemove(row)"
            class="text-red-600 hover:text-red-800 text-xs"
          >
            Remove
          </button>
        </template>
      </DataTable>
    </div>

    <!-- Invite Modal -->
    <Modal :show="showInvite" title="Invite Team Member" @close="showInvite = false">
      <AlertBanner v-if="error" :message="error" type="error" class="mb-4" @dismiss="error = ''" />
      <form @submit.prevent="handleInvite" class="space-y-4">
        <div>
          <label class="block text-sm font-medium text-gray-700">Email address</label>
          <input v-model="inviteForm.email" type="email" class="input mt-1" required placeholder="colleague@example.com" />
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">Role</label>
          <select v-model="inviteForm.role" class="input mt-1">
            <option value="member">Member</option>
            <option value="admin">Admin</option>
          </select>
        </div>
      </form>
      <template #footer>
        <button @click="showInvite = false" class="btn-secondary">Cancel</button>
        <button @click="handleInvite" class="btn-primary">Send Invite</button>
      </template>
    </Modal>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { useAuthStore } from '../../stores/auth'
import { useOrganizationStore } from '../../stores/organization'
import DataTable from '../../components/DataTable.vue'
import Modal from '../../components/Modal.vue'
import AlertBanner from '../../components/AlertBanner.vue'

const authStore = useAuthStore()
const orgStore = useOrganizationStore()

const loading = ref(true)
const showInvite = ref(false)
const error = ref('')

const inviteForm = reactive({ email: '', role: 'member' })

const columns = [
  { key: 'name', label: 'Name' },
  { key: 'email', label: 'Email' },
  { key: 'role', label: 'Role' },
  { key: 'actions', label: '' },
]

onMounted(async () => {
  if (!orgStore.current) await orgStore.fetchOrganizations()
  await orgStore.fetchMembers()
  loading.value = false
})

async function handleInvite() {
  error.value = ''
  try {
    await orgStore.inviteMember({ ...inviteForm })
    showInvite.value = false
    inviteForm.email = ''
    inviteForm.role = 'member'
  } catch (e) {
    error.value = e.response?.data?.message || 'Failed to invite member.'
  }
}

async function handleRemove(member) {
  if (confirm(`Remove ${member.name} from the team?`)) {
    await orgStore.removeMember(member.id)
  }
}
</script>
