<template>
  <div>
    <h1 class="text-2xl font-bold text-gray-900">Dashboard</h1>
    <p class="text-gray-500 mt-1">Welcome back, {{ authStore.user?.name }}!</p>

    <!-- Stats Grid -->
    <div class="mt-6 grid grid-cols-1 md:grid-cols-3 gap-6">
      <StatsCard label="Total Projects" :value="stats.total_projects" icon="P" color="blue" />
      <StatsCard label="Active Projects" :value="stats.active_projects" icon="A" color="green" />
      <StatsCard label="Team Members" :value="stats.team_members" icon="T" color="purple" />
    </div>

    <!-- Subscription Badge -->
    <div class="mt-6 card flex items-center justify-between">
      <div>
        <p class="text-sm text-gray-500">Current Plan</p>
        <p class="text-lg font-semibold capitalize">{{ subscription.plan || 'Free' }}</p>
      </div>
      <router-link to="/app/billing" class="btn-secondary text-sm">
        {{ subscription.active ? 'Manage Plan' : 'Upgrade' }}
      </router-link>
    </div>

    <!-- Recent Projects -->
    <div class="mt-6">
      <DataTable
        title="Recent Projects"
        :columns="projectColumns"
        :rows="recentProjects"
        :loading="loading"
        empty-text="No projects yet. Create your first project!"
      >
        <template #actions>
          <router-link to="/app/projects" class="text-sm text-primary-600 hover:text-primary-700">View all</router-link>
        </template>
        <template #cell-status="{ value }">
          <span :class="{
            'badge-green': value === 'active',
            'badge-yellow': value === 'draft',
            'badge-gray': value === 'archived',
          }">{{ value }}</span>
        </template>
      </DataTable>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import api from '../../lib/axios'
import { useAuthStore } from '../../stores/auth'
import { useOrganizationStore } from '../../stores/organization'
import StatsCard from '../../components/StatsCard.vue'
import DataTable from '../../components/DataTable.vue'

const authStore = useAuthStore()
const orgStore = useOrganizationStore()

const loading = ref(true)
const stats = ref({ total_projects: 0, active_projects: 0, team_members: 0 })
const subscription = ref({ plan: 'free', active: false })
const recentProjects = ref([])

const projectColumns = [
  { key: 'name', label: 'Name' },
  { key: 'status', label: 'Status' },
  { key: 'updated_at', label: 'Last Updated' },
]

onMounted(async () => {
  // Wait for org to be loaded
  if (!orgStore.current) {
    await orgStore.fetchOrganizations()
  }
  if (!orgStore.current) return

  try {
    const { data } = await api.get(`/organizations/${orgStore.currentId}/dashboard`)
    stats.value = data.stats
    subscription.value = data.subscription
    recentProjects.value = data.recent_projects
  } finally {
    loading.value = false
  }
})
</script>
