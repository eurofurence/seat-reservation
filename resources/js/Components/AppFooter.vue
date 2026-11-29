<script setup lang="ts">
const version = import.meta.env.VITE_APP_VERSION || 'development'
</script>

<template>
  <footer class="px-4 py-4 text-center text-sm text-gray-500">
    <span>Version {{ version }}</span>
    <span aria-hidden="true"> · </span>
    <a
      href="https://github.com/eurofurence/seat-reservation"
      class="underline hover:text-gray-700"
    >GitHub</a>
  </footer>
</template>
