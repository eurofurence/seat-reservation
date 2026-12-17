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
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected $admin;

    protected $user;

    protected $event;

    protected $booking;

    protected function setUp(): void
    {
        parent::setUp();

        // Create admin and regular user
        $this->admin = User::factory()->create(['is_admin' => true]);
        $this->user = User::factory()->create(['is_admin' => false]);

        // Create room structure
        $room = Room::factory()->create();
        $block = Block::factory()->create(['room_id' => $room->id]);
        $row = Row::factory()->create(['block_id' => $block->id]);
        $seat = Seat::factory()->create(['row_id' => $row->id]);

        // Create event and booking with booking code
        $this->event = Event::factory()->create([
            'room_id' => $room->id,
            'starts_at' => Carbon::now()->addDays(7),
            'reservation_ends_at' => Carbon::now()->addHours(2),
            'max_tickets' => 100,
        ]);

        $this->booking = Booking::factory()->create([
            'user_id' => $this->user->id,
            'event_id' => $this->event->id,
            'seat_id' => $seat->id,
            'booking_code' => 'A7X',
            'type' => 'online',
        ]);
    }

    #[Test]
    public function admin_can_view_dashboard()
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.dashboard'));

        $response->assertOk();
    }

    #[Test]
    public function admin_can_lookup_booking_code_and_redirect_to_event()
    {
        $response = $this->actingAs($this->admin)
            ->post(route('admin.lookup-booking-code'), [
                'booking_code' => 'A7X',
            ]);

        $response->assertRedirect(route('admin.events.show', [
            'event' => $this->event->id,
            'bookingcode' => 'A7X',
        ]));
    }

    #[Test]
    public function admin_receives_error_for_invalid_booking_code()
    {
        $response = $this->actingAs($this->admin)
            ->post(route('admin.lookup-booking-code'), [
                'booking_code' => 'ZZZ',
            ]);

        $response->assertRedirect()
            ->assertSessionHasErrors(['booking_code' => 'No booking found with this code.']);
    }

    #[Test]
    public function booking_code_lookup_requires_exact_three_character_format()
    {
        $response = $this->actingAs($this->admin)
            ->post(route('admin.lookup-booking-code'), [
                'booking_code' => 'AB',
            ]);

        $response->assertSessionHasErrors('booking_code');

        $response = $this->actingAs($this->admin)
            ->post(route('admin.lookup-booking-code'), [
                'booking_code' => 'ABCD',
            ]);

        $response->assertSessionHasErrors('booking_code');
    }

    #[Test]
    public function booking_code_lookup_is_case_insensitive()
    {
        $response = $this->actingAs($this->admin)
            ->post(route('admin.lookup-booking-code'), [
                'booking_code' => 'a7x',
            ]);

        $response->assertRedirect(route('admin.events.show', [
            'event' => $this->event->id,
            'bookingcode' => 'A7X',
        ]));
    }

    #[Test]
    public function regular_users_cannot_access_admin_dashboard()
    {
        $response = $this->actingAs($this->user)
            ->get(route('admin.dashboard'));

        $response->assertStatus(403);
    }

    #[Test]
    public function regular_users_cannot_use_booking_code_lookup()
    {
        $response = $this->actingAs($this->user)
            ->post(route('admin.lookup-booking-code'), [
                'booking_code' => 'A7X',
            ]);

        $response->assertStatus(403);
    }

    #[Test]
    public function guests_cannot_access_admin_dashboard()
    {
        $response = $this->get(route('admin.dashboard'));

        $response->assertRedirect('/auth/login');
    }

    #[Test]
    public function booking_code_lookup_finds_correct_event_when_multiple_exist()
    {
        // Create another event with a different booking
        $otherRoom = Room::factory()->create();
        $otherBlock = Block::factory()->create(['room_id' => $otherRoom->id]);
        $otherRow = Row::factory()->create(['block_id' => $otherBlock->id]);
        $otherSeat = Seat::factory()->create(['row_id' => $otherRow->id]);

        $otherEvent = Event::factory()->create([
            'room_id' => $otherRoom->id,
            'starts_at' => Carbon::now()->addDays(14),
            'reservation_ends_at' => Carbon::now()->addHours(2),
            'max_tickets' => 100,
        ]);

        Booking::factory()->create([
            'user_id' => $this->user->id,
            'event_id' => $otherEvent->id,
            'seat_id' => $otherSeat->id,
            'booking_code' => 'B3X',
            'type' => 'online',
        ]);

        // Lookup first booking code
        $response = $this->actingAs($this->admin)
            ->post(route('admin.lookup-booking-code'), [
                'booking_code' => 'A7X',
            ]);

        $response->assertRedirect(route('admin.events.show', [
            'event' => $this->event->id,
            'bookingcode' => 'A7X',
        ]));

        // Lookup second booking code
        $response = $this->actingAs($this->admin)
            ->post(route('admin.lookup-booking-code'), [
                'booking_code' => 'B3X',
            ]);

        $response->assertRedirect(route('admin.events.show', [
            'event' => $otherEvent->id,
            'bookingcode' => 'B3X',
        ]));
    }

    #[Test]
    public function sidebar_events_stay_a_list_when_served_from_a_serializing_cache()
    {
        config(['cache.default' => 'file']);
        Event::factory()->create(['name' => 'Sidebar Event', 'starts_at' => Carbon::now()->addWeek()]);

        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk();
        $cached = $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk();

        $events = $cached->getOriginalContent()->getData()['page']['props']['sidebarEvents'];
        Cache::forget(Event::sidebarCacheKey());

        $this->assertIsArray($events);
        $this->assertTrue(array_is_list($events));
        $this->assertContains('Sidebar Event', array_column($events, 'name'));
    }

    #[Test]
    public function the_events_page_does_not_replace_the_sidebar_events()
    {
        Event::factory()->create(['name' => 'Past Event', 'starts_at' => now()->subDay(), 'room_id' => $this->event->room_id]);

        $props = $this->actingAs($this->admin)->get(route('admin.events.index'))->assertOk()
            ->getOriginalContent()->getData()['page']['props'];

        $this->assertContains('Past Event', array_column($props['events'], 'name'));
        $this->assertNotContains('Past Event', array_column($props['sidebarEvents'], 'name'));
    }

    #[Test]
    public function creating_an_event_invalidates_the_sidebar_cache()
    {
        $staleKey = Event::sidebarCacheKey();

        Event::factory()->create();

        $this->assertNotSame($staleKey, Event::sidebarCacheKey());
    }

    #[Test]
    public function updating_an_event_invalidates_the_sidebar_cache()
    {
        $staleKey = Event::sidebarCacheKey();

        $this->event->update(['name' => 'Renamed Event']);

        $this->assertNotSame($staleKey, Event::sidebarCacheKey());
    }

    #[Test]
    public function updating_a_field_the_sidebar_does_not_show_keeps_the_sidebar_cache()
    {
        $key = Event::sidebarCacheKey();

        $this->event->update(['notifications_sent' => ['reminder']]);

        $this->assertSame($key, Event::sidebarCacheKey());
    }

    #[Test]
    public function deleting_an_event_invalidates_the_sidebar_cache()
    {
        $staleKey = Event::sidebarCacheKey();

        $this->event->delete();

        $this->assertNotSame($staleKey, Event::sidebarCacheKey());
    }

    #[Test]
    public function deleting_a_room_invalidates_the_sidebar_cache_for_its_cascaded_events()
    {
        $staleKey = Event::sidebarCacheKey();

        $this->event->room->delete();

        $this->assertNotSame($staleKey, Event::sidebarCacheKey());
    }

    #[Test]
    public function a_cache_fill_that_started_before_an_invalidation_is_not_served()
    {
        $keyReadBeforeTheQuery = Event::sidebarCacheKey();

        Event::factory()->create(['name' => 'New Event', 'starts_at' => Carbon::now()->addWeek()]);
        Cache::put($keyReadBeforeTheQuery, [['id' => 0, 'name' => 'Stale Event', 'starts_at' => null]], 600);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk();
        $names = array_column($response->getOriginalContent()->getData()['page']['props']['sidebarEvents'], 'name');

        $this->assertContains('New Event', $names);
        $this->assertNotContains('Stale Event', $names);
    }

    #[Test]
    public function the_sidebar_refreshes_when_its_first_event_starts_before_the_next_half_hour()
    {
        $this->travelTo(Carbon::parse('2026-01-05 10:00:00'));
        Event::factory()->create(['name' => 'Starts Soon', 'starts_at' => Carbon::parse('2026-01-05 10:05:00')]);

        $sidebarNames = fn () => array_column(
            $this->actingAs($this->admin)->get(route('admin.dashboard'))->getOriginalContent()->getData()['page']['props']['sidebarEvents'],
            'name'
        );

        $this->assertContains('Starts Soon', $sidebarNames());

        $this->travelTo(Carbon::parse('2026-01-05 10:06:00'));

        $this->assertNotContains('Starts Soon', $sidebarNames());
    }
}
