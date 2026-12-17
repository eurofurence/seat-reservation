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
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BookingControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;

    protected $admin;

    protected $event;

    protected $room;

    protected $seats;

    protected function setUp(): void
    {
        parent::setUp();

        // Create test users
        $this->user = User::factory()->create(['is_admin' => false]);
        $this->admin = User::factory()->create(['is_admin' => true]);

        // Create room structure
        $this->room = Room::factory()->create();
        $block = Block::factory()->create(['room_id' => $this->room->id]);
        $row = Row::factory()->create(['block_id' => $block->id]);
        $this->seats = Seat::factory()->count(5)->create(['row_id' => $row->id]);

        // Create event
        $this->event = Event::factory()->create([
            'room_id' => $this->room->id,
            'starts_at' => Carbon::now()->addDays(7),
            'reservation_ends_at' => Carbon::now()->addHours(2),
            'max_tickets' => 100,
        ]);
    }

    #[Test]
    public function user_can_view_their_bookings_index()
    {
        $booking = Booking::factory()->create([
            'user_id' => $this->user->id,
            'event_id' => $this->event->id,
            'seat_id' => $this->seats->first()->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('bookings.index'));

        $response->assertOk();
    }

    #[Test]
    public function user_can_view_create_booking_page()
    {
        $response = $this->actingAs($this->user)
            ->get(route('bookings.create', $this->event));

        $response->assertOk();
    }

    #[Test]
    public function user_can_create_booking_with_booking_code()
    {
        $seatData = [
            ['seat_id' => $this->seats[0]->id, 'name' => 'John Doe', 'comment' => 'Test comment'],
            ['seat_id' => $this->seats[1]->id, 'name' => 'Jane Doe', 'comment' => null],
        ];

        $response = $this->actingAs($this->user)
            ->post(route('bookings.store', $this->event), [
                'seats' => $seatData,
            ]);

        // Should redirect to confirmation page
        $response->assertRedirect();
        $this->assertStringContainsString('bookings/confirmed', $response->headers->get('Location'));

        // Verify bookings were created
        $this->assertDatabaseCount('bookings', 2);

        $bookings = Booking::where('event_id', $this->event->id)->get();
        $this->assertTrue($bookings->every(fn ($booking) => $booking->booking_code !== null));
        $this->assertTrue($bookings->every(fn ($booking) => strlen($booking->booking_code) === 3));
        $this->assertTrue($bookings->every(fn ($booking) => $booking->user_id === $this->user->id));
        $this->assertTrue($bookings->every(fn ($booking) => $booking->type === 'online'));

        // All bookings should have the same booking code
        $this->assertEquals(1, $bookings->pluck('booking_code')->unique()->count());
    }

    #[Test]
    public function admin_can_create_booking_with_booking_code()
    {
        $seatData = [
            ['seat_id' => $this->seats[0]->id, 'name' => 'Guest Name', 'comment' => 'Admin booking'],
        ];

        $response = $this->actingAs($this->admin)
            ->post(route('bookings.store', $this->event), [
                'seats' => $seatData,
            ]);

        // Should redirect to confirmation page with booking code
        $response->assertRedirect();

        // Admin users through user interface also get booking codes
        $booking = Booking::where('user_id', $this->admin->id)->first();
        $this->assertNotNull($booking->booking_code, 'Admin should get booking code through user interface');
        $this->assertEquals(3, strlen($booking->booking_code), 'Booking code should be 3 characters');
    }

    #[Test]
    public function user_cannot_book_more_than_two_seats_per_event()
    {
        // Create existing bookings for user
        Booking::factory()->create([
            'user_id' => $this->user->id,
            'event_id' => $this->event->id,
            'seat_id' => $this->seats[0]->id,
        ]);
        Booking::factory()->create([
            'user_id' => $this->user->id,
            'event_id' => $this->event->id,
            'seat_id' => $this->seats[1]->id,
        ]);

        $seatData = [
            ['seat_id' => $this->seats[2]->id, 'name' => 'John Doe', 'comment' => null],
        ];

        $response = $this->actingAs($this->user)
            ->post(route('bookings.store', $this->event), [
                'seats' => $seatData,
            ]);

        $response->assertRedirect()
            ->assertSessionHas('error', 'You can only book a maximum of 2 seats per event.');

        $this->assertDatabaseCount('bookings', 2); // No new booking created
    }

    #[Test]
    public function admin_cannot_book_more_than_two_seats_per_event_through_user_interface()
    {
        Booking::factory()->create([
            'user_id' => $this->admin->id,
            'event_id' => $this->event->id,
            'seat_id' => $this->seats[0]->id,
        ]);
        Booking::factory()->create([
            'user_id' => $this->admin->id,
            'event_id' => $this->event->id,
            'seat_id' => $this->seats[1]->id,
        ]);

        $response = $this->actingAs($this->admin)
            ->post(route('bookings.store', $this->event), [
                'seats' => [['seat_id' => $this->seats[2]->id, 'name' => 'John Doe', 'comment' => null]],
            ]);

        $response->assertRedirect()
            ->assertSessionHas('error', 'You can only book a maximum of 2 seats per event.');

        $this->assertDatabaseCount('bookings', 2); // No new booking created
    }

    #[Test]
    public function user_cannot_book_already_booked_seats()
    {
        // Create existing booking
        Booking::factory()->create([
            'event_id' => $this->event->id,
            'seat_id' => $this->seats[0]->id,
        ]);

        $seatData = [
            ['seat_id' => $this->seats[0]->id, 'name' => 'John Doe', 'comment' => null],
        ];

        $response = $this->actingAs($this->user)
            ->post(route('bookings.store', $this->event), [
                'seats' => $seatData,
            ]);

        $response->assertRedirect(route('bookings.create', $this->event))
            ->assertSessionHas('error', 'Sorry, one or more of your selected seats were just booked by someone else. Please choose different seats.');

        $this->assertDatabaseCount('bookings', 1); // No new booking created
    }

    #[Test]
    public function user_cannot_book_after_reservation_deadline()
    {
        $this->event->update([
            'reservation_ends_at' => Carbon::now()->subHour(),
        ]);

        $seatData = [
            ['seat_id' => $this->seats[0]->id, 'name' => 'John Doe', 'comment' => null],
        ];

        $response = $this->actingAs($this->user)
            ->post(route('bookings.store', $this->event), [
                'seats' => $seatData,
            ]);

        $response->assertRedirect()
            ->assertSessionHas('error', 'The reservation period for this event has ended.');
    }

    #[Test]
    public function user_cannot_view_create_page_for_event_that_has_ended()
    {
        $this->event->update([
            'starts_at' => Carbon::now()->subHour(),
            'reservation_ends_at' => Carbon::now()->addHour(), // deadline itself hasn't passed
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('bookings.create', $this->event));

        $response->assertRedirect(route('events.index'))
            ->assertSessionHas('error', 'This event has already taken place.');
    }

    #[Test]
    public function user_cannot_book_after_event_has_ended()
    {
        $this->event->update([
            'starts_at' => Carbon::now()->subHour(),
            'reservation_ends_at' => Carbon::now()->addHour(),
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('bookings.store', $this->event), [
                'seats' => [['seat_id' => $this->seats[0]->id, 'name' => 'John Doe', 'comment' => null]],
            ]);

        $response->assertRedirect(route('bookings.index'))
            ->assertSessionHas('error', 'This event has already taken place.');

        $this->assertDatabaseCount('bookings', 0);
    }

    #[Test]
    public function admin_cannot_book_after_reservation_deadline_through_user_interface()
    {
        $this->event->update(['reservation_ends_at' => Carbon::now()->subHour()]);

        $response = $this->actingAs($this->admin)
            ->post(route('bookings.store', $this->event), [
                'seats' => [['seat_id' => $this->seats[0]->id, 'name' => 'John Doe', 'comment' => null]],
            ]);

        $response->assertRedirect()
            ->assertSessionHas('error', 'The reservation period for this event has ended.');
        $this->assertDatabaseCount('bookings', 0);
    }

    #[Test]
    public function admin_cannot_view_or_book_after_event_has_ended_through_user_interface()
    {
        $this->event->update(['starts_at' => Carbon::now()->subHour()]);

        $this->actingAs($this->admin)
            ->get(route('bookings.create', $this->event))
            ->assertRedirect(route('events.index'))
            ->assertSessionHas('error', 'This event has already taken place.');

        $response = $this->actingAs($this->admin)
            ->post(route('bookings.store', $this->event), [
                'seats' => [['seat_id' => $this->seats[0]->id, 'name' => 'John Doe', 'comment' => null]],
            ]);

        $this->assertDatabaseCount('bookings', 0);
        $response->assertRedirect(route('bookings.index'))
            ->assertSessionHas('error', 'This event has already taken place.');
    }

    #[Test]
    public function user_can_view_create_page_before_booking_starts_at_but_it_is_marked_not_open()
    {
        $this->event->update(['booking_starts_at' => Carbon::now()->addHour()]);

        $response = $this->actingAs($this->user)
            ->get(route('bookings.create', $this->event));

        $response->assertOk();
        $props = $response->getOriginalContent()->getData()['page']['props'];
        $this->assertFalse($props['event']['is_booking_open']);
    }

    #[Test]
    public function booked_seats_are_hidden_from_layout_before_booking_starts_at()
    {
        $this->event->update(['booking_starts_at' => Carbon::now()->addHour()]);
        Booking::factory()->create([
            'event_id' => $this->event->id,
            'seat_id' => $this->seats[0]->id,
            'type' => 'admin',
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('bookings.create', $this->event));

        $response->assertOk();
        $props = $response->getOriginalContent()->getData()['page']['props'];
        $this->assertEmpty($props['bookedSeats']);
    }

    #[Test]
    public function booked_seats_are_shown_in_layout_once_booking_starts_at_has_passed()
    {
        $this->event->update(['booking_starts_at' => Carbon::now()->subMinute()]);
        Booking::factory()->create([
            'event_id' => $this->event->id,
            'seat_id' => $this->seats[0]->id,
            'type' => 'admin',
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('bookings.create', $this->event));

        $response->assertOk();
        $props = $response->getOriginalContent()->getData()['page']['props'];
        $this->assertEquals([$this->seats[0]->id], $props['bookedSeats']);
    }

    #[Test]
    public function admin_does_not_see_booked_seats_in_layout_before_booking_starts_at_through_user_interface()
    {
        $this->event->update(['booking_starts_at' => Carbon::now()->addHour()]);
        Booking::factory()->create([
            'event_id' => $this->event->id,
            'seat_id' => $this->seats[0]->id,
            'type' => 'admin',
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('bookings.create', $this->event));

        $response->assertOk();
        $props = $response->getOriginalContent()->getData()['page']['props'];
        $this->assertEmpty($props['bookedSeats']);
    }

    #[Test]
    public function user_cannot_proceed_past_seat_selection_before_booking_starts_at()
    {
        $this->event->update(['booking_starts_at' => Carbon::now()->addHour()]);

        $response = $this->actingAs($this->user)
            ->get(route('bookings.create', ['event' => $this->event, 'seats' => [$this->seats[0]->id], 'validate' => true]));

        $response->assertRedirect(route('bookings.create', $this->event))
            ->assertSessionHas('error', 'Booking for this event is not yet open.');
    }

    #[Test]
    public function validate_step_rejects_a_seat_that_does_not_exist()
    {
        $this->actingAs($this->user)
            ->get(route('bookings.create', ['event' => $this->event, 'seats' => [$this->seats[0]->id, 999999], 'validate' => true]))
            ->assertRedirect(route('bookings.create', ['event' => $this->event->id]))
            ->assertSessionHas('error', 'One or more selected seats are invalid for this event.');
    }

    #[Test]
    public function user_can_proceed_to_validation_page_with_selected_seats()
    {
        $response = $this->actingAs($this->user)
            ->get(route('bookings.create', ['event' => $this->event, 'seats' => [$this->seats[0]->id, $this->seats[1]->id], 'validate' => true]));

        $response->assertOk();
        $props = $response->getOriginalContent()->getData()['page']['props'];
        $this->assertCount(2, $props['seats']);
        $this->assertEquals([$this->seats[0]->id, $this->seats[1]->id], $props['seatIds']);
        $this->assertSame($this->room->name, $props['event']['room']['name']);
        $this->assertSame($this->seats[0]->row->name, $props['seats'][0]['row_name']);
        $this->assertSame($this->seats[0]->row->block->name, $props['seats'][0]['block_name']);
    }

    #[Test]
    public function validation_page_rejects_seats_already_booked_by_someone_else()
    {
        Booking::factory()->create([
            'event_id' => $this->event->id,
            'seat_id' => $this->seats[0]->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('bookings.create', ['event' => $this->event, 'seats' => [$this->seats[0]->id], 'validate' => true]));

        $response->assertRedirect(route('bookings.create', $this->event))
            ->assertSessionHas('error', 'Sorry, one or more of your selected seats were just booked by someone else. Please choose different seats.');
    }

    #[Test]
    public function validation_page_rejects_selection_exceeding_remaining_tickets()
    {
        $this->event->update(['max_tickets' => 2]);
        Booking::factory()->create([
            'event_id' => $this->event->id,
            'seat_id' => $this->seats[0]->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('bookings.create', ['event' => $this->event, 'seats' => [$this->seats[1]->id, $this->seats[2]->id], 'validate' => true]));

        $response->assertRedirect(route('bookings.create', $this->event))
            ->assertSessionHas('error', 'Not enough tickets available for this event.');
    }

    #[Test]
    public function validation_page_rejects_selection_exceeding_per_user_limit()
    {
        Booking::factory()->create([
            'event_id' => $this->event->id,
            'seat_id' => $this->seats[0]->id,
            'user_id' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('bookings.create', ['event' => $this->event, 'seats' => [$this->seats[1]->id, $this->seats[2]->id], 'validate' => true]));

        $response->assertRedirect(route('bookings.create', $this->event))
            ->assertSessionHas('error', 'You can only book a maximum of 2 seats per event.');
    }

    #[Test]
    public function sold_out_event_redirects_away_from_seat_selection()
    {
        $this->event->update(['max_tickets' => 1]);
        Booking::factory()->create([
            'event_id' => $this->event->id,
            'seat_id' => $this->seats[0]->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('bookings.create', $this->event));

        $response->assertRedirect(route('events.index'))
            ->assertSessionHas('error', 'This event is sold out.');
    }

    #[Test]
    public function user_at_booking_limit_is_redirected_from_seat_selection()
    {
        foreach ([0, 1] as $i) {
            Booking::factory()->create([
                'event_id' => $this->event->id,
                'seat_id' => $this->seats[$i]->id,
                'user_id' => $this->user->id,
            ]);
        }

        $response = $this->actingAs($this->user)
            ->get(route('bookings.create', $this->event));

        $response->assertRedirect(route('bookings.index'))
            ->assertSessionHas('error', 'You have already booked the maximum number of seats for this event.');
    }

    #[Test]
    public function dashboard_redirects_to_bookings_index()
    {
        $this->actingAs($this->user)
            ->get(route('dashboard'))
            ->assertRedirect(route('bookings.index'));
    }

    #[Test]
    public function user_cannot_store_booking_before_booking_starts_at()
    {
        $this->event->update(['booking_starts_at' => Carbon::now()->addHour()]);

        $seatData = [
            ['seat_id' => $this->seats[0]->id, 'name' => 'John Doe', 'comment' => null],
        ];

        $response = $this->actingAs($this->user)
            ->post(route('bookings.store', $this->event), [
                'seats' => $seatData,
            ]);

        $response->assertRedirect(route('bookings.index'))
            ->assertSessionHas('error', 'Booking for this event is not yet open.');

        $this->assertDatabaseCount('bookings', 0);
    }

    #[Test]
    public function user_can_book_once_booking_starts_at_has_passed()
    {
        $this->event->update(['booking_starts_at' => Carbon::now()->subMinute()]);

        $seatData = [
            ['seat_id' => $this->seats[0]->id, 'name' => 'John Doe', 'comment' => null],
        ];

        $response = $this->actingAs($this->user)
            ->post(route('bookings.store', $this->event), [
                'seats' => $seatData,
            ]);

        $response->assertRedirect();
        $this->assertStringContainsString('bookings/confirmed', $response->headers->get('Location'));
        $this->assertDatabaseCount('bookings', 1);
    }

    #[Test]
    public function user_can_book_when_booking_starts_at_is_null()
    {
        $this->assertNull($this->event->booking_starts_at);

        $seatData = [
            ['seat_id' => $this->seats[0]->id, 'name' => 'John Doe', 'comment' => null],
        ];

        $response = $this->actingAs($this->user)
            ->post(route('bookings.store', $this->event), [
                'seats' => $seatData,
            ]);

        $response->assertRedirect();
        $this->assertDatabaseCount('bookings', 1);
    }

    #[Test]
    public function admin_cannot_proceed_or_book_before_booking_starts_at_through_user_interface()
    {
        $this->event->update(['booking_starts_at' => Carbon::now()->addHour()]);

        // Browsing the layout is still allowed...
        $response = $this->actingAs($this->admin)
            ->get(route('bookings.create', $this->event));
        $response->assertOk();

        // ...but submitting a booking is not, same as a regular user.
        $seatData = [
            ['seat_id' => $this->seats[0]->id, 'name' => 'John Doe', 'comment' => null],
        ];

        $response = $this->actingAs($this->admin)
            ->post(route('bookings.store', $this->event), [
                'seats' => $seatData,
            ]);

        $response->assertRedirect(route('bookings.index'))
            ->assertSessionHas('error', 'Booking for this event is not yet open.');
        $this->assertDatabaseCount('bookings', 0);
    }

    #[Test]
    public function events_index_includes_events_whose_booking_has_not_started()
    {
        $this->event->update(['booking_starts_at' => Carbon::now()->addHour()]);

        $openEvent = Event::factory()->create([
            'room_id' => $this->room->id,
            'starts_at' => Carbon::now()->addDays(7),
            'reservation_ends_at' => Carbon::now()->addHours(2),
            'max_tickets' => 100,
            'booking_starts_at' => Carbon::now()->subMinute(),
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('events.index'));

        $response->assertOk();
        $events = $response->getOriginalContent()->getData()['page']['props']['events'];
        $eventIds = collect($events)->pluck('id');

        $this->assertTrue($eventIds->contains($this->event->id));
        $this->assertTrue($eventIds->contains($openEvent->id));
    }

    #[Test]
    public function events_index_includes_events_with_no_reservation_deadline()
    {
        $noDeadlineEvent = Event::factory()->create([
            'room_id' => $this->room->id,
            'starts_at' => Carbon::now()->addDays(7),
            'reservation_ends_at' => null,
            'max_tickets' => 100,
            'booking_starts_at' => Carbon::now()->subMinute(),
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('events.index'));

        $response->assertOk();
        $events = $response->getOriginalContent()->getData()['page']['props']['events'];
        $eventIds = collect($events)->pluck('id');

        $this->assertTrue($eventIds->contains($noDeadlineEvent->id));
    }

    #[Test]
    public function events_index_excludes_events_whose_deadline_has_passed()
    {
        $closedEvent = Event::factory()->create([
            'room_id' => $this->room->id,
            'starts_at' => Carbon::now()->addDays(7),
            'reservation_ends_at' => Carbon::now()->subMinute(),
            'max_tickets' => 100,
            'booking_starts_at' => Carbon::now()->subDay(),
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('events.index'));

        $response->assertOk();
        $events = $response->getOriginalContent()->getData()['page']['props']['events'];
        $eventIds = collect($events)->pluck('id');

        $this->assertFalse($eventIds->contains($closedEvent->id));
    }

    #[Test]
    public function events_index_excludes_events_that_have_already_started()
    {
        $startedEvent = Event::factory()->create([
            'room_id' => $this->room->id,
            'starts_at' => Carbon::now()->subMinute(),
            'reservation_ends_at' => null,
            'max_tickets' => 100,
            'booking_starts_at' => Carbon::now()->subDay(),
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('events.index'));

        $response->assertOk();
        $events = $response->getOriginalContent()->getData()['page']['props']['events'];
        $eventIds = collect($events)->pluck('id');

        $this->assertFalse($eventIds->contains($startedEvent->id));
    }

    #[Test]
    public function user_cannot_book_when_no_tickets_left()
    {
        $this->event->update(['max_tickets' => 1]);

        // Create existing booking to fill capacity
        Booking::factory()->create([
            'event_id' => $this->event->id,
            'seat_id' => $this->seats[0]->id,
        ]);

        $seatData = [
            ['seat_id' => $this->seats[1]->id, 'name' => 'John Doe', 'comment' => null],
        ];

        $response = $this->actingAs($this->user)
            ->post(route('bookings.store', $this->event), [
                'seats' => $seatData,
            ]);

        $response->assertRedirect()
            ->assertSessionHas('error', 'Not enough tickets available for this event.');
    }

    #[Test]
    public function booking_code_is_generated_for_users()
    {
        $seatData = [
            ['seat_id' => $this->seats[0]->id, 'name' => 'John Doe', 'comment' => null],
        ];

        $response = $this->actingAs($this->user)
            ->post(route('bookings.store', $this->event), [
                'seats' => $seatData,
            ]);

        $response->assertRedirect();
        $booking = Booking::where('event_id', $this->event->id)->first();
        $this->assertNotNull($booking->booking_code);
        $this->assertEquals(3, strlen($booking->booking_code));
        $this->assertMatchesRegularExpression('/^[A-Z0-9]{3}$/', $booking->booking_code);
    }

    #[Test]
    public function booking_codes_are_unique_within_session()
    {
        // Create first booking
        $seatData1 = [
            ['seat_id' => $this->seats[0]->id, 'name' => 'John Doe', 'comment' => null],
        ];

        $this->actingAs($this->user)
            ->post(route('bookings.store', $this->event), [
                'seats' => $seatData1,
            ]);

        $firstBookingCode = Booking::where('event_id', $this->event->id)->first()->booking_code;

        // Create another event and booking
        $otherEvent = Event::factory()->create([
            'room_id' => $this->room->id,
            'starts_at' => Carbon::now()->addDays(14),
            'reservation_ends_at' => Carbon::now()->addHours(2),
            'max_tickets' => 100,
        ]);

        $seatData2 = [
            ['seat_id' => $this->seats[1]->id, 'name' => 'Jane Doe', 'comment' => null],
        ];

        $this->actingAs($this->user)
            ->post(route('bookings.store', $otherEvent), [
                'seats' => $seatData2,
            ]);

        $secondBookingCode = Booking::where('event_id', $otherEvent->id)->first()->booking_code;

        // Booking codes should be different (session unique)
        $this->assertNotEquals($firstBookingCode, $secondBookingCode);
        $this->assertEquals(3, strlen($firstBookingCode));
        $this->assertEquals(3, strlen($secondBookingCode));
    }

    #[Test]
    public function user_can_view_individual_booking()
    {
        $booking = Booking::factory()->create([
            'user_id' => $this->user->id,
            'event_id' => $this->event->id,
            'seat_id' => $this->seats[0]->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('bookings.show', [$this->event, $booking]));

        $response->assertOk();
    }

    #[Test]
    public function admin_manual_bookings_appear_as_booked_on_show_layout()
    {
        $booking = Booking::factory()->create([
            'user_id' => $this->user->id,
            'event_id' => $this->event->id,
            'seat_id' => $this->seats[0]->id,
        ]);

        Booking::factory()->create([
            'user_id' => null,
            'type' => 'admin',
            'event_id' => $this->event->id,
            'seat_id' => $this->seats[1]->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('bookings.show', [$this->event, $booking]));

        $props = $response->getOriginalContent()->getData()['page']['props'];

        $this->assertContains($this->seats[1]->id, $props['bookedSeats']);
        $this->assertEquals([$this->seats[0]->id], $props['userBookedSeats']);
    }

    #[Test]
    public function bookings_list_and_booking_page_show_the_same_seat_label()
    {
        // The list builds the label in SQL, the booking page from the seat map: both must match.
        $seat = $this->seats[0]->load('row.block');
        $expected = "{$seat->row->block->name} - {$seat->row->name} - Seat {$seat->label}";
        $booking = Booking::factory()->create([
            'user_id' => $this->user->id,
            'event_id' => $this->event->id,
            'seat_id' => $seat->id,
        ]);

        $this->actingAs($this->user)
            ->get(route('bookings.index'))
            ->assertInertia(fn (Assert $page) => $page->where('bookings.data.0.seat_label', $expected));

        $this->actingAs($this->user)
            ->get(route('bookings.show', [$this->event, $booking]))
            ->assertInertia(fn (Assert $page) => $page->where('booking.seat_label', $expected));
    }

    #[Test]
    public function user_cannot_view_other_users_booking()
    {
        $otherUser = User::factory()->create();
        $booking = Booking::factory()->create([
            'user_id' => $otherUser->id,
            'event_id' => $this->event->id,
            'seat_id' => $this->seats[0]->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('bookings.show', [$this->event, $booking]));

        $response->assertRedirect(route('bookings.index'))
            ->assertSessionHas('error', 'You are not authorized to view this booking.');
    }

    #[Test]
    public function user_can_update_their_booking()
    {
        $booking = Booking::factory()->create([
            'user_id' => $this->user->id,
            'event_id' => $this->event->id,
            'seat_id' => $this->seats[0]->id,
            'name' => 'Old Name',
            'comment' => 'Old Comment',
        ]);

        $response = $this->actingAs($this->user)
            ->put(route('bookings.update', [$this->event, $booking]), [
                'name' => 'New Name',
                'comment' => 'New Comment',
            ]);

        $response->assertRedirect(route('bookings.index'))
            ->assertSessionHas('success', 'Booking updated!');

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'name' => 'New Name',
            'comment' => 'New Comment',
        ]);
    }

    #[Test]
    public function user_cannot_update_other_users_booking()
    {
        $otherUser = User::factory()->create();
        $booking = Booking::factory()->create([
            'user_id' => $otherUser->id,
            'event_id' => $this->event->id,
            'seat_id' => $this->seats[0]->id,
        ]);

        $response = $this->actingAs($this->user)
            ->put(route('bookings.update', [$this->event, $booking]), [
                'name' => 'Hacked Name',
            ]);

        $response->assertRedirect(route('bookings.index'))
            ->assertSessionHas('error', 'You are not allowed to update this booking!');
    }

    #[Test]
    public function user_can_delete_their_booking()
    {
        $booking = Booking::factory()->create([
            'user_id' => $this->user->id,
            'event_id' => $this->event->id,
            'seat_id' => $this->seats[0]->id,
        ]);

        $response = $this->actingAs($this->user)
            ->delete(route('bookings.destroy', [$this->event, $booking]));

        $response->assertRedirect(route('bookings.index'))
            ->assertSessionHas('success', 'Booking cancelled!');

        $this->assertDatabaseMissing('bookings', ['id' => $booking->id]);
    }

    #[Test]
    public function user_cannot_delete_other_users_booking()
    {
        $otherUser = User::factory()->create();
        $booking = Booking::factory()->create([
            'user_id' => $otherUser->id,
            'event_id' => $this->event->id,
            'seat_id' => $this->seats[0]->id,
        ]);

        $response = $this->actingAs($this->user)
            ->delete(route('bookings.destroy', [$this->event, $booking]));

        $response->assertRedirect(route('bookings.index'))
            ->assertSessionHas('error', 'You are not allowed to cancel this booking!');

        $this->assertDatabaseHas('bookings', ['id' => $booking->id]);
    }

    #[Test]
    public function booking_validation_requires_valid_seats()
    {
        $response = $this->actingAs($this->user)
            ->post(route('bookings.store', $this->event), [
                'seats' => [
                    ['seat_id' => 99999, 'name' => 'John Doe', 'comment' => null],
                ],
            ]);

        $response->assertRedirect(route('bookings.index'))
            ->assertSessionHas('error', 'One or more selected seats are invalid for this event.');
    }

    #[Test]
    public function booking_validation_requires_seat_names()
    {
        $response = $this->actingAs($this->user)
            ->post(route('bookings.store', $this->event), [
                'seats' => [
                    ['seat_id' => $this->seats[0]->id, 'name' => '', 'comment' => null],
                ],
            ]);

        $response->assertSessionHasErrors(['seats.0.name']);
    }

    #[Test]
    public function booking_update_validation_works_correctly()
    {
        $booking = Booking::factory()->create([
            'user_id' => $this->user->id,
            'event_id' => $this->event->id,
            'seat_id' => $this->seats[0]->id,
        ]);

        $response = $this->actingAs($this->user)
            ->put(route('bookings.update', [$this->event, $booking]), [
                'name' => '', // Invalid: empty name
                'comment' => str_repeat('a', 300), // Invalid: too long
            ]);

        $response->assertSessionHasErrors(['name']);
    }

    #[Test]
    public function guests_cannot_access_booking_routes()
    {
        $booking = Booking::factory()->create([
            'event_id' => $this->event->id,
            'seat_id' => $this->seats[0]->id,
        ]);

        // Test various routes
        $routes = [
            ['GET', route('bookings.index')],
            ['GET', route('bookings.create', $this->event)],
            ['POST', route('bookings.store', $this->event)],
            ['GET', route('bookings.show', [$this->event, $booking])],
            ['PUT', route('bookings.update', [$this->event, $booking])],
            ['DELETE', route('bookings.destroy', [$this->event, $booking])],
            ['GET', route('bookings.confirmed', [$this->event, 'A7'])],
        ];

        foreach ($routes as [$method, $url]) {
            $response = $this->call($method, $url);
            $response->assertRedirect('/auth/login');
        }
    }

    #[Test]
    public function booking_code_generation_handles_collisions()
    {
        // Create a booking with code 'AA'
        Booking::factory()->create(['booking_code' => 'AA']);

        $seatData = [
            ['seat_id' => $this->seats[0]->id, 'name' => 'John Doe', 'comment' => null],
        ];

        $response = $this->actingAs($this->user)
            ->post(route('bookings.store', $this->event), [
                'seats' => $seatData,
            ]);

        $response->assertRedirect();

        $newBooking = Booking::where('event_id', $this->event->id)->first();
        $this->assertNotEquals('AA', $newBooking->booking_code);
        $this->assertNotNull($newBooking->booking_code);
        $this->assertEquals(3, strlen($newBooking->booking_code));
    }
}
