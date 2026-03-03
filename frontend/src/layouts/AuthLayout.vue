<template>
  <div class="min-h-screen flex items-center justify-center bg-gray-50 py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8">
      <!-- Logo / Branding -->
      <div class="text-center">
        <h1 class="text-3xl font-bold text-primary-600">SaaS App</h1>
        <p class="mt-2 text-sm text-gray-500">Manage your workspace with ease</p>
      </div>

      <router-view />
    </div>
  </div>
</template>
