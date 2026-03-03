<template>
  <div>
    <div v-if="loading" class="text-gray-400">Loading settings...</div>

    <div v-else class="space-y-6">
      <!-- Application Info -->
      <div class="bg-gray-800 rounded-xl border border-gray-700 p-6">
        <h3 class="text-lg font-semibold text-white mb-4">Application Info</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
          <SettingItem label="App Name" :value="settings.app_name" />
          <SettingItem label="App URL" :value="settings.app_url" />
          <SettingItem label="Environment" :value="settings.app_env" :badge="settings.app_env === 'production' ? 'green' : 'yellow'" />
          <SettingItem label="Debug Mode" :value="settings.debug_mode ? 'Enabled' : 'Disabled'" :badge="settings.debug_mode ? 'red' : 'green'" />
          <SettingItem label="PHP Version" :value="settings.php_version" />
          <SettingItem label="Laravel Version" :value="settings.laravel_version" />
        </div>
      </div>

      <!-- Services -->
      <div class="bg-gray-800 rounded-xl border border-gray-700 p-6">
        <h3 class="text-lg font-semibold text-white mb-4">Services</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
          <SettingItem label="Mail Driver" :value="settings.mail_driver" />
          <SettingItem label="Queue Driver" :value="settings.queue_driver" />
          <SettingItem label="Cache Driver" :value="settings.cache_driver" />
          <SettingItem label="Stripe" :value="settings.stripe_configured ? 'Configured' : 'Not Configured'" :badge="settings.stripe_configured ? 'green' : 'red'" />
        </div>
      </div>

      <!-- Subscription Plans -->
      <div class="bg-gray-800 rounded-xl border border-gray-700 p-6">
        <h3 class="text-lg font-semibold text-white mb-4">Subscription Plans (Stripe Price IDs)</h3>
        <div class="space-y-3">
          <div v-for="(plan, name) in settings.plans" :key="name"
            class="bg-gray-700/50 rounded-lg p-4">
            <p class="text-white font-medium capitalize mb-2">{{ name }}</p>
            <div class="grid grid-cols-2 gap-2 text-sm">
              <div>
                <span class="text-gray-400">Monthly: </span>
                <code class="text-yellow-400">{{ plan.monthly }}</code>
              </div>
              <div>
                <span class="text-gray-400">Yearly: </span>
                <code class="text-yellow-400">{{ plan.yearly }}</code>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Plan Limits -->
      <div class="bg-gray-800 rounded-xl border border-gray-700 p-6">
        <h3 class="text-lg font-semibold text-white mb-4">Plan Limits</h3>
        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead>
              <tr class="border-b border-gray-700">
                <th class="text-left py-2 pr-4 text-gray-400 font-medium">Plan</th>
                <th class="text-left py-2 pr-4 text-gray-400 font-medium">Projects</th>
                <th class="text-left py-2 pr-4 text-gray-400 font-medium">Members</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(limit, plan) in settings.limits" :key="plan" class="border-b border-gray-700/50">
                <td class="py-3 pr-4 text-white capitalize font-medium">{{ plan }}</td>
                <td class="py-3 pr-4 text-gray-300">{{ limit.projects === -1 ? 'Unlimited' : limit.projects }}</td>
                <td class="py-3 pr-4 text-gray-300">{{ limit.members === -1 ? 'Unlimited' : limit.members }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import api from '../../lib/axios'

const settings = ref({})
const loading = ref(true)

// Inline sub-component for setting items
const SettingItem = {
  props: {
    label: String,
    value: [String, Number, Boolean],
    badge: { type: String, default: '' },
  },
  template: `
    <div class="bg-gray-700/50 rounded-lg p-3">
      <p class="text-xs text-gray-400 mb-1">{{ label }}</p>
      <p v-if="!badge" class="text-white font-medium text-sm">{{ value }}</p>
      <span v-else class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium"
        :class="{
          'bg-green-500/20 text-green-400': badge === 'green',
          'bg-yellow-500/20 text-yellow-400': badge === 'yellow',
          'bg-red-500/20 text-red-400': badge === 'red',
        }">{{ value }}</span>
    </div>
  `,
}

onMounted(async () => {
  try {
    const { data } = await api.get('/admin/settings')
    settings.value = data
  } finally {
    loading.value = false
  }
})
</script>
