<template>
  <div>
    <!-- Stats Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
      <StatsCard label="Total Users" :value="stats.total_users" color="blue"
        :subtitle="`+${stats.new_users_this_month} this month`" />
      <StatsCard label="Organizations" :value="stats.total_organizations" color="purple"
        :subtitle="`+${stats.new_orgs_this_month} this month`" />
      <StatsCard label="Total Projects" :value="stats.total_projects" color="green"
        :subtitle="`+${stats.new_projects_this_month} this month`" />
      <StatsCard label="MRR Estimate" :value="mrrEstimate" color="yellow" />
    </div>

    <!-- Revenue Breakdown + Quick Actions -->
    <div class="mt-8 grid grid-cols-1 lg:grid-cols-2 gap-6">
      <!-- Subscription Breakdown -->
      <div class="bg-gray-800 rounded-xl border border-gray-700 p-6">
        <h3 class="text-lg font-semibold text-white">Subscription Breakdown</h3>
        <div class="mt-4 space-y-3">
          <div class="flex items-center justify-between bg-gray-700/50 rounded-lg p-4">
            <div class="flex items-center space-x-3">
              <div class="w-3 h-3 rounded-full bg-blue-400"></div>
              <span class="text-gray-300">Basic</span>
            </div>
            <span class="text-xl font-bold text-white">{{ revenue.subscription_breakdown?.basic || 0 }}</span>
          </div>
          <div class="flex items-center justify-between bg-gray-700/50 rounded-lg p-4">
            <div class="flex items-center space-x-3">
              <div class="w-3 h-3 rounded-full bg-purple-400"></div>
              <span class="text-gray-300">Pro</span>
            </div>
            <span class="text-xl font-bold text-white">{{ revenue.subscription_breakdown?.pro || 0 }}</span>
          </div>
          <div class="flex items-center justify-between bg-gray-700/50 rounded-lg p-4">
            <div class="flex items-center space-x-3">
              <div class="w-3 h-3 rounded-full bg-yellow-400"></div>
              <span class="text-gray-300">Enterprise</span>
            </div>
            <span class="text-xl font-bold text-white">{{ revenue.subscription_breakdown?.enterprise || 0 }}</span>
          </div>
        </div>
      </div>

      <!-- Quick Actions -->
      <div class="bg-gray-800 rounded-xl border border-gray-700 p-6">
        <h3 class="text-lg font-semibold text-white">Quick Actions</h3>
        <div class="mt-4 grid grid-cols-2 gap-3">
          <router-link to="/admin/users"
            class="flex flex-col items-center p-4 bg-gray-700/50 rounded-lg hover:bg-gray-700 transition-colors">
            <span class="text-2xl mb-2">&#128100;</span>
            <span class="text-sm text-gray-300">Manage Users</span>
          </router-link>
          <router-link to="/admin/organizations"
            class="flex flex-col items-center p-4 bg-gray-700/50 rounded-lg hover:bg-gray-700 transition-colors">
            <span class="text-2xl mb-2">&#127970;</span>
            <span class="text-sm text-gray-300">Organizations</span>
          </router-link>
          <router-link to="/admin/projects"
            class="flex flex-col items-center p-4 bg-gray-700/50 rounded-lg hover:bg-gray-700 transition-colors">
            <span class="text-2xl mb-2">&#128196;</span>
            <span class="text-sm text-gray-300">All Projects</span>
          </router-link>
          <router-link to="/admin/subscriptions"
            class="flex flex-col items-center p-4 bg-gray-700/50 rounded-lg hover:bg-gray-700 transition-colors">
            <span class="text-2xl mb-2">&#128179;</span>
            <span class="text-sm text-gray-300">Subscriptions</span>
          </router-link>
        </div>
      </div>
    </div>

    <!-- Recent Activity -->
    <div class="mt-8 bg-gray-800 rounded-xl border border-gray-700 p-6">
      <h3 class="text-lg font-semibold text-white mb-4">Recent Activity</h3>
      <div v-if="!activity.length" class="text-gray-500 text-sm">No activity yet.</div>
      <div class="space-y-3 max-h-96 overflow-y-auto">
        <div v-for="(item, i) in activity" :key="i"
          class="flex items-start space-x-3 p-3 bg-gray-700/30 rounded-lg">
          <div class="flex-shrink-0 w-8 h-8 rounded-full flex items-center justify-center text-sm"
            :class="activityIconClass(item.type)">
            {{ activityIcon(item.type) }}
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-sm text-gray-200">{{ item.description }}</p>
            <p class="text-xs text-gray-500 mt-0.5">{{ formatTime(item.timestamp) }}</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import api from '../../lib/axios'
import StatsCard from '../../components/StatsCard.vue'

const stats = ref({
  total_users: 0,
  total_organizations: 0,
  total_projects: 0,
  active_subscriptions: 0,
  new_users_this_month: 0,
  new_orgs_this_month: 0,
  new_projects_this_month: 0,
})

const revenue = ref({ subscription_breakdown: {} })
const activity = ref([])

const mrrEstimate = computed(() => {
  const b = revenue.value.subscription_breakdown || {}
  const mrr = (b.basic || 0) * 9 + (b.pro || 0) * 29 + (b.enterprise || 0) * 99
  return `$${mrr}`
})

function activityIcon(type) {
  const icons = { user_registered: 'U', organization_created: 'O', project_created: 'P' }
  return icons[type] || '?'
}

function activityIconClass(type) {
  const classes = {
    user_registered: 'bg-blue-500/20 text-blue-400',
    organization_created: 'bg-purple-500/20 text-purple-400',
    project_created: 'bg-green-500/20 text-green-400',
  }
  return classes[type] || 'bg-gray-600 text-gray-400'
}

function formatTime(timestamp) {
  return new Date(timestamp).toLocaleString()
}

onMounted(async () => {
  const [statsRes, revenueRes, activityRes] = await Promise.all([
    api.get('/admin/stats'),
    api.get('/admin/revenue'),
    api.get('/admin/activity'),
  ])
  stats.value = statsRes.data
  revenue.value = revenueRes.data
  activity.value = activityRes.data.activity
})
</script>
