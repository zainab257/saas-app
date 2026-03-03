<template>
  <div>
    <!-- Filter -->
    <div class="mb-6">
      <select v-model="statusFilter" @change="fetchSubscriptions()" class="input w-48 bg-gray-800 border-gray-600 text-white">
        <option value="">All Subscriptions</option>
        <option value="active">Active</option>
        <option value="cancelled">Cancelled</option>
      </select>
    </div>

    <DataTable
      title="Subscriptions"
      :columns="columns"
      :rows="subscriptions"
      :loading="loading"
      empty-text="No subscriptions found. Subscriptions appear here once customers subscribe via Stripe."
    >
      <template #cell-organization_name="{ value }">
        <span class="text-gray-300 font-medium">{{ value }}</span>
      </template>
      <template #cell-stripe_status="{ value }">
        <span :class="{
          'badge-green': value === 'active',
          'badge-yellow': value === 'trialing',
          'badge-gray': value === 'canceled' || value === 'cancelled',
          'bg-red-100 text-red-800 badge': value === 'past_due',
        }">{{ value }}</span>
      </template>
      <template #cell-created_at="{ value }">
        {{ new Date(value).toLocaleDateString() }}
      </template>
      <template #cell-ends_at="{ value }">
        <span v-if="value" class="text-red-400">{{ new Date(value).toLocaleDateString() }}</span>
        <span v-else class="text-gray-500">-</span>
      </template>
    </DataTable>

    <!-- Pagination -->
    <div v-if="pagination.last_page > 1" class="mt-4 flex justify-center space-x-2">
      <button
        v-for="page in pagination.last_page"
        :key="page"
        @click="fetchSubscriptions(page)"
        class="px-3 py-1 text-sm rounded"
        :class="page === pagination.current_page
          ? 'bg-primary-600 text-white'
          : 'bg-gray-700 text-gray-300 hover:bg-gray-600'"
      >
        {{ page }}
      </button>
    </div>

    <!-- No Stripe Info -->
    <div v-if="!loading && !subscriptions.length" class="mt-6 bg-gray-800 rounded-xl border border-gray-700 p-6">
      <h3 class="text-white font-semibold">Stripe Integration</h3>
      <p class="text-gray-400 text-sm mt-2">
        Subscriptions will appear here once Stripe is configured and customers subscribe.
        Make sure your <code class="text-yellow-400">.env</code> file has valid
        <code class="text-yellow-400">STRIPE_KEY</code> and
        <code class="text-yellow-400">STRIPE_SECRET</code> values.
      </p>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import api from '../../lib/axios'
import DataTable from '../../components/DataTable.vue'

const subscriptions = ref([])
const loading = ref(true)
const statusFilter = ref('')
const pagination = ref({})

const columns = [
  { key: 'organization_name', label: 'Organization' },
  { key: 'type', label: 'Plan' },
  { key: 'stripe_status', label: 'Status' },
  { key: 'created_at', label: 'Started' },
  { key: 'ends_at', label: 'Ends At' },
]

async function fetchSubscriptions(page = 1) {
  loading.value = true
  try {
    const { data } = await api.get('/admin/subscriptions', {
      params: { page, status: statusFilter.value || undefined },
    })
    subscriptions.value = data.data
    pagination.value = {
      current_page: data.current_page,
      last_page: data.last_page,
    }
  } finally {
    loading.value = false
  }
}

onMounted(() => fetchSubscriptions())
</script>
