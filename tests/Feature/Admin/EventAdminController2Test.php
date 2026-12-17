<?php

namespace Tests\Feature\Admin;

use App\Models\Block;
use App\Models\Booking;
use App\Models\Event;
use App\Models\Room;
use App\Models\Row;
use App\Models\Seat;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EventAdminController2Test extends TestCase
{
    use RefreshDatabase, WithFaker;

    private $admin;

    private $room;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        $this->room = Room::factory()->create();
    }

    #[Test]
    public function admin_can_view_event_index_with_events()
    {
        $this->actingAs($this->admin);

        $event1 = Event::factory()->create(['room_id' => $this->room->id, 'name' => 'Event 1']);
        $event2 = Event::factory()->create(['room_id' => $this->room->id, 'name' => 'Event 2']);

        // Create some bookings to test the booking count
        $block = Block::factory()->seating()->create(['room_id' => $this->room->id]);
        $row = Row::factory()->create(['block_id' => $block->id]);
        $seat1 = Seat::factory()->create(['row_id' => $row->id]);
        $seat2 = Seat::factory()->create(['row_id' => $row->id]);

        Booking::factory()->create(['event_id' => $event1->id, 'seat_id' => $seat1->id]);
        Booking::factory()->create(['event_id' => $event2->id, 'seat_id' => $seat2->id]);

        $response = $this->get(route('admin.events.index'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Admin/EventIndex')
            ->has('events', 2)
            ->has('rooms')
            ->where('title', 'Events')
            ->has('breadcrumbs', 0)
        );
    }

    #[Test]
    public function admin_can_create_event_with_all_fields()
    {
        $this->actingAs($this->admin);

        $eventData = [
            'name' => 'Test Event',
            'room_id' => $this->room->id,
            'starts_at' => Carbon::now()->addDays(1)->toDateTimeString(),
            'reservation_ends_at' => Carbon::now()->addHours(2)->toDateTimeString(),
            'max_tickets' => 100,
        ];

        $response = $this->post(route('admin.events.store'), $eventData);

        $response->assertRedirect(route('admin.events.index'));
        $response->assertSessionHas('success', 'Event created successfully');

        $this->assertDatabaseHas('events', [
            'name' => 'Test Event',
            'room_id' => $this->room->id,
            'max_tickets' => 100,
        ]);
    }

    #[Test]
    public function admin_can_create_event_with_minimal_fields()
    {
        $this->actingAs($this->admin);

        $eventData = [
            'name' => 'Minimal Event',
            'room_id' => $this->room->id,
        ];

        $response = $this->post(route('admin.events.store'), $eventData);

        $response->assertRedirect(route('admin.events.index'));
        $response->assertSessionHas('success', 'Event created successfully');

        $this->assertDatabaseHas('events', [
            'name' => 'Minimal Event',
            'room_id' => $this->room->id,
        ]);
    }

    #[Test]
    public function admin_can_update_event_details()
    {
        $this->actingAs($this->admin);
        $event = Event::factory()->create(['room_id' => $this->room->id, 'name' => 'Old Name']);

        $updateData = [
            'name' => 'Updated Event Name',
            'room_id' => $this->room->id,
            'max_tickets' => 150,
        ];

        $response = $this->put(route('admin.events.update', $event->id), $updateData);

        $response->assertRedirect(route('admin.events.index'));
        $response->assertSessionHas('success', 'Event updated successfully');

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'name' => 'Updated Event Name',
            'max_tickets' => 150,
        ]);
    }

    #[Test]
    public function admin_can_delete_event()
    {
        $this->actingAs($this->admin);
        $event = Event::factory()->create(['room_id' => $this->room->id]);

        $response = $this->delete(route('admin.events.destroy', $event->id));

        $response->assertRedirect(route('admin.events.index'));
        $response->assertSessionHas('success', 'Event deleted successfully');

        $this->assertDatabaseMissing('events', ['id' => $event->id]);
    }

    #[Test]
    public function event_delete_cascades_to_bookings()
    {
        $this->actingAs($this->admin);
        $event = Event::factory()->create(['room_id' => $this->room->id]);

        $block = Block::factory()->seating()->create(['room_id' => $this->room->id]);
        $row = Row::factory()->create(['block_id' => $block->id]);
        $seat = Seat::factory()->create(['row_id' => $row->id]);

        $booking = Booking::factory()->create(['event_id' => $event->id, 'seat_id' => $seat->id]);

        $response = $this->delete(route('admin.events.destroy', $event->id));

        $response->assertRedirect(route('admin.events.index'));

        // Verify both event and booking are deleted
        $this->assertDatabaseMissing('events', ['id' => $event->id]);
        $this->assertDatabaseMissing('bookings', ['id' => $booking->id]);
    }

    #[Test]
    public function admin_can_view_event_show_page_with_bookings()
    {
        $this->actingAs($this->admin);
        $event = Event::factory()->create(['room_id' => $this->room->id]);

        // Create room structure with stage and seating
        $stageBlock = Block::factory()->stage()->create(['room_id' => $this->room->id]);
        $seatingBlock = Block::factory()->seating()->create(['room_id' => $this->room->id]);
        $row = Row::factory()->create(['block_id' => $seatingBlock->id]);
        $seat1 = Seat::factory()->create(['row_id' => $row->id]);
        $seat2 = Seat::factory()->create(['row_id' => $row->id]);

        // Create some bookings
        Booking::factory()->create(['event_id' => $event->id, 'seat_id' => $seat1->id]);
        Booking::factory()->create(['event_id' => $event->id, 'seat_id' => $seat2->id, 'user_id' => $this->admin->id]);

        $response = $this->get(route('admin.events.show', $event->id));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Admin/EventShow')
            ->where('event.id', $event->id)
            ->has('room')
            ->has('blocks')
            ->has('stageBlocks')
            ->has('bookings')
            ->has('bookedSeats', 2) // Should show 2 booked seats
            ->where('bookings.data.0.user_name', $this->admin->name)
            ->where('bookings.data.1.user_name', null)
            ->where('title', $event->name)
            ->has('breadcrumbs', 2)
        );
    }

    #[Test]
    public function event_show_pages_highlights_and_filters_bookings()
    {
        $this->actingAs($this->admin);
        $event = Event::factory()->create(['room_id' => $this->room->id]);
        $row = Row::factory()->create(['block_id' => Block::factory()->seating()->create(['room_id' => $this->room->id])->id]);
        $bookings = Seat::factory()->count(12)->create(['row_id' => $row->id])
            ->map(fn ($seat, $i) => Booking::factory()->create(['event_id' => $event->id, 'seat_id' => $seat->id, 'booking_code' => "C{$i}0"]));
        $oldest = $bookings->first();

        $this->get(route('admin.events.show', $event->id).'?page=2')
            ->assertInertia(fn ($page) => $page
                ->where('bookings.total', 12)
                ->where('bookings.last_page', 2)
                ->where('bookings.data.1.id', $oldest->id)
                ->has('seatBookingMap', 12));

        $this->get(route('admin.events.show', $event->id)."?booking_id={$oldest->id}")
            ->assertInertia(fn ($page) => $page->where('bookings.current_page', 2));

        // Strict match: a loose == would treat "1E1" and "010" as the same number.
        Booking::factory()->create(['event_id' => $event->id, 'seat_id' => Seat::factory()->create(['row_id' => $row->id])->id, 'booking_code' => '1E1']);
        $this->get(route('admin.events.show', $event->id).'?bookingcode=010')
            ->assertInertia(fn ($page) => $page->where('bookings.total', 0));

        $this->get(route('admin.events.show', $event->id).'?bookingcode=c10')
            ->assertInertia(fn ($page) => $page
                ->where('bookings.total', 1)
                ->where('bookings.data.0.booking_code', 'C10')
                ->has('seatBookingMap', 13));
    }

    #[Test]
    public function event_show_includes_booking_search_functionality()
    {
        $this->actingAs($this->admin);
        $event = Event::factory()->create(['room_id' => $this->room->id]);

        $block = Block::factory()->seating()->create(['room_id' => $this->room->id]);
        $row = Row::factory()->create(['block_id' => $block->id]);
        $seat1 = Seat::factory()->create(['row_id' => $row->id]);
        $seat2 = Seat::factory()->create(['row_id' => $row->id]);

        // Create bookings with different names
        Booking::factory()->create(['event_id' => $event->id, 'seat_id' => $seat1->id, 'name' => 'John Doe']);
        Booking::factory()->create(['event_id' => $event->id, 'seat_id' => $seat2->id, 'name' => 'Jane Smith']);

        $response = $this->get(route('admin.events.show', $event->id).'?search=John');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->where('search', 'John')
        );
    }

    #[Test]
    public function booking_search_for_bare_row_does_not_match_via_row_name()
    {
        $this->actingAs($this->admin);
        $event = Event::factory()->create(['room_id' => $this->room->id]);

        $block = Block::factory()->seating()->create(['room_id' => $this->room->id, 'name' => 'Block A']);
        $row = Row::factory()->create(['block_id' => $block->id, 'name' => 'Row 1']);
        $seat = Seat::factory()->create(['row_id' => $row->id, 'label' => 'A1']);

        Booking::factory()->create(['event_id' => $event->id, 'seat_id' => $seat->id, 'name' => 'John Doe']);

        $response = $this->get(route('admin.events.show', $event->id).'?search=Row');

        $response->assertOk();

        $props = $response->getOriginalContent()->getData()['page']['props'];
        $this->assertSame('Row', $props['search']);
        $this->assertCount(0, $props['bookings']['data']);
    }

    #[Test]
    public function booking_search_with_row_number_matches_the_row()
    {
        $this->actingAs($this->admin);
        $event = Event::factory()->create(['room_id' => $this->room->id]);

        $block = Block::factory()->seating()->create(['room_id' => $this->room->id, 'name' => 'Block A']);
        $row1 = Row::factory()->create(['block_id' => $block->id, 'name' => 'Row 1']);
        $row2 = Row::factory()->create(['block_id' => $block->id, 'name' => 'Row 2']);
        $seat1 = Seat::factory()->create(['row_id' => $row1->id, 'label' => 'A1']);
        $seat2 = Seat::factory()->create(['row_id' => $row2->id, 'label' => 'B1']);

        Booking::factory()->create(['event_id' => $event->id, 'seat_id' => $seat1->id, 'name' => 'John Doe']);
        Booking::factory()->create(['event_id' => $event->id, 'seat_id' => $seat2->id, 'name' => 'Jane Smith']);

        $response = $this->get(route('admin.events.show', $event->id).'?search=Row 1');

        $response->assertOk();

        $props = $response->getOriginalContent()->getData()['page']['props'];
        $this->assertSame('Row 1', $props['search']);
        $items = $props['bookings']['data'];
        $this->assertCount(1, $items);
        $this->assertSame('John Doe', $items[0]['name']);
    }

    #[Test]
    public function booking_search_rejects_array_valued_input()
    {
        $this->actingAs($this->admin);
        $event = Event::factory()->create(['room_id' => $this->room->id]);

        $this->getJson(route('admin.events.show', $event->id).'?search[]=John')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('search');
    }

    #[Test]
    public function admin_can_export_bookings_as_csv()
    {
        $this->actingAs($this->admin);
        $event = Event::factory()->create(['room_id' => $this->room->id, 'name' => 'Test Event']);

        $block = Block::factory()->seating()->create(['room_id' => $this->room->id, 'name' => 'Block A']);
        $row = Row::factory()->create(['block_id' => $block->id, 'name' => 'Row 1']);
        $seat = Seat::factory()->create(['row_id' => $row->id, 'label' => 'A1']);

        $booking = Booking::factory()->create([
            'event_id' => $event->id,
            'seat_id' => $seat->id,
            'name' => 'John Doe',
            'picked_up_at' => now(),
        ]);

        $response = $this->get(route('admin.events.export', $event->id));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $response->assertHeader('content-disposition', 'attachment; filename="bookings-Test Event-'.date('Y-m-d').'.csv"');

        $content = $response->getContent();
        $this->assertStringContainsString('Test Event', $content);
        $this->assertStringContainsString('John Doe', $content);
        $this->assertStringContainsString('Block A', $content);
        $this->assertStringContainsString('Row 1', $content);
        $this->assertStringContainsString('A1', $content);
    }

    #[Test]
    public function csv_export_handles_special_characters()
    {
        $this->actingAs($this->admin);
        $event = Event::factory()->create(['room_id' => $this->room->id, 'name' => 'Event "With" Quotes']);

        $block = Block::factory()->seating()->create(['room_id' => $this->room->id]);
        $row = Row::factory()->create(['block_id' => $block->id]);
        $seat = Seat::factory()->create(['row_id' => $row->id]);

        $booking = Booking::factory()->create([
            'event_id' => $event->id,
            'seat_id' => $seat->id,
            'name' => 'John "Johnny" Doe',
            'comment' => 'Special guest, needs assistance',
            'picked_up_at' => now(),
        ]);

        $response = $this->get(route('admin.events.export', $event->id));

        $response->assertOk();

        $content = $response->getContent();
        $this->assertStringContainsString('"Event ""With"" Quotes"', $content);
        $this->assertStringContainsString('"John ""Johnny"" Doe"', $content);
    }

    #[Test]
    public function export_includes_unpicked_bookings_by_default()
    {
        $this->actingAs($this->admin);
        $event = Event::factory()->create(['room_id' => $this->room->id, 'name' => 'Test Event']);

        $block = Block::factory()->seating()->create(['room_id' => $this->room->id]);
        $row = Row::factory()->create(['block_id' => $block->id]);
        $seat = Seat::factory()->create(['row_id' => $row->id]);

        Booking::factory()->create([
            'event_id' => $event->id,
            'seat_id' => $seat->id,
            'name' => 'Not Picked Up Guy',
            'picked_up_at' => null,
        ]);

        $response = $this->get(route('admin.events.export', $event->id));

        $response->assertOk();
        $content = $response->getContent();
        $this->assertStringContainsString('Not Picked Up Guy', $content);
        $this->assertStringContainsString(',No,', $content);
    }

    #[Test]
    public function admin_can_export_all_bookings_across_events()
    {
        $this->actingAs($this->admin);

        $event1 = Event::factory()->create(['room_id' => $this->room->id, 'name' => 'First Event']);
        $event2 = Event::factory()->create(['room_id' => $this->room->id, 'name' => 'Second Event']);

        $block = Block::factory()->seating()->create(['room_id' => $this->room->id]);
        $row = Row::factory()->create(['block_id' => $block->id]);
        $seat1 = Seat::factory()->create(['row_id' => $row->id]);
        $seat2 = Seat::factory()->create(['row_id' => $row->id]);

        Booking::factory()->create([
            'event_id' => $event1->id,
            'seat_id' => $seat1->id,
            'name' => 'Picked Up Guy',
            'picked_up_at' => now(),
        ]);

        Booking::factory()->create([
            'event_id' => $event2->id,
            'seat_id' => $seat2->id,
            'name' => 'Unpicked Guy',
            'picked_up_at' => null,
        ]);

        $response = $this->get(route('admin.events.export-all'));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $content = $response->getContent();
        $this->assertStringContainsString('First Event', $content);
        $this->assertStringContainsString('Picked Up Guy', $content);
        $this->assertStringContainsString('Second Event', $content);
        $this->assertStringContainsString('Unpicked Guy', $content);
    }

    #[Test]
    public function export_all_includes_unpicked_bookings_by_default()
    {
        $this->actingAs($this->admin);
        $event = Event::factory()->create(['room_id' => $this->room->id, 'name' => 'Test Event']);

        $block = Block::factory()->seating()->create(['room_id' => $this->room->id]);
        $row = Row::factory()->create(['block_id' => $block->id]);
        $seat = Seat::factory()->create(['row_id' => $row->id]);

        Booking::factory()->create([
            'event_id' => $event->id,
            'seat_id' => $seat->id,
            'name' => 'Not Picked Up Guy',
            'picked_up_at' => null,
        ]);

        $response = $this->get(route('admin.events.export-all'));

        $response->assertOk();
        $content = $response->getContent();
        $this->assertStringContainsString('Not Picked Up Guy', $content);
        $this->assertStringContainsString(',No,', $content);
    }

    #[Test]
    public function non_admin_cannot_export_all_bookings()
    {
        $user = User::factory()->create(['is_admin' => false]);
        $this->actingAs($user);

        $response = $this->get(route('admin.events.export-all'));
        $response->assertForbidden();
    }

    #[Test]
    public function event_validation_requires_name_and_room()
    {
        $this->actingAs($this->admin);

        $response = $this->post(route('admin.events.store'), []);

        $response->assertSessionHasErrors(['name', 'room_id']);
    }

    #[Test]
    public function event_validation_requires_valid_room()
    {
        $this->actingAs($this->admin);

        $response = $this->post(route('admin.events.store'), [
            'name' => 'Test Event',
            'room_id' => 999, // Non-existent room
        ]);

        $response->assertSessionHasErrors(['room_id']);
    }

    #[Test]
    public function event_validation_requires_positive_max_tickets()
    {
        $this->actingAs($this->admin);

        $response = $this->post(route('admin.events.store'), [
            'name' => 'Test Event',
            'room_id' => $this->room->id,
            'max_tickets' => -1, // Invalid negative value
        ]);

        $response->assertSessionHasErrors(['max_tickets']);
    }

    #[Test]
    public function event_validation_requires_valid_dates()
    {
        $this->actingAs($this->admin);

        $response = $this->post(route('admin.events.store'), [
            'name' => 'Test Event',
            'room_id' => $this->room->id,
            'starts_at' => 'invalid-date',
            'reservation_ends_at' => 'also-invalid',
        ]);

        $response->assertSessionHasErrors(['starts_at', 'reservation_ends_at']);
    }

    #[Test]
    public function event_validation_rejects_reservation_deadline_after_event_start()
    {
        $this->actingAs($this->admin);

        $response = $this->post(route('admin.events.store'), [
            'name' => 'Test Event',
            'room_id' => $this->room->id,
            'starts_at' => Carbon::now()->addDays(5)->toDateTimeString(),
            'reservation_ends_at' => Carbon::now()->addDays(6)->toDateTimeString(),
        ]);

        $response->assertSessionHasErrors(['reservation_ends_at']);
        $this->assertDatabaseMissing('events', ['name' => 'Test Event']);
    }

    #[Test]
    public function event_validation_rejects_booking_start_after_reservation_deadline()
    {
        $this->actingAs($this->admin);

        $response = $this->post(route('admin.events.store'), [
            'name' => 'Test Event',
            'room_id' => $this->room->id,
            'starts_at' => Carbon::now()->addDays(5)->toDateTimeString(),
            'reservation_ends_at' => Carbon::now()->addDays(3)->toDateTimeString(),
            'booking_starts_at' => Carbon::now()->addDays(4)->toDateTimeString(),
        ]);

        $response->assertSessionHasErrors(['booking_starts_at']);
        $this->assertDatabaseMissing('events', ['name' => 'Test Event']);
    }

    #[Test]
    public function event_validation_rejects_booking_start_after_event_start()
    {
        $this->actingAs($this->admin);

        $response = $this->post(route('admin.events.store'), [
            'name' => 'Test Event',
            'room_id' => $this->room->id,
            'starts_at' => Carbon::now()->addDays(3)->toDateTimeString(),
            'booking_starts_at' => Carbon::now()->addDays(4)->toDateTimeString(),
        ]);

        $response->assertSessionHasErrors(['booking_starts_at']);
        $this->assertDatabaseMissing('events', ['name' => 'Test Event']);
    }

    #[Test]
    public function event_validation_accepts_correctly_ordered_dates()
    {
        $this->actingAs($this->admin);

        $response = $this->post(route('admin.events.store'), [
            'name' => 'Test Event',
            'room_id' => $this->room->id,
            'starts_at' => Carbon::now()->addDays(5)->toDateTimeString(),
            'reservation_ends_at' => Carbon::now()->addDays(3)->toDateTimeString(),
            'booking_starts_at' => Carbon::now()->addDays(1)->toDateTimeString(),
        ]);

        $response->assertSessionDoesntHaveErrors();
        $this->assertDatabaseHas('events', ['name' => 'Test Event']);
    }

    #[Test]
    public function non_admin_cannot_access_events_routes()
    {
        $user = User::factory()->create(['is_admin' => false]);
        $this->actingAs($user);

        $event = Event::factory()->create(['room_id' => $this->room->id]);

        $response = $this->get(route('admin.events.index'));
        $response->assertForbidden();

        $response = $this->post(route('admin.events.store'), []);
        $response->assertForbidden();

        $response = $this->get(route('admin.events.show', $event->id));
        $response->assertForbidden();

        $response = $this->get(route('admin.events.export', $event->id));
        $response->assertForbidden();
    }
}
