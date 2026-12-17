<?php

namespace Tests\Feature;

use App\Models\Block;
use App\Models\Booking;
use App\Models\Event;
use App\Models\Room;
use App\Models\Row;
use App\Models\Seat;
use App\Services\TelegramNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CheckFullyBookedRoomsTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function an_event_without_a_ticket_limit_is_reported_once_every_room_seat_is_booked()
    {
        $room = Room::factory()->create(['name' => 'Main Hall']);
        $row = Row::factory()->create(['block_id' => Block::factory()->create(['room_id' => $room->id])->id]);
        $seats = Seat::factory()->count(2)->create(['row_id' => $row->id]);
        $event = Event::factory()->create(['room_id' => $room->id, 'name' => 'Show', 'max_tickets' => 0, 'starts_at' => now()->addDay()]);
        $seats->each(fn ($seat) => Booking::factory()->create(['event_id' => $event->id, 'seat_id' => $seat->id]));

        $this->mock(TelegramNotificationService::class)
            ->shouldReceive('notifyRoomFullyBooked')->once()->with('Show', 'Main Hall', 2)->andReturnTrue();

        $this->artisan('notifications:check-fully-booked')->assertSuccessful();

        $this->assertSame(['room_fully_booked'], $event->fresh()->notifications_sent);
    }
}
