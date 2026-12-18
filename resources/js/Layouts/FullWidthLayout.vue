<script setup>
// Full width layout for components that need the entire viewport
import AppFooter from '@/Components/AppFooter.vue'
import ToastProvider from '@/Components/ToastProvider.vue'
</script>

<template>
  <div class="fullwidth-container">
    <div class="fullwidth-viewport">
      <slot></slot>
    </div>
    <AppFooter class="pb-24 lg:pb-4" />
    <ToastProvider />
  </div>
</template>

<style scoped>
.fullwidth-container {
  width: 100%;
  min-height: 100vh;
  min-height: 100dvh;
  background-color: var(--background);
  font-family: -apple-system, BlinkMacSystemFont, 'Helvetica Neue', Helvetica, Segoe UI, Arial, Roboto, 'PingFang SC', 'miui', 'Hiragino Sans GB', 'Microsoft Yahei', sans-serif;
}

.fullwidth-viewport {
  width: 100%;
  background-color: var(--card);
  min-height: 100vh;
  min-height: 100dvh;
  position: relative;
}
</style>
