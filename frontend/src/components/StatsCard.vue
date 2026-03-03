<template>
  <div class="card">
    <div class="flex items-center justify-between">
      <div>
        <p class="text-sm font-medium text-gray-500">{{ label }}</p>
        <p class="mt-1 text-3xl font-bold text-gray-900">{{ value }}</p>
      </div>
      <div
        class="flex-shrink-0 w-12 h-12 rounded-lg flex items-center justify-center text-xl"
        :class="colorClasses"
      >
        <slot name="icon">{{ icon }}</slot>
      </div>
    </div>
    <p v-if="subtitle" class="mt-2 text-xs text-gray-400">{{ subtitle }}</p>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  label: { type: String, required: true },
  value: { type: [String, Number], required: true },
  icon: { type: String, default: '' },
  subtitle: { type: String, default: '' },
  color: { type: String, default: 'blue' },
})

const colorClasses = computed(() => {
  const map = {
    blue: 'bg-blue-100 text-blue-600',
    green: 'bg-green-100 text-green-600',
    purple: 'bg-purple-100 text-purple-600',
    yellow: 'bg-yellow-100 text-yellow-600',
    red: 'bg-red-100 text-red-600',
  }
  return map[props.color] || map.blue
})
</script>
