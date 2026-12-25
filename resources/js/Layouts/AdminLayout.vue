<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { Calendar, Home, MapPin, Menu, X, ChevronRight, ArrowLeft } from '@lucide/vue'
import dayjs, { fmt } from '@/lib/datetime'
import { Button } from '@/Components/ui/button'
import AppFooter from '@/Components/AppFooter.vue'
import ToastProvider from '@/Components/ToastProvider.vue'
import DarkModeToggle from '@/Components/DarkModeToggle.vue'
import { cn } from '@/lib/utils.ts'

const props = defineProps({
  title: {
    type: String,
    default: 'Admin Dashboard'
  },
  breadcrumbs: {
    type: Array,
    default: () => []
  }
})

const page = usePage()

const sidebarOpen = ref(false)

const upcomingEvents = computed(() => {
  const events = page.props.events || []
  const now = dayjs()
  return events
    .filter(event => dayjs(event.starts_at).isAfter(now))
    .sort((a, b) => dayjs(a.starts_at).diff(dayjs(b.starts_at)))
    .slice(0, 10)
})

const navigateTo = (route) => {
  router.visit(route)
  sidebarOpen.value = false
}


</script>

<template>
  <div class="min-h-screen bg-background text-foreground">
    <!-- Mobile sidebar toggle -->
    <!-- Centered in the h-24 header; the header keeps pl-16 free for it. -->
    <div class="lg:hidden fixed top-[30px] left-4 z-50">
      <Button
        @click="sidebarOpen = !sidebarOpen"
        size="icon"
        variant="outline"
      >
        <Menu v-if="!sidebarOpen" class="h-4 w-4" />
        <X v-else class="h-4 w-4" />
      </Button>
    </div>

    <!-- Sidebar -->
    <aside
      :class="cn(
        'fixed inset-y-0 left-0 z-40 w-64 bg-card border-r border-border transform transition-transform duration-200 ease-in-out',
        sidebarOpen ? 'translate-x-0' : '-translate-x-full',
        'lg:translate-x-0'
      )"
    >
      <div class="flex flex-col h-full">
        <!-- Logo -->
        <div class="px-6 py-4 border-b border-border">
          <h1 class="text-xl font-bold text-foreground">Seating Reservation</h1>
          <p class="text-xs text-muted-foreground mt-1">Admin</p>
        </div>

        <!-- Navigation -->
        <nav class="flex-1 px-4 py-4 space-y-2 overflow-y-auto">
          <button
            @click="navigateTo('/admin')"
            class="w-full flex items-center px-3 py-2 text-sm font-medium rounded-md hover:bg-accent hover:text-accent-foreground text-foreground"
          >
            <Home class="mr-3 h-4 w-4" />
            Dashboard
          </button>

          <button
            @click="navigateTo('/admin/events')"
            class="w-full flex items-center px-3 py-2 text-sm font-medium rounded-md hover:bg-accent hover:text-accent-foreground text-foreground"
          >
            <Calendar class="mr-3 h-4 w-4" />
            Events
          </button>

          <button
            @click="navigateTo('/admin/rooms')"
            class="w-full flex items-center px-3 py-2 text-sm font-medium rounded-md hover:bg-accent hover:text-accent-foreground text-foreground"
          >
            <MapPin class="mr-3 h-4 w-4" />
            Rooms
          </button>

          <!-- Upcoming Events Section -->
          <div class="pt-4">
            <h3 class="px-3 text-xs font-semibold text-muted-foreground uppercase tracking-wider">
              Upcoming Events
            </h3>
            <div class="mt-2 space-y-1">
              <div v-if="upcomingEvents.length === 0" class="px-3 py-2 text-sm text-muted-foreground">
                No upcoming events
              </div>
              <button
                v-for="event in upcomingEvents"
                :key="event.id"
                @click="navigateTo(`/admin/events/${event.id}`)"
                class="w-full flex items-start px-3 py-2 text-sm rounded-md hover:bg-accent hover:text-accent-foreground text-foreground"
              >
                <Calendar class="mr-3 h-4 w-4 mt-0.5 flex-shrink-0" />
                <div class="text-left">
                  <div class="font-medium">{{ event.name }}</div>
                  <div class="text-xs text-muted-foreground">
                    {{ fmt(event.starts_at, 'MMM D, YYYY HH:mm') }}
                  </div>
                </div>
              </button>
            </div>
          </div>
        </nav>
      </div>
    </aside>

    <!-- Main content -->
    <main
      :class="cn(
        'transition-all duration-200 ease-in-out',
        'lg:ml-64'
      )"
    >
      <!-- Header Bar with Title and Breadcrumbs -->
      <div class="sticky top-0 z-20 bg-card border-b border-border pl-16 pr-4 lg:px-8 h-24 flex items-center justify-between gap-3">
        <div class="min-w-0 flex flex-col space-y-2">
          <!-- Breadcrumbs -->
          <nav v-if="breadcrumbs.length > 0" class="hidden sm:flex items-center space-x-2 text-sm text-muted-foreground">
            <a href="/admin" class="hover:text-foreground">Admin</a>
            <template v-for="(breadcrumb, index) in breadcrumbs" :key="index">
              <ChevronRight class="h-4 w-4" />
              <a
                v-if="breadcrumb.url && index < breadcrumbs.length - 1"
                :href="breadcrumb.url"
                class="hover:text-foreground"
              >
                {{ breadcrumb.title }}
              </a>
              <span v-else class="text-foreground font-medium">
                {{ breadcrumb.title }}
              </span>
            </template>
          </nav>

          <!-- Page Title -->
          <h1 class="truncate text-xl lg:text-2xl font-bold text-foreground">{{ title }}</h1>
        </div>

        <!-- Action buttons and header content -->
        <div class="flex items-center gap-3">
          <DarkModeToggle />

          <Button
            @click="navigateTo('/')"
            variant="outline"
            aria-label="Back to User Portal"
            class="max-md:size-9 max-md:px-0"
          >
            <ArrowLeft class="h-4 w-4" />
            <span class="hidden md:inline">Back to User Portal</span>
          </Button>
          
          <!-- Slot for additional header content -->
          <div>
            <slot name="header" />
          </div>
        </div>
      </div>

      <!-- Main Content -->
      <div class="p-4 lg:p-8">
        <slot />
      </div>
    </main>
    <AppFooter class="lg:ml-64" />

    <!-- Mobile sidebar overlay -->
    <div
      v-if="sidebarOpen"
      @click="sidebarOpen = false"
      class="fixed inset-0 bg-black/50 z-30 lg:hidden"
    />
    
    <!-- Toast Notifications -->
    <ToastProvider />
  </div>
</template>
