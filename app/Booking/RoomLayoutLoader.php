<?php

namespace App\Booking;

use App\Models\Block;
use App\Models\Booking;
use App\Models\Room;
use App\Models\Row;
use App\Models\Seat;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class RoomLayoutLoader
{
    private const GENERATION_KEY = 'room_layout.generation';

    /**
     * $fresh skips the cache, for callers that write bookings from what they read.
     *
     * @return array{seating: Collection, stage: Collection, marker: Collection}
     */
    public function blockGroups(Room $room, bool $fresh = false): array
    {
        $flat = collect($this->layoutRows($room->id, $fresh))->map(fn (array $r) => (object) $r);

        $seatsByRow = Seat::hydrate($flat->whereNotNull('seat_id')->map(fn ($r) => [
            'id' => $r->seat_id, 'row_id' => $r->row_id, 'label' => $r->seat_label, 'number' => $r->seat_number,
        ])->all())->groupBy('row_id');

        $rowsByBlock = Row::hydrate($flat->whereNotNull('row_id')->unique('row_id')->map(fn ($r) => [
            'id' => $r->row_id, 'block_id' => $r->id, 'name' => $r->row_name, 'order' => $r->row_order, 'alignment' => $r->row_alignment,
        ])->values()->all())
            ->each(fn (Row $row) => $row->setRelation('seats', $seatsByRow[$row->id] ?? new Collection))
            ->groupBy('block_id');

        $blocks = Block::hydrate($flat->unique('id')->map(fn ($r) => Arr::only((array) $r, [
            'id', 'room_id', 'name', 'type', 'position_x', 'position_y', 'rotation', 'colspan', 'rowspan', 'order',
        ]))->values()->all())
            ->each(fn (Block $block) => $block->setRelation('rows', $rowsByBlock[$block->id] ?? new Collection));

        return [
            'seating' => $blocks->where('type', 'seating')->values(),
            'stage' => $blocks->where('type', 'stage')->values(),
            'marker' => $blocks->whereIn('type', ['entrance', 'comment'])->values(),
        ];
    }

    /** Cached as plain arrays, since cache.serializable_classes is off. */
    private function layoutRows(int $roomId, bool $fresh): array
    {
        $query = fn () => DB::table('blocks')
            ->leftJoin('rows', 'rows.block_id', '=', 'blocks.id')
            ->leftJoin('seats', 'seats.row_id', '=', 'rows.id')
            ->where('blocks.room_id', $roomId)
            ->orderBy('blocks.order')->orderBy('blocks.id')
            ->orderBy('rows.order')->orderBy('rows.id')
            ->orderBy('seats.number')->orderBy('seats.id')
            ->get([
                'blocks.id', 'blocks.room_id', 'blocks.name', 'blocks.type', 'blocks.position_x', 'blocks.position_y',
                'blocks.rotation', 'blocks.colspan', 'blocks.rowspan', 'blocks.order',
                'rows.id as row_id', 'rows.name as row_name', 'rows.order as row_order', 'rows.alignment as row_alignment',
                'seats.id as seat_id', 'seats.label as seat_label', 'seats.number as seat_number',
            ])
            ->map(fn ($r) => (array) $r)
            ->all();

        if ($fresh) {
            return $query();
        }

        return rescue(function () use ($roomId, $query) {
            // Read before querying, so a fill racing an invalidation writes to a dead key.
            $generation = Cache::get(self::GENERATION_KEY);

            if ($generation === null && ! Cache::add(self::GENERATION_KEY, $generation = Str::uuid()->toString())) {
                return $query();
            }

            return Cache::remember("room_layout.{$roomId}.{$generation}", now()->addDay(), $query);
        }, $query);
    }

    /**
     * After commit, so a concurrent fill can't cache pre-commit rows under the new key.
     * Never throws: the layout change is already committed.
     */
    public static function invalidate(): void
    {
        DB::afterCommit(function () {
            if (! rescue(fn () => Cache::forever(self::GENERATION_KEY, Str::uuid()->toString()), false)
                && ! rescue(fn () => Cache::forget(self::GENERATION_KEY) || ! Cache::has(self::GENERATION_KEY), false)) {
                Log::warning('Could not invalidate cached room layouts; seat maps may be stale for up to a day.');
            }
        });
    }

    /** Same seat_label as Booking::withSeatLabel(), but from the already loaded seat map. */
    public function attachSeatLabels(iterable $bookings, Collection $blocks): void
    {
        $labels = [];
        foreach ($blocks as $block) {
            foreach ($block->rows as $row) {
                foreach ($row->seats as $seat) {
                    $labels[$seat->id] = "{$block->name} - {$row->name} - Seat {$seat->label}";
                }
            }
        }

        foreach ($bookings as $booking) {
            $booking->seat_label = $labels[$booking->seat_id] ?? null;
        }
    }
}
