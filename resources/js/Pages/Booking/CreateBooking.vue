<script setup>
import { Head, useForm, Link } from '@inertiajs/vue3'
import { ref, computed } from 'vue'
import FullWidthLayout from "@/Layouts/FullWidthLayout.vue"
import SeatLayout from "@/Components/SeatLayout.vue"
import { Button } from '@/Components/ui/button'
import { Card } from '@/Components/ui/card'
import { Alert } from '@/Components/ui/alert'
import { ArrowLeft, AlertCircle, Calendar, MapPin, Clock, ArrowRight, Settings } from '@lucide/vue'
import { fmt } from "@/lib/datetime"
import TimezoneNote from "@/Components/TimezoneNote.vue"
import DarkModeToggle from "@/Components/DarkModeToggle.vue"

defineOptions({layout: FullWidthLayout})

const props = defineProps({
    event: Object,
    room: Object,
    blocks: Array,
    stageBlocks: Array,
    markerBlocks: { type: Array, default: () => [] },
    bookedSeats: Array,
    selectedSeats: Array,
    maxSeatsPerUser: Number,
    userBookedCount: Number
})

// Convert selectedSeats from strings to numbers if needed
const selectedSeats = ref(
    props.selectedSeats ? props.selectedSeats.map(id => parseInt(id)) : []
)

const availableSeats = computed(() => {
    return props.maxSeatsPerUser - props.userBookedCount
})

const canProceed = computed(() => {
    return props.event.is_booking_open && selectedSeats.value.length > 0 && selectedSeats.value.length <= availableSeats.value
})

function handleSeatsChanged(seats) {
    selectedSeats.value = seats
}

function proceedToValidation() {
    if (canProceed.value) {
        const form = useForm({
            seats: selectedSeats.value,
            validate: true
        })

        form.get(route('bookings.create', { event: props.event.id }))
    }
}

function goBack() {
    window.location.href = route('events.index')
}
</script>

<template>
  <Head title="Select Seats" />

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
            <h1 class="truncate text-xl lg:text-2xl font-semibold" :title="event.name">{{ event.name }}</h1>
          </div>
          <div class="flex items-center gap-3">
            <DarkModeToggle />
            <!-- Admin button for admin users -->
            <Link v-if="$page.props.auth.user?.is_admin" :href="route('admin.dashboard')" class="hidden lg:block">
              <Button variant="outline" size="sm">
                <Settings class="h-4 w-4" />
                Switch to Admin
              </Button>
            </Link>
            <!-- Desktop: Back button -->
            <Button variant="outline" @click="goBack" class="hidden lg:flex">
              <ArrowLeft class="h-4 w-4" />
              Back to Events
            </Button>
          </div>
        </div>
      </div>
    </div>

    <!-- Booking Not Yet Open Banner -->
    <div v-if="!event.is_booking_open" class="bg-amber-50 dark:bg-amber-950/25 border-b border-amber-200 dark:border-amber-900">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3 flex items-center gap-2 text-amber-800 dark:text-amber-200">
        <AlertCircle class="h-5 w-5 flex-shrink-0" />
        <p class="text-sm lg:text-base font-medium">
          Booking is not open yet{{ event.booking_starts_at ? ` — opens ${fmt(event.booking_starts_at, 'MMM D, YYYY - HH:mm')}` : '' }}. You can browse the seating layout, but seats cannot be booked until then.
        </p>
      </div>
    </div>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-32 lg:py-8">
      <div class="lg:grid lg:grid-cols-12 lg:gap-8">
        <!-- Left Sidebar: Event Info & Instructions (Desktop) -->
        <div class="lg:col-span-4 xl:col-span-3 space-y-6 mb-6 lg:mb-0">
          <!-- Selection Status Alert -->
          <Alert
            :variant="selectedSeats.length === availableSeats ? 'destructive' : 'default'"
          >
            <AlertCircle class="h-4 w-4" />
            <div class="font-medium">
              {{ selectedSeats.length }} / {{ availableSeats }} seats selected
              <span v-if="userBookedCount > 0" class="text-sm text-muted-foreground block lg:inline">
                ({{ userBookedCount }} already booked)
              </span>
            </div>
          </Alert>

          <!-- Event Info -->
          <Card>
            <div class="p-4 lg:p-6 space-y-3">
              <h3 class="font-semibold text-lg mb-4 hidden lg:block">Event Details</h3>
              <div class="flex items-center text-sm lg:text-base">
                <Calendar class="h-4 w-4 mr-2 text-muted-foreground flex-shrink-0" />
                <span class="font-medium mr-2">Event:</span>
                <span class="break-words">{{ event.name }}</span>
              </div>
              <div class="flex items-center text-sm lg:text-base">
                <MapPin class="h-4 w-4 mr-2 text-muted-foreground flex-shrink-0" />
                <span class="font-medium mr-2">Room:</span>
                <span>{{ room?.name || 'No room assigned' }}</span>
              </div>
              <div class="flex items-center text-sm lg:text-base">
                <Clock class="h-4 w-4 mr-2 text-muted-foreground flex-shrink-0" />
                <span class="font-medium mr-2">Date & Time:</span>
                <span>{{ fmt(event.starts_at, 'MMM D, YYYY - HH:mm') }}</span>
              </div>
              <div v-if="!event.is_booking_open && event.booking_starts_at" class="flex items-center text-sm lg:text-base text-amber-600 dark:text-amber-400">
                <AlertCircle class="h-4 w-4 mr-2 flex-shrink-0" />
                <span class="font-medium mr-2">Booking Opens:</span>
                <span>{{ fmt(event.booking_starts_at, 'MMM D, YYYY - HH:mm') }}</span>
              </div>
              <TimezoneNote />
            </div>
          </Card>

          <!-- Instructions -->
          <Card class="hidden lg:block">
            <div class="p-4 lg:p-6">
              <h3 class="font-semibold mb-3 lg:text-lg">How to Select Seats</h3>
              <ul class="space-y-2 text-sm lg:text-base text-muted-foreground">
                <li class="flex items-start">
                  <span class="mr-2">•</span>
                  Click on available seats (green) to select them
                </li>
                <li class="flex items-start">
                  <span class="mr-2">•</span>
                  Click again to deselect
                </li>
                <li class="flex items-start">
                  <span class="mr-2">•</span>
                  You can select up to {{ availableSeats }} seats
                </li>
                <li class="flex items-start">
                  <span class="mr-2">•</span>
                  Red seats are already booked
                </li>
              </ul>
            </div>
          </Card>

          <!-- Desktop: Continue Button -->
          <div class="hidden lg:block">
            <Button
              size="lg"
              :disabled="!canProceed"
              @click="proceedToValidation"
              class="w-full"
            >
              Continue to Details
              <ArrowRight class="h-4 w-4" />
            </Button>
          </div>
        </div>


        <!-- Right Content: Seat Layout -->
        <div class="lg:col-span-8 xl:col-span-9">
          <Card class="mb-20 lg:mb-0">
            <div class="p-4 lg:p-6">
              <h3 class="font-semibold text-lg mb-4 hidden lg:block">Select Your Seats</h3>
              <div v-if="room && blocks" class="seat-layout-container">
                <SeatLayout
                  :event="event"
                  :room="room"
                  :blocks="blocks"
                  :stage-blocks="stageBlocks"
                  :marker-blocks="markerBlocks"
                  :selected-seats="selectedSeats"
                  :booked-seats="bookedSeats"
                  @seats-changed="handleSeatsChanged"
                />
              </div>
              <div v-else class="text-center py-8 text-muted-foreground">
                <AlertCircle class="h-12 w-12 mx-auto mb-2 text-muted-foreground" />
                <p>No seating layout available for this event.</p>
              </div>
            </div>
          </Card>
        </div>
      </div>
    </div>

    <!-- Fixed Bottom Action Bar (Mobile Only) -->
    <div class="fixed bottom-0 left-0 right-0 bg-card border-t shadow-lg lg:hidden">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
        <!-- Narrow phones: counter above a full-width button. Wider: one row. -->
        <div class="flex flex-col gap-2 xs:flex-row xs:items-center xs:justify-between xs:gap-3">
          <div class="truncate text-sm font-semibold xs:hidden">
            {{ selectedSeats.length }} / {{ availableSeats }} seat(s) selected
          </div>
          <div class="hidden xs:block text-sm leading-tight">
            <div class="font-semibold whitespace-nowrap">{{ selectedSeats.length }} seat(s) selected</div>
            <div class="text-muted-foreground whitespace-nowrap">Max: {{ availableSeats }}</div>
          </div>
          <Button
            size="lg"
            :disabled="!canProceed"
            @click="proceedToValidation"
            class="w-full xs:w-auto"
          >
            Continue to Details
            <ArrowRight class="h-4 w-4" />
          </Button>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
/* Add any additional styles if needed */
</style>
