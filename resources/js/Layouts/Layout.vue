<script setup>
import { ref } from 'vue'
import AppFooter from '@/Components/AppFooter.vue'
import ToastProvider from '@/Components/ToastProvider.vue'

// Responsive viewport configuration
const viewportMeta = ref({
  width: 'device-width',
  initialScale: 1,
  maximumScale: 1,
  userScalable: 'no'
})
</script>

<template>
  <div class="layout-container bg-background text-foreground">
    <slot></slot>
    <AppFooter class="pb-24 lg:pb-4" />
    <ToastProvider />
  </div>
</template>

<style scoped>
.layout-container {
  width: 100%;
  min-height: 100vh;
  min-height: 100dvh;
  font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
}
</style>
