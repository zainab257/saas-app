import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '../lib/axios'

export const useOrganizationStore = defineStore('organization', () => {
  const organizations = ref([])
  const current = ref(null)
  const members = ref([])
  const loading = ref(false)

  const currentId = computed(() => current.value?.id)

  async function fetchOrganizations() {
    loading.value = true
    try {
      const { data } = await api.get('/organizations')
      organizations.value = data.organizations
      // Auto-select first org if none selected
      if (!current.value && organizations.value.length) {
        current.value = organizations.value[0]
      }
    } finally {
      loading.value = false
    }
  }

  async function selectOrganization(org) {
    current.value = org
    localStorage.setItem('current_org_id', org.id)
  }

  async function createOrganization(form) {
    const { data } = await api.post('/organizations', form)
    organizations.value.push(data.organization)
    current.value = data.organization
    return data.organization
  }

  async function updateOrganization(form) {
    const { data } = await api.put(`/organizations/${current.value.id}`, form)
    current.value = data.organization
    const idx = organizations.value.findIndex(o => o.id === data.organization.id)
    if (idx !== -1) organizations.value[idx] = data.organization
  }

  async function fetchMembers() {
    if (!current.value) return
    const { data } = await api.get(`/organizations/${current.value.id}/members`)
    members.value = data.members
  }

  async function inviteMember(form) {
    const { data } = await api.post(`/organizations/${current.value.id}/members`, form)
    await fetchMembers()
    return data
  }

  async function removeMember(userId) {
    await api.delete(`/organizations/${current.value.id}/members/${userId}`)
    members.value = members.value.filter(m => m.id !== userId)
  }

  return {
    organizations,
    current,
    currentId,
    members,
    loading,
    fetchOrganizations,
    selectOrganization,
    createOrganization,
    updateOrganization,
    fetchMembers,
    inviteMember,
    removeMember,
  }
})
