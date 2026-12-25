<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class AdminController extends Controller
{
    public function dashboard()
    {
        $stats = array_map('intval', (array) DB::selectOne(
            'select (select count(*) from events) as totalEvents,
                (select count(*) from events where starts_at > ?) as upcomingEvents,
                (select count(*) from bookings) as totalBookings,
                (select count(*) from rooms) as totalRooms',
            [Carbon::now()],
        ));

        // Get recent bookings with event and seat information
        $recentBookings = Booking::join('events', 'bookings.event_id', '=', 'events.id')
            ->withSeatLabel('id', 'event_id', 'user_id', 'created_by_name', 'seat_id', 'name', 'booking_code', 'type', 'picked_up_at', 'created_at')
            ->addSelect('events.name as event_name')
            ->addSelect(['user_name' => User::select('name')->whereColumn('users.id', 'bookings.user_id')])
            ->latest('bookings.created_at')
            ->take(10)
            ->get();

        return Inertia::render('Admin/Dashboard', [
            'stats' => $stats,
            'recentBookings' => $recentBookings,
        ]);
    }

    public function lookupBookingCode(Request $request)
    {
        $request->validate([
            'booking_code' => 'required|string|size:3',
        ]);

        $bookingCode = strtoupper($request->booking_code);

        // Find the first booking with this code to get the event
        $booking = Booking::where('booking_code', $bookingCode)
            ->with('event')
            ->first();

        if (! $booking) {
            return back()->withErrors([
                'booking_code' => 'No booking found with this code.',
            ]);
        }

        // Redirect to the event page with the booking code as a filter
        return redirect()->route('admin.events.show', [
            'event' => $booking->event_id,
            'bookingcode' => $bookingCode,
        ]);
    }
}
