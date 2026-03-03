<template>
  <div class="relative" ref="dropdownRef">
    <button
      @click="open = !open"
      class="flex items-center space-x-2 px-3 py-1.5 border border-gray-300 rounded-lg text-sm text-gray-700 hover:bg-gray-50 transition-colors"
    >
      <span class="font-medium truncate max-w-[150px]">
        {{ orgStore.current?.name || 'Select workspace' }}
      </span>
      <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
      </svg>
    </button>

    <div v-if="open" class="absolute right-0 mt-2 w-64 bg-white rounded-lg shadow-lg border border-gray-200 py-1 z-50">
      <div class="px-3 py-2 text-xs font-semibold text-gray-400 uppercase tracking-wider">
        Workspaces
      </div>
      <button
        v-for="org in orgStore.organizations"
        :key="org.id"
        @click="switchOrg(org)"
        class="w-full text-left px-3 py-2 text-sm hover:bg-gray-50 flex items-center justify-between"
        :class="org.id === orgStore.current?.id ? 'bg-primary-50 text-primary-700' : 'text-gray-700'"
      >
        <span class="truncate">{{ org.name }}</span>
        <span v-if="org.id === orgStore.current?.id" class="text-primary-600">&#10003;</span>
      </button>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue'
import { useOrganizationStore } from '../stores/organization'

const orgStore = useOrganizationStore()
const open = ref(false)
const dropdownRef = ref(null)

function switchOrg(org) {
  orgStore.selectOrganization(org)
  open.value = false
}

function handleClickOutside(e) {
  if (dropdownRef.value && !dropdownRef.value.contains(e.target)) {
    open.value = false
  }
}

onMounted(() => document.addEventListener('click', handleClickOutside))
onUnmounted(() => document.removeEventListener('click', handleClickOutside))
</script>
