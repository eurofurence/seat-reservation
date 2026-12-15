<script setup>
import { Head, Link } from '@inertiajs/vue3'
import { computed } from 'vue'
import Layout from "@/Layouts/Layout.vue"
import { Button } from '@/Components/ui/button'
import { Card } from '@/Components/ui/card'
import { Alert } from '@/Components/ui/alert'
import { ArrowLeft, Volume2, Calendar, MapPin, Clock, Users, Search } from '@lucide/vue'
import { fmt } from "@/lib/datetime"
import TimezoneNote from "@/Components/TimezoneNote.vue"
import DarkModeToggle from "@/Components/DarkModeToggle.vue"

defineOptions({layout: Layout})

const props = defineProps({
    events: Array
})

const openEvents = computed(() => props.events.filter(event => event.is_booking_open))
const upcomingEvents = computed(() => props.events.filter(event => !event.is_booking_open))

const getTicketBadgeText = (event) => {
  if (event.is_booking_open) return `${event.tickets_left} tickets left`
  return event.booking_starts_at
    ? `Opens ${formatDateTime(event.booking_starts_at)}`
    : getTicketAvailabilityStatus(event).text
}

const getTicketAvailabilityStatus = (event) => {
  if (!event.is_booking_open) return { color: 'bg-blue-100 dark:bg-blue-950/25 text-blue-800 dark:text-blue-200 border-blue-200 dark:border-blue-900', text: 'Not Yet Open' }
  if (event.tickets_left === 0) return { color: 'bg-red-100 dark:bg-red-950/25 text-red-800 dark:text-red-200 border-red-200 dark:border-red-900', text: 'Sold Out' }
  if (event.tickets_left < 10) return { color: 'bg-orange-100 dark:bg-orange-950/25 text-orange-800 dark:text-orange-200 border-orange-200 dark:border-orange-900', text: 'Few Left' }
  return { color: 'bg-green-100 dark:bg-green-950/25 text-green-800 dark:text-green-200 border-green-200 dark:border-green-900', text: 'Available' }
}

const formatDateTime = (dateTime) => {
  return fmt(dateTime, 'MMM D, YYYY - HH:mm')
}

function goBack() {
  window.location.href = route('dashboard')
}
</script>

<template>
  <Head title="Events" />

  <div class="min-h-screen bg-background">
    <!-- Header -->
    <div class="bg-card shadow-sm border-b">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between gap-3 h-16 lg:h-20">
          <div class="min-w-0 flex items-center">
            <button
              @click="goBack"
              class="mr-4 p-2 hover:bg-accent rounded-md transition-colors lg:hidden"
            >
              <ArrowLeft class="h-5 w-5" />
            </button>
            <h1 class="truncate text-xl lg:text-2xl font-semibold">Select Event</h1>
          </div>
          <div class="flex items-center gap-3">
            <DarkModeToggle />
            <!-- Desktop Navigation -->
            <Button variant="outline" @click="goBack" class="hidden lg:flex">
              <ArrowLeft class="h-4 w-4" />
              Back to Dashboard
            </Button>
          </div>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 lg:py-8">
      <!-- Page Description -->
      <Alert variant="info" class="mb-6 lg:mb-8">
        <Volume2 class="h-4 w-4" />
        <div class="text-blue-800 dark:text-blue-200">
          Select an event to book your seats
        </div>
      </Alert>

      <!-- Events List -->
      <template v-if="events.length">
        <TimezoneNote class="mb-6 lg:mb-8" />
        <div
          v-for="(group, index) in [openEvents, upcomingEvents]"
          :key="index"
        >
          <!-- Separator before the upcoming (not open yet) group -->
          <div
            v-if="index === 1 && group.length"
            class="flex items-center gap-4 mb-6 lg:mb-8"
            :class="{ 'mt-10 lg:mt-12': openEvents.length }"
          >
            <div class="flex-1 h-px bg-muted"></div>
            <span class="text-sm font-medium text-muted-foreground text-center">
              Not open yet
            </span>
            <div class="flex-1 h-px bg-muted"></div>
          </div>

          <div v-if="group.length" class="space-y-4 lg:grid lg:grid-cols-2 xl:grid-cols-3 lg:gap-6 lg:space-y-0">
            <Link
              v-for="event in group"
              :key="event.id"
              :href="route('bookings.create', {event: event.id})"
              class="block"
            >
              <Card
                class="p-4 lg:p-6 hover:shadow-md lg:hover:shadow-lg transition-shadow cursor-pointer h-full"
                :class="{ 'opacity-75': !event.is_booking_open }"
              >
                <div class="flex flex-col space-y-4">
                  <div class="flex-1 min-w-0 w-full">
                    <h3 class="text-lg lg:text-xl font-semibold text-foreground mb-2 lg:mb-3">{{ event.name }}</h3>

                    <div class="space-y-2 lg:space-y-3 text-sm lg:text-base text-muted-foreground">
                      <div class="flex items-center">
                        <MapPin class="h-4 w-4 mr-2 flex-shrink-0" />
                        <span>{{ event.room.name }}</span>
                      </div>
                      <div class="flex items-center">
                        <Clock class="h-4 w-4 mr-2 flex-shrink-0" />
                        <span>{{ formatDateTime(event.starts_at) }}</span>
                      </div>
                      <div class="flex items-center">
                        <Calendar class="h-4 w-4 mr-2 flex-shrink-0" />
                        <span class="text-xs lg:text-sm">Booking Deadline: {{ event.reservation_ends_at ? formatDateTime(event.reservation_ends_at) : 'No deadline' }}</span>
                      </div>
                    </div>
                  </div>

                  <div class="flex flex-col items-start space-y-2 w-full pt-4 border-t">
                    <span
                      :class="[
                        'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border w-full justify-center',
                        getTicketAvailabilityStatus(event).color
                      ]"
                    >
                      <Users class="h-3 w-3 mr-1" />
                      {{ getTicketBadgeText(event) }}
                    </span>

                    <span class="text-xs text-muted-foreground w-full text-center">
                      {{ getTicketAvailabilityStatus(event).text }}
                    </span>
                  </div>
                </div>
              </Card>
            </Link>
          </div>
        </div>
      </template>

      <!-- Empty State -->
      <div v-else class="text-center py-16 lg:py-24">
        <div class="flex flex-col items-center">
          <Search class="h-16 w-16 lg:h-24 lg:w-24 text-muted-foreground mb-4 lg:mb-6" />
          <h3 class="text-lg lg:text-xl font-medium text-foreground mb-2">No events available</h3>
          <p class="text-muted-foreground max-w-sm lg:max-w-md mx-auto lg:text-lg">
            There are currently no events available for booking. Please check back later.
          </p>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
/* Additional styles can be added here if needed */
</style>
