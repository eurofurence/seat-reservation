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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BookingCodeGenerationTest extends TestCase
{
    use RefreshDatabase;

    protected $regularUser;

    protected $event;

    protected $seats;

    protected function setUp(): void
    {
        parent::setUp();

        $this->regularUser = User::factory()->create(['is_admin' => false]);

        // Create room structure
        $room = Room::factory()->create();
        $block = Block::factory()->create(['room_id' => $room->id]);
        $row = Row::factory()->create(['block_id' => $block->id]);
        $this->seats = Seat::factory()->count(10)->create(['row_id' => $row->id]);

        // Create event
        $this->event = Event::factory()->create([
            'room_id' => $room->id,
            'starts_at' => Carbon::now()->addDays(7),
            'reservation_ends_at' => Carbon::now()->addHours(2),
            'max_tickets' => 100,
        ]);
    }

    #[Test]
    public function multiple_seats_same_booking_get_same_booking_code()
    {
        $this->actingAs($this->regularUser)
            ->post(route('bookings.store', $this->event), [
                'seats' => [
                    ['seat_id' => $this->seats[0]->id, 'name' => 'John Doe', 'comment' => null],
                    ['seat_id' => $this->seats[1]->id, 'name' => 'Jane Doe', 'comment' => 'VIP'],
                ],
            ])->assertRedirect();

        $codes = Booking::where('user_id', $this->regularUser->id)->pluck('booking_code');

        $this->assertCount(2, $codes, 'Should create 2 bookings');
        $this->assertNotNull($codes[0], 'Booking code should be generated');
        $this->assertCount(1, $codes->unique(), 'Both seats should share the same booking code');
    }

    #[Test]
    public function booking_code_is_returned_in_index_controller()
    {
        Booking::factory()->create([
            'user_id' => $this->regularUser->id,
            'event_id' => $this->event->id,
            'seat_id' => $this->seats[0]->id,
            'booking_code' => 'B5',
        ]);

        $response = $this->actingAs($this->regularUser)
            ->get(route('bookings.index'));

        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Booking/IndexBooking')
            ->where('bookings.data.0.booking_code', 'B5')
        );
    }

    #[Test]
    public function booking_code_is_returned_in_show_controller()
    {
        $booking = Booking::factory()->create([
            'user_id' => $this->regularUser->id,
            'event_id' => $this->event->id,
            'seat_id' => $this->seats[0]->id,
            'booking_code' => 'C7',
        ]);

        $response = $this->actingAs($this->regularUser)
            ->get(route('bookings.show', [$this->event, $booking]));

        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Booking/ShowBooking')
            ->where('booking.booking_code', 'C7')
        );
    }

    #[Test]
    public function does_not_reuse_an_existing_booking_code()
    {
        mt_srand(15127);
        $this->actingAs($this->regularUser)
            ->post(route('bookings.store', $this->event), [
                'seats' => [
                    ['seat_id' => $this->seats[0]->id, 'name' => 'User', 'comment' => null],
                ],
            ])->assertRedirect();
        $firstCode = Booking::where('seat_id', $this->seats[0]->id)->value('booking_code');

        mt_srand(15127);
        $this->actingAs($this->regularUser)
            ->post(route('bookings.store', $this->event), [
                'seats' => [
                    ['seat_id' => $this->seats[1]->id, 'name' => 'User', 'comment' => null],
                ],
            ])->assertRedirect();
        $secondCode = Booking::where('seat_id', $this->seats[1]->id)->value('booking_code');

        $this->assertNotNull($firstCode);
        $this->assertNotSame($firstCode, $secondCode, 'Second booking must not reuse the first code');
    }

    #[Test]
    public function booking_without_code_does_not_break_display()
    {
        // Create booking without booking code (like admin booking)
        $booking = Booking::factory()->create([
            'user_id' => $this->regularUser->id,
            'event_id' => $this->event->id,
            'seat_id' => $this->seats[0]->id,
            'booking_code' => null, // Explicitly null
        ]);

        // Should not break the index page
        $response = $this->actingAs($this->regularUser)
            ->get(route('bookings.index'));
        $response->assertOk();

        // Should not break the show page
        $response = $this->actingAs($this->regularUser)
            ->get(route('bookings.show', [$this->event, $booking]));
        $response->assertOk();
    }

    #[Test]
    public function booking_code_format_validation()
    {
        $this->actingAs($this->regularUser)
            ->post(route('bookings.store', $this->event), [
                'seats' => [
                    ['seat_id' => $this->seats[0]->id, 'name' => 'John Doe', 'comment' => null],
                ],
            ])->assertRedirect();

        $code = Booking::where('event_id', $this->event->id)->value('booking_code');

        $this->assertMatchesRegularExpression('/^[A-Z0-9]{3}$/', $code, "Code '$code' should be exactly 3 uppercase alphanumeric characters");
    }
}
