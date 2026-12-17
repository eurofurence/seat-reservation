<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Room;
use Inertia\Inertia;

class EventController extends Controller
{
    public function index()
    {
        // Load events with only essential data for the listing page.
        // Events are shown even before their booking window opens, so staff/users
        // can see what's planned; the seat picker itself blocks booking until open.
        $events = Event::with('room:id,name')
            ->where(function ($query) {
                $query->whereNull('reservation_ends_at')
                    ->orWhere('reservation_ends_at', '>', now());
            })
            ->where('starts_at', '>', now())
            ->select('id', 'room_id', 'name', 'starts_at', 'reservation_ends_at', 'booking_starts_at', 'tickets', 'max_tickets')
            ->withCount('bookings')
            ->orderBy('starts_at')
            ->get();

        $roomSeats = Room::seatCounts($events->pluck('room_id')->all());

        // tickets_left isn't a database column, so compute and attach it per-instance
        // here to include it in the response.
        $events->each(function ($event) use ($roomSeats) {
            $event->is_booking_open = $event->isBookingOpen();
            $event->tickets_left = $event->calculateTicketsLeft($roomSeats[$event->room_id] ?? 0);
        });

        return Inertia::render('Event/IndexEvent', [
            'events' => $events,
        ]);
    }
}
