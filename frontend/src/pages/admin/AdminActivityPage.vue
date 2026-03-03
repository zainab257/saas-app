<template>
  <div>
    <div class="bg-gray-800 rounded-xl border border-gray-700 p-6">
      <div class="flex items-center justify-between mb-6">
        <h3 class="text-lg font-semibold text-white">Platform Activity Feed</h3>
        <button @click="fetchActivity" class="btn-secondary text-xs">Refresh</button>
      </div>

      <div v-if="loading" class="text-gray-500 text-sm">Loading activity...</div>

      <div v-else-if="!activity.length" class="text-gray-500 text-sm">No activity recorded yet.</div>

      <div v-else class="space-y-2">
        <div v-for="(item, i) in activity" :key="i"
          class="flex items-start space-x-4 p-4 bg-gray-700/30 rounded-lg hover:bg-gray-700/50 transition-colors">
          <!-- Icon -->
          <div class="flex-shrink-0 w-10 h-10 rounded-full flex items-center justify-center text-sm font-bold"
            :class="iconClass(item.type)">
            {{ icon(item.type) }}
          </div>

          <!-- Content -->
          <div class="flex-1 min-w-0">
            <p class="text-sm text-gray-200">{{ item.description }}</p>
            <div class="flex items-center space-x-3 mt-1">
              <span class="text-xs px-2 py-0.5 rounded-full" :class="tagClass(item.type)">
                {{ tagLabel(item.type) }}
              </span>
              <span class="text-xs text-gray-500">{{ formatTime(item.timestamp) }}</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import api from '../../lib/axios'

const activity = ref([])
const loading = ref(true)

async function fetchActivity() {
  loading.value = true
  try {
    const { data } = await api.get('/admin/activity')
    activity.value = data.activity
  } finally {
    loading.value = false
  }
}

function icon(type) {
  return { user_registered: 'U', organization_created: 'O', project_created: 'P' }[type] || '?'
}

function iconClass(type) {
  return {
    user_registered: 'bg-blue-500/20 text-blue-400',
    organization_created: 'bg-purple-500/20 text-purple-400',
    project_created: 'bg-green-500/20 text-green-400',
  }[type] || 'bg-gray-600 text-gray-400'
}

function tagClass(type) {
  return {
    user_registered: 'bg-blue-500/20 text-blue-300',
    organization_created: 'bg-purple-500/20 text-purple-300',
    project_created: 'bg-green-500/20 text-green-300',
  }[type] || 'bg-gray-600 text-gray-400'
}

function tagLabel(type) {
  return { user_registered: 'User', organization_created: 'Org', project_created: 'Project' }[type] || 'Event'
}

function formatTime(timestamp) {
  return new Date(timestamp).toLocaleString()
}

onMounted(() => fetchActivity())
</script>
