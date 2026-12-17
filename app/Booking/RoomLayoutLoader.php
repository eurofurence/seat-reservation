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
use Illuminate\Support\Str;

class RoomLayoutLoader
{
    private const GENERATION_KEY = 'room_layout.generation';

    /**
     * The seat-map block groups from a single blocks query, partitioned by type.
     *
     * @return array{seating: Collection, stage: Collection, marker: Collection}
     */
    public function blockGroups(Room $room): array
    {
        $flat = collect($this->layoutRows($room->id))->map(fn (array $r) => (object) $r);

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

    /**
     * The room's blocks, rows and seats as flat rows from one joined query, cached as plain
     * arrays (cache.serializable_classes is off) until the next layout change.
     */
    private function layoutRows(int $roomId): array
    {
        // Read before querying, so a fill racing an invalidation writes to a dead key.
        $key = "room_layout.{$roomId}.".Cache::get(self::GENERATION_KEY, 'initial');

        return Cache::remember($key, now()->addDay(), fn () => DB::table('blocks')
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
            ->all());
    }

    /**
     * Drops every room's cached layout once the current transaction commits, so a concurrent
     * fill can't cache pre-commit rows under the new key. Best effort: a cache failure must
     * not fail the layout change itself.
     */
    public static function invalidate(): void
    {
        DB::afterCommit(fn () => rescue(fn () => Cache::forever(self::GENERATION_KEY, Str::uuid()->toString())));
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
