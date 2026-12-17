<?php

namespace Tests\Feature;

use App\Booking\RoomLayoutLoader;
use App\Models\Block;
use App\Models\Room;
use App\Models\Row;
use App\Models\Seat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RoomLayoutCacheTest extends TestCase
{
    use RefreshDatabase;

    private Room $room;

    private Block $block;

    protected function setUp(): void
    {
        parent::setUp();

        $this->room = Room::factory()->create();
        $this->block = Block::factory()->seating()->create(['room_id' => $this->room->id, 'position_x' => 1, 'position_y' => 1]);
        Seat::factory()->count(3)->create(['row_id' => Row::factory()->create(['block_id' => $this->block->id])->id]);
    }

    private function seatCount(): int
    {
        return app(RoomLayoutLoader::class)->blockGroups($this->room)['seating']
            ->sum(fn ($block) => $block->rows->sum(fn ($row) => $row->seats->count()));
    }

    #[Test]
    public function a_second_load_of_the_same_room_runs_no_query()
    {
        $this->seatCount();

        DB::enableQueryLog();
        $this->assertSame(3, $this->seatCount());
        $this->assertCount(0, DB::getQueryLog());
    }

    #[Test]
    public function saving_the_layout_in_the_editor_shows_the_new_seats()
    {
        $this->assertSame(3, $this->seatCount());

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.rooms.layout.update', $this->room->id), ['blocks' => [[
                'id' => $this->block->id, 'name' => $this->block->name, 'position_x' => 1, 'position_y' => 1, 'rotation' => 0,
                'rowsData' => [['rowNumber' => 1, 'seatCount' => 5, 'isCustom' => false]],
            ]]])
            ->assertSessionHas('success');

        $this->assertSame(5, $this->seatCount());
    }

    #[Test]
    public function a_model_write_drops_the_cached_layout()
    {
        $this->assertSame(3, $this->seatCount());

        Seat::factory()->create(['row_id' => $this->block->rows()->first()->id]);

        $this->assertSame(4, $this->seatCount());
    }
}
