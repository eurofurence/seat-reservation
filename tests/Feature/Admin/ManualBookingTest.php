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
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ManualBookingTest extends TestCase
{
    use RefreshDatabase;

    protected Event $event;

    protected Collection $seats;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());

        $room = Room::factory()->create();
        $block = Block::factory()->create(['room_id' => $room->id]);
        $row = Row::factory()->create(['block_id' => $block->id]);
        $this->seats = Seat::factory()->count(2)->create(['row_id' => $row->id]);

        $this->event = Event::factory()->create([
            'room_id' => $room->id,
            'starts_at' => Carbon::now()->addDays(1),
            'reservation_ends_at' => Carbon::now()->addHours(1),
            'max_tickets' => 50,
        ]);
    }

    #[Test]
    public function admin_can_create_manual_booking()
    {
        $this->post(route('admin.events.manual-booking', $this->event->id), [
            'guest_name' => 'John Doe',
            'comment' => 'Amazing User',
            'seat_ids' => [$this->seats[0]->id, $this->seats[1]->id],
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('bookings', [
            'event_id' => $this->event->id,
            'seat_id' => $this->seats[0]->id,
            'name' => 'John Doe',
            'comment' => 'Amazing User',
            'type' => 'admin',
            'user_id' => null,
        ]);
        $this->assertEquals(2, Booking::where('event_id', $this->event->id)->count());
    }

    #[Test]
    public function manual_booking_requires_guest_name()
    {
        $this->post(route('admin.events.manual-booking', $this->event->id), [
            'guest_name' => '',
            'seat_ids' => [$this->seats[0]->id],
        ])->assertSessionHasErrors(['guest_name']);
    }

    #[Test]
    public function cannot_double_book_same_seat()
    {
        Booking::factory()->create([
            'event_id' => $this->event->id,
            'seat_id' => $this->seats[0]->id,
            'type' => 'admin',
        ]);

        $this->post(route('admin.events.manual-booking', $this->event->id), [
            'guest_name' => 'Guest',
            'seat_ids' => [$this->seats[0]->id],
        ])
            ->assertRedirect()
            ->assertSessionHas('error', 'One or more selected seats are already booked.');

        $this->assertEquals(1, Booking::count());
    }
}
