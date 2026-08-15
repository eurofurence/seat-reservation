<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card'
import { Alert, AlertDescription } from '@/Components/ui/alert'
import { InfoIcon, CheckCircle2 } from '@lucide/vue'
import { Button } from '@/Components/ui/button'
import { Link } from '@inertiajs/vue3'
import { fmt } from '@/lib/datetime'
import DarkModeToggle from '@/Components/DarkModeToggle.vue'

interface Props {
    event: {
        id: number
        name: string
        reservation_ends_at: string
    }
    bookingCode: string
    bookings: Array<{
        id: number
        name: string
        seat: {
            label: string
            row: string
            block: string
        }
    }>
}

const props = defineProps<Props>()
</script>

<template>
    <Head title="Booking Confirmed" />

    <div class="min-h-screen bg-background py-12">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <div class="mb-4 flex justify-end">
                <DarkModeToggle />
            </div>
            <Card>
                <CardHeader class="text-center">
                    <CheckCircle2 class="mx-auto h-16 w-16 text-green-500 dark:text-green-400 mb-4" />
                    <CardTitle class="text-2xl">Booking Confirmed!</CardTitle>
                </CardHeader>
                <CardContent class="space-y-6">
                    <!-- Booking Code Display -->
                    <div class="bg-muted border border-border p-8 rounded-lg text-center">
                        <p class="text-sm uppercase tracking-wider mb-2 text-muted-foreground">Your Booking Code</p>
                        <p class="text-6xl font-bold font-mono text-foreground">{{ bookingCode }}</p>
                    </div>

                    <!-- Important Information -->
                    <Alert variant="warning">
                        <InfoIcon class="h-5 w-5" />
                        <AlertDescription>
                            <strong class="block mb-2">Important: Ticket Collection Required</strong>
                            Please come to the Infodesk before <strong>{{ fmt(event.reservation_ends_at, 'MMM D, YYYY HH:mm') }}</strong>
                            to exchange this booking code for your Priority Access Ticket.
                            <br><br>
                            <span class="font-semibold">
                                If you do not collect your ticket by the reservation deadline,
                                your booking will be automatically cancelled!
                            </span>
                        </AlertDescription>
                    </Alert>

                    <!-- Event Details -->
                    <div class="border rounded-lg p-4">
                        <h3 class="font-semibold mb-3">Event: {{ event.name }}</h3>
                        <div class="space-y-2">
                            <p class="text-sm text-muted-foreground">Reserved Seats:</p>
                            <ul class="space-y-1">
                                <li v-for="booking in bookings" :key="booking.id" class="text-sm">
                                    • {{ booking.name }} - Block {{ booking.seat.block }}, Row {{ booking.seat.row }}, Seat {{ booking.seat.label }}
                                </li>
                            </ul>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="flex justify-center pt-4">
                        <Link href="/bookings">
                            <Button as="span">View My Bookings</Button>
                        </Link>
                    </div>
                </CardContent>
            </Card>
        </div>
    </div>
</template>

<style scoped>
@media print {
    .min-h-screen {
        min-height: auto;
    }
    button {
        display: none;
    }
}
</style>
