import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '../lib/axios'
import { useOrganizationStore } from './organization'

export const useProjectStore = defineStore('project', () => {
  const projects = ref([])
  const pagination = ref({})
  const loading = ref(false)

  function orgUrl(path = '') {
    const orgStore = useOrganizationStore()
    return `/organizations/${orgStore.currentId}/projects${path}`
  }

  async function fetchProjects(params = {}) {
    loading.value = true
    try {
      const { data } = await api.get(orgUrl(), { params })
      projects.value = data.data
      pagination.value = {
        current_page: data.current_page,
        last_page: data.last_page,
        total: data.total,
      }
    } finally {
      loading.value = false
    }
  }

  async function createProject(form) {
    const { data } = await api.post(orgUrl(), form)
    projects.value.unshift(data.project)
    return data.project
  }

  async function updateProject(id, form) {
    const { data } = await api.put(orgUrl(`/${id}`), form)
    const idx = projects.value.findIndex(p => p.id === id)
    if (idx !== -1) projects.value[idx] = data.project
    return data.project
  }

  async function deleteProject(id) {
    await api.delete(orgUrl(`/${id}`))
    projects.value = projects.value.filter(p => p.id !== id)
  }

  return {
    projects,
    pagination,
    loading,
    fetchProjects,
    createProject,
    updateProject,
    deleteProject,
  }
})
