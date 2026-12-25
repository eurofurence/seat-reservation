<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TogglePickupController extends Controller
{
    public function __invoke(Request $request, $id)
    {
        $request->validate([
            'booking_id' => 'required|integer',
            'picked_up' => 'required|boolean',
        ]);

        // A validation error, so the page's onError reverts the checkbox.
        $booking = Booking::where('id', $request->booking_id)
            ->where('event_id', $id)
            ->first() ?? throw ValidationException::withMessages(['booking_id' => 'This booking does not belong to this event.']);

        $booking->picked_up_at = $request->picked_up ? now() : null;
        $booking->save();

        return back()->with(
            'success',
            $request->picked_up ? 'Marked as picked up' : 'Marked as not picked up'
        );
    }
}
