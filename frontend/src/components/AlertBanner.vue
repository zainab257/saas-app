<template>
  <div
    v-if="message"
    class="rounded-lg px-4 py-3 text-sm flex items-center justify-between"
    :class="typeClasses"
  >
    <span>{{ message }}</span>
    <button v-if="dismissible" @click="$emit('dismiss')" class="ml-4 opacity-70 hover:opacity-100">
      &#10005;
    </button>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  message: { type: String, default: '' },
  type: { type: String, default: 'info' },
  dismissible: { type: Boolean, default: true },
})

defineEmits(['dismiss'])

const typeClasses = computed(() => {
  const map = {
    info: 'bg-blue-50 text-blue-700 border border-blue-200',
    success: 'bg-green-50 text-green-700 border border-green-200',
    warning: 'bg-yellow-50 text-yellow-700 border border-yellow-200',
    error: 'bg-red-50 text-red-700 border border-red-200',
  }
  return map[props.type] || map.info
})
</script>
