<script setup lang="ts">
import { Head, Link } from "@inertiajs/vue3"
import type { Component } from "vue"
import Layout from "@/Layouts/Layout.vue"
import { Button } from '@/Components/ui/button'
import { Card } from '@/Components/ui/card'
import { Alert } from '@/Components/ui/alert'
import DarkModeToggle from '@/Components/DarkModeToggle.vue'
import { Clock, MapPin, User, Plus, Search, LogOut, CheckCircle, AlertCircle, Info, Settings } from '@lucide/vue'
import dayjs, { fmt } from "@/lib/datetime"
import { getSeatInfo } from "@/lib/bookingDisplay"
import type { Booking, Paginator } from "@/types/booking"

defineOptions({layout: Layout})

defineProps<{
    bookings: Paginator<Booking>
}>()

const formatDateTime = (dateTime?: string | null) => fmt(dateTime, 'MMM D, HH:mm')

interface BookingStatus {
  status: string
  color: string
  text: string
  icon: Component
}

const getBookingStatus = (booking: Booking): BookingStatus => {
  const now = dayjs()
  const eventStart = dayjs(booking.event?.starts_at)
  const reservationEnd = dayjs(booking.event?.reservation_ends_at)

  if (booking.picked_up_at) {
    return {
      status: 'picked_up',
      color: 'bg-purple-100 dark:bg-purple-950/25 text-purple-800 dark:text-purple-200 border-purple-200 dark:border-purple-900',
      text: 'Ticket Picked Up',
      icon: CheckCircle
    }
  }

  if (now.isAfter(eventStart)) {
    return {
      status: 'completed',
      color: 'bg-muted text-foreground border-border',
      text: 'Event Completed',
      icon: CheckCircle
    }
  }

  if (now.isAfter(reservationEnd)) {
    return {
      status: 'cancelled',
      color: 'bg-red-100 dark:bg-red-950/25 text-red-800 dark:text-red-200 border-red-200 dark:border-red-900',
      text: 'Cancelled',
      icon: AlertCircle
    }
  }

  return {
    status: 'active',
    color: 'bg-green-100 dark:bg-green-950/25 text-green-800 dark:text-green-200 border-green-200 dark:border-green-900',
    text: 'Active',
    icon: CheckCircle
  }
}
</script>

<template>
  <Head title="My Bookings" />

  <div class="min-h-screen bg-background">
    <!-- Header -->
    <div class="bg-card shadow-sm border-b">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between gap-3 h-16 lg:h-20">
          <h1 class="truncate text-xl lg:text-2xl font-semibold">My Reservations</h1>
          <div class="flex items-center gap-3">
            <DarkModeToggle />
            <!-- Admin button for admin users -->
            <Link v-if="$page.props.auth?.user?.is_admin" :href="route('admin.dashboard')" class="hidden lg:block">
              <Button variant="outline">
                <Settings class="h-4 w-4" />
                Switch to Admin
              </Button>
            </Link>
            <!-- Desktop: Add New Booking button -->
            <Link :href="route('events.index')" class="hidden lg:block">
              <Button>
                <Plus class="h-4 w-4" />
                Make New Booking
              </Button>
            </Link>
            <Button variant="outline" size="sm" as-child>
              <Link method="post" :href="route('auth.logout')" aria-label="Logout">
                <LogOut class="h-4 w-4" />
                <span class="hidden sm:inline">Logout</span>
              </Link>
            </Button>
          </div>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 lg:py-8 pb-24 lg:pb-8">
      <!-- Instructions -->
      <Alert variant="info" class="mb-6 lg:mb-8">
        <Info class="h-4 w-4" />
        <div class="text-blue-800 dark:text-blue-200">
          Click any booking to view details or cancel
        </div>
      </Alert>

      <!-- PAT Pickup Warning -->
      <Alert
        v-if="bookings.data && bookings.data.some(booking => !booking.picked_up_at && booking.event?.reservation_ends_at && dayjs().isBefore(dayjs(booking.event.reservation_ends_at)))"
        variant="warning"
        class="mb-6"
      >
        <AlertCircle class="h-4 w-4" />
        <div>
          <div class="font-medium">⚠️ Urgent: PAT Pickup Required</div>
          <div class="text-sm mt-1">
            <strong>You have reservations that require Priority Access Ticket (PAT) pickup at the Infodesk before their deadlines.</strong>
          </div>
          <div class="text-sm mt-2">
            Reservations without PAT pickup before the deadline will become invalid and be cancelled. Click on your reservations below to see specific deadlines.
          </div>
        </div>
      </Alert>

      <!-- Bookings List -->
      <div v-if="bookings.data && bookings.data.length" class="space-y-4 lg:grid lg:grid-cols-2 xl:grid-cols-3 lg:gap-6 lg:space-y-0">
        <Link
          v-for="booking in bookings.data"
          :key="booking.id"
          :href="route('bookings.show', {booking: booking.id, event: booking.event?.id})"
          class="block"
        >
          <Card class="p-4 lg:p-6 hover:shadow-md lg:hover:shadow-lg transition-shadow cursor-pointer h-full">
            <div class="flex items-start justify-between lg:flex-col lg:space-y-4">
              <div class="flex-1 min-w-0 lg:w-full">
                <!-- The badge drops below the title once the title would get narrower than 10rem. -->
                <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-2 mb-3">
                  <h3 class="flex-1 basis-40 min-w-0 break-words text-lg lg:text-xl font-semibold text-foreground lg:mb-2">{{ booking.event?.name }}</h3>
                  <span
                    :class="[
                      'inline-flex items-center gap-1 whitespace-nowrap px-2.5 py-0.5 rounded-full text-xs font-medium border lg:w-fit',
                      getBookingStatus(booking).color
                    ]"
                  >
                    <component :is="getBookingStatus(booking).icon" class="h-3 w-3" />
                    {{ getBookingStatus(booking).text }}
                  </span>
                </div>

                <div class="space-y-2 lg:space-y-3 text-sm lg:text-base text-muted-foreground mb-3 lg:mb-4">
                  <div class="flex items-center">
                    <Clock class="h-4 w-4 mr-2 flex-shrink-0" />
                    <span>{{ formatDateTime(booking.event?.starts_at) }}</span>
                  </div>
                  <div class="flex items-center">
                    <MapPin class="h-4 w-4 mr-2 flex-shrink-0" />
                    <span>{{ booking.event?.room?.name }}</span>
                  </div>
                  <div class="flex items-center">
                    <User class="h-4 w-4 mr-2 flex-shrink-0" />
                    <span>{{ booking.name }}</span>
                  </div>
                </div>

                <div class="text-sm lg:text-base text-muted-foreground lg:pt-4 lg:border-t">
                  <div><strong>Seat:</strong> {{ getSeatInfo(booking) }}</div>
                  <div v-if="booking.booking_code" class="mt-1">
                    <strong>Booking Code:</strong>
                    <span class="font-mono bg-muted px-2 py-0.5 rounded text-foreground ml-1">{{ booking.booking_code }}</span>
                  </div>
                </div>

                <!-- PAT Pickup Warning for individual booking -->
                <div
                  v-if="!booking.picked_up_at && booking.event?.reservation_ends_at && dayjs().isBefore(dayjs(booking.event.reservation_ends_at))"
                  class="mt-3 p-2 rounded-md border border-amber-500/35 bg-amber-500/15 text-amber-700 dark:text-amber-300"
                >
                  <div class="flex items-center">
                    <AlertCircle class="h-3 w-3 mr-1 flex-shrink-0" />
                    <span class="text-xs font-medium">PAT pickup required</span>
                  </div>
                  <div class="text-xs mt-1">
                    Deadline: {{ formatDateTime(booking.event?.reservation_ends_at) }}
                  </div>
                </div>
              </div>
            </div>
          </Card>
        </Link>
      </div>

      <!-- Pagination -->
      <div v-if="bookings.data && bookings.data.length && (bookings.prev_page_url || bookings.next_page_url)" class="mt-8 flex justify-center">
        <nav class="flex space-x-2">
          <Link v-if="bookings.prev_page_url" :href="bookings.prev_page_url" class="px-3 py-2 text-sm bg-card border border-border rounded-md hover:bg-accent">
            Previous
          </Link>
          <span class="px-3 py-2 text-sm text-muted-foreground">
            Page {{ bookings.current_page }} of {{ bookings.last_page }}
          </span>
          <Link v-if="bookings.next_page_url" :href="bookings.next_page_url" class="px-3 py-2 text-sm bg-card border border-border rounded-md hover:bg-accent">
            Next
          </Link>
        </nav>
      </div>

      <!-- Empty State -->
      <div v-else-if="!bookings.data || bookings.data.length === 0" class="text-center py-16 lg:py-24">
        <div class="flex flex-col items-center">
          <Search class="h-16 w-16 lg:h-24 lg:w-24 text-muted-foreground mb-4 lg:mb-6" />
          <h3 class="text-lg lg:text-xl font-medium text-foreground mb-2">No reservations yet</h3>
          <p class="text-muted-foreground max-w-sm lg:max-w-md mx-auto mb-6 lg:text-lg">
            You haven't made any reservations yet. Click the button below to book your first seat!
          </p>
          <Link :href="route('events.index')" class="hidden lg:block">
            <Button size="lg">
              <Plus class="h-4 w-4" />
              Make New Booking
            </Button>
          </Link>
        </div>
      </div>
    </div>

    <!-- Fixed Bottom Action (Mobile Only) -->
    <div class="fixed bottom-0 left-0 right-0 bg-card border-t shadow-lg lg:hidden">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
        <Button size="lg" class="w-full" as-child>
          <Link :href="route('events.index')">
            <Plus class="h-4 w-4" />
            New Booking
          </Link>
        </Button>
      </div>
    </div>
  </div>
</template>

<style scoped>
/* Additional styles can be added here if needed */
</style>
