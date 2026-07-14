<?php

namespace Tests\Feature;

use App\Models\Block;
use App\Models\Booking;
use App\Models\Event;
use App\Models\Room;
use App\Models\Row;
use App\Models\Seat;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Verifies the controller -> Inertia page contract: each booking screen renders
 * the expected component with the prop shape the Vue pages depend on.
 */
class BookingUITest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Event $event;

    protected Collection $seats;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['is_admin' => false]);

        $room = Room::factory()->create();
        $block = Block::factory()->create(['room_id' => $room->id]);
        $row = Row::factory()->create(['block_id' => $block->id]);
        $this->seats = Seat::factory()->count(3)->create(['row_id' => $row->id]);

        $this->event = Event::factory()->create([
            'room_id' => $room->id,
            'starts_at' => Carbon::now()->addDays(7),
            'reservation_ends_at' => Carbon::now()->addHours(2),
            'max_tickets' => 100,
        ]);
    }

    #[Test]
    public function index_page_renders_with_the_users_bookings()
    {
        Booking::factory()->create([
            'user_id' => $this->user->id,
            'event_id' => $this->event->id,
            'seat_id' => $this->seats[0]->id,
            'booking_code' => 'B5',
        ]);

        $this->actingAs($this->user)
            ->get(route('bookings.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Booking/IndexBooking')
                ->has('bookings.data', 1)
                ->where('bookings.data.0.booking_code', 'B5')
            );
    }

    #[Test]
    public function create_page_renders_with_seat_map_and_limits()
    {
        $this->actingAs($this->user)
            ->get(route('bookings.create', $this->event))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Booking/CreateBooking')
                ->where('event.id', $this->event->id)
                ->has('room')
                ->has('blocks')
                ->has('bookedSeats')
                ->where('maxSeatsPerUser', 2)
                ->where('userBookedCount', 0)
            );
    }

    #[Test]
    public function validate_page_renders_with_the_selected_seats()
    {
        // The create route switches to the validation page when seats + validate
        // are present in the query string.
        $this->actingAs($this->user)
            ->get(route('bookings.create', ['event' => $this->event->id, 'seats' => [$this->seats[0]->id], 'validate' => 1]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Booking/ValidateBooking')
                ->where('event.id', $this->event->id)
                ->has('seats', 1)
                ->where('seatIds', [(string) $this->seats[0]->id])
            );
    }

    #[Test]
    public function show_page_renders_with_the_booking()
    {
        $booking = Booking::factory()->create([
            'user_id' => $this->user->id,
            'event_id' => $this->event->id,
            'seat_id' => $this->seats[0]->id,
            'booking_code' => 'C7',
        ]);

        $this->actingAs($this->user)
            ->get(route('bookings.show', [$this->event, $booking]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Booking/ShowBooking')
                ->where('booking.id', $booking->id)
                ->where('booking.booking_code', 'C7')
                ->has('event')
                ->has('blocks')
            );
    }

    #[Test]
    public function pages_render_a_booking_with_no_code()
    {
        // Admin manual bookings have no code; the index/show props must still
        // serialize cleanly with booking_code as null.
        $booking = Booking::factory()->create([
            'user_id' => $this->user->id,
            'event_id' => $this->event->id,
            'seat_id' => $this->seats[0]->id,
            'booking_code' => null,
        ]);

        $this->actingAs($this->user)
            ->get(route('bookings.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Booking/IndexBooking')
                ->where('bookings.data.0.booking_code', null)
            );

        $this->actingAs($this->user)
            ->get(route('bookings.show', [$this->event, $booking]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Booking/ShowBooking')
                ->where('booking.booking_code', null)
            );
    }

    #[Test]
    public function confirmed_page_renders_with_the_booking_code()
    {
        $booking = Booking::factory()->create([
            'user_id' => $this->user->id,
            'event_id' => $this->event->id,
            'seat_id' => $this->seats[0]->id,
            'booking_code' => 'ABC',
        ]);

        $this->actingAs($this->user)
            ->get(route('bookings.confirmed', [$this->event, 'ABC']))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Booking/BookingConfirmed')
                ->where('bookingCode', 'ABC')
                ->has('bookings', 1)
            );
    }
}
