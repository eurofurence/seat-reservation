<?php

namespace Tests\Feature;

use App\Booking\RoomLayoutLoader;
use App\Booking\SeatAssigner;
use App\Models\Block;
use App\Models\Room;
use App\Models\Row;
use App\Models\Seat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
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

    #[Test]
    public function a_failing_cache_falls_back_to_the_database()
    {
        Cache::shouldReceive('get')->andThrow(new \RuntimeException('cache down'));

        $this->assertSame(3, $this->seatCount());
    }

    #[Test]
    public function a_generation_that_cannot_be_written_is_forgotten()
    {
        Cache::shouldReceive('forever')->andReturn(false);
        Cache::shouldReceive('forget')->once()->andReturn(true);
        Log::shouldReceive('warning')->never();

        RoomLayoutLoader::invalidate();
    }

    #[Test]
    public function a_forgotten_generation_makes_the_next_load_fresh()
    {
        $this->assertSame(3, $this->seatCount());

        DB::table('seats')->insert(['row_id' => $this->block->rows()->first()->id, 'number' => 9, 'label' => '9']);
        Cache::forget('room_layout.generation');

        $this->assertSame(4, $this->seatCount());
    }

    #[Test]
    public function failing_to_write_and_to_forget_the_generation_is_logged()
    {
        Cache::shouldReceive('forever')->andReturn(false);
        Cache::shouldReceive('forget')->andReturn(false);
        Cache::shouldReceive('has')->andReturn(true);
        Log::shouldReceive('warning')->once();

        RoomLayoutLoader::invalidate();
    }

    #[Test]
    public function without_a_storable_generation_the_layout_is_read_from_the_database_uncached()
    {
        Cache::shouldReceive('get')->andReturn(null);
        Cache::shouldReceive('add')->andReturn(false);
        Cache::shouldReceive('remember')->never();

        $this->assertSame(3, $this->seatCount());
    }

    #[Test]
    public function seat_assignment_reads_the_layout_fresh_even_if_the_cache_is_stale()
    {
        $this->seatCount();
        DB::table('blocks')->where('id', $this->block->id)->update(['name' => 'Renamed']);

        $names = array_keys(app(SeatAssigner::class)->seatIdsByName($this->room));

        $this->assertStringStartsWith('renamed|', $names[0]);
    }
}
