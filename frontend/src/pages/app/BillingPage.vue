<template>
  <div>
    <h1 class="text-2xl font-bold text-gray-900">Billing & Subscription</h1>

    <!-- Success/Cancel Banners from Stripe redirect -->
    <AlertBanner
      v-if="$route.query.success"
      message="Subscription activated successfully!"
      type="success"
      class="mt-4"
    />
    <AlertBanner
      v-if="$route.query.cancelled"
      message="Checkout was cancelled."
      type="warning"
      class="mt-4"
    />

    <!-- Current Plan Status -->
    <div class="mt-6 card">
      <h2 class="text-lg font-semibold">Current Plan</h2>
      <div v-if="billingStore.loading" class="mt-2 text-gray-400">Loading...</div>
      <div v-else class="mt-2">
        <p class="text-3xl font-bold capitalize">{{ billingStore.status?.plan || 'Free' }}</p>
        <p v-if="billingStore.status?.on_trial" class="text-sm text-yellow-600 mt-1">
          Trial ends {{ billingStore.status.trial_ends_at }}
        </p>
        <p v-if="billingStore.status?.cancelled" class="text-sm text-red-600 mt-1">
          Cancels at period end ({{ billingStore.status.ends_at }})
        </p>

        <div class="mt-4 flex space-x-3">
          <button
            v-if="billingStore.status?.cancelled"
            @click="billingStore.resumeSubscription()"
            class="btn-primary"
          >
            Resume Subscription
          </button>
          <button
            v-if="billingStore.status?.subscribed && !billingStore.status?.cancelled"
            @click="billingStore.cancelSubscription()"
            class="btn-danger"
          >
            Cancel Subscription
          </button>
          <button
            v-if="billingStore.status?.subscribed"
            @click="billingStore.openBillingPortal()"
            class="btn-secondary"
          >
            Manage Payment Method
          </button>
        </div>
      </div>
    </div>

    <!-- Plans Grid -->
    <div class="mt-8">
      <h2 class="text-lg font-semibold text-gray-900">Available Plans</h2>
      <div class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-6">
        <div
          v-for="plan in billingStore.plans"
          :key="plan.slug"
          class="card flex flex-col"
          :class="{ 'ring-2 ring-primary-500': billingStore.status?.plan === plan.slug }"
        >
          <h3 class="text-xl font-bold">{{ plan.name }}</h3>
          <p class="mt-2 text-3xl font-bold">${{ plan.monthly_price }}<span class="text-sm font-normal text-gray-500">/mo</span></p>
          <p class="text-sm text-gray-400">or ${{ plan.yearly_price }}/year</p>

          <ul class="mt-4 space-y-2 flex-1">
            <li v-for="feature in plan.features" :key="feature" class="flex items-center text-sm text-gray-600">
              <span class="mr-2 text-green-500">&#10003;</span>
              {{ feature }}
            </li>
          </ul>

          <div class="mt-6 space-y-2">
            <button
              v-if="billingStore.status?.plan !== plan.slug"
              @click="billingStore.subscribe(plan.monthly_price_id)"
              class="btn-primary w-full"
            >
              {{ billingStore.status?.subscribed ? 'Switch to ' + plan.name : 'Subscribe' }}
            </button>
            <p v-else class="text-center text-sm text-primary-600 font-medium py-2">Current Plan</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted } from 'vue'
import { useOrganizationStore } from '../../stores/organization'
import { useBillingStore } from '../../stores/billing'
import AlertBanner from '../../components/AlertBanner.vue'

const orgStore = useOrganizationStore()
const billingStore = useBillingStore()

onMounted(async () => {
  if (!orgStore.current) await orgStore.fetchOrganizations()
  await Promise.all([
    billingStore.fetchPlans(),
    billingStore.fetchStatus(),
  ])
})
</script>
