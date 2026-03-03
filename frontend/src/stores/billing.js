import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '../lib/axios'
import { useOrganizationStore } from './organization'

export const useBillingStore = defineStore('billing', () => {
  const plans = ref([])
  const status = ref(null)
  const loading = ref(false)

  function orgUrl(path) {
    const orgStore = useOrganizationStore()
    return `/organizations/${orgStore.currentId}/billing${path}`
  }

  async function fetchPlans() {
    const { data } = await api.get('/plans')
    plans.value = data.plans
  }

  async function fetchStatus() {
    loading.value = true
    try {
      const { data } = await api.get(orgUrl('/status'))
      status.value = data
    } finally {
      loading.value = false
    }
  }

  async function subscribe(priceId) {
    const { data } = await api.post(orgUrl('/subscribe'), { price_id: priceId })
    // Redirect to Stripe Checkout
    window.location.href = data.checkout_url
  }

  async function swapPlan(priceId) {
    const { data } = await api.post(orgUrl('/swap'), { price_id: priceId })
    await fetchStatus()
    return data
  }

  async function cancelSubscription() {
    await api.post(orgUrl('/cancel'))
    await fetchStatus()
  }

  async function resumeSubscription() {
    await api.post(orgUrl('/resume'))
    await fetchStatus()
  }

  async function openBillingPortal() {
    const { data } = await api.get(orgUrl('/portal'))
    window.location.href = data.url
  }

  return {
    plans,
    status,
    loading,
    fetchPlans,
    fetchStatus,
    subscribe,
    swapPlan,
    cancelSubscription,
    resumeSubscription,
    openBillingPortal,
  }
})
