<script setup lang="ts">
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'

const version = import.meta.env.VITE_APP_VERSION || 'development'

const page = usePage()
const stats = computed(() => page.props.pageStats)
</script>

<template>
  <footer class="px-4 py-4 text-center text-sm text-gray-500">
    <span>Version {{ version }}</span>
    <span aria-hidden="true"> · </span>
    <a
      href="https://github.com/eurofurence/seat-reservation"
      class="underline hover:text-gray-700"
    >GitHub</a>
    <p v-if="stats" class="mt-1 text-xs">
      Rendered in {{ stats.ms }} ms
      · {{ stats.queries }} {{ stats.queries === 1 ? 'query' : 'queries' }}
      · {{ stats.sql_percent }}% SQL
    </p>
  </footer>
</template>
