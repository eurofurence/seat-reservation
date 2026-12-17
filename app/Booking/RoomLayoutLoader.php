<?php

namespace App\Booking;

use App\Models\Booking;
use App\Models\Event;
use App\Models\Room;
use Illuminate\Database\Eloquent\Collection;

class RoomLayoutLoader
{
    /**
     * Shared room/blocks/stageBlocks/bookedSeats loading for the seat-layout map,
     * used by the event show, import preview and customer seat-selection pages.
     */
    public function load(Event $event): array
    {
        $room = $event->room;

        $bookedSeats = Booking::where('event_id', $event->id)
            ->pluck('seat_id')
            ->toArray();

        return [$room, $this->blocks($room), $this->stageBlocks($room), $bookedSeats];
    }

    /**
     * The seat-map block groups from a single blocks query, partitioned by type.
     *
     * @return array{seating: Collection, stage: Collection, marker: Collection}
     */
    public function blockGroups(Room $room): array
    {
        $blocks = $room->allBlocks()
            ->select('id', 'room_id', 'name', 'type', 'position_x', 'position_y', 'rotation', 'colspan', 'rowspan', 'order')
            ->with(['rows' => function ($query) {
                $query->select('id', 'block_id', 'name', 'order', 'alignment')
                    ->orderBy('order')
                    ->with(['seats' => function ($q) {
                        $q->select('id', 'row_id', 'label', 'number')->orderBy('number');
                    }]);
            }])
            ->get();

        return [
            'seating' => $blocks->where('type', 'seating')->values(),
            'stage' => $blocks->where('type', 'stage')->values(),
            'marker' => $blocks->whereIn('type', ['entrance', 'comment'])->values(),
        ];
    }

    /**
     * Seating blocks with rows and seats, selecting only the fields the seat map renders.
     */
    public function blocks(Room $room): Collection
    {
        return $room->blocks()
            ->select('id', 'room_id', 'name', 'position_x', 'position_y', 'rotation', 'colspan', 'rowspan', 'order')
            ->with(['rows' => function ($query) {
                $query->select('id', 'block_id', 'name', 'order', 'alignment')
                    ->orderBy('order');
                $query->with(['seats' => function ($q) {
                    $q->select('id', 'row_id', 'label', 'number')
                        ->orderBy('number');
                }]);
            }])
            ->orderBy('order')
            ->get();
    }

    public function stageBlocks(Room $room): Collection
    {
        return $room->stageBlocks()
            ->select('id', 'room_id', 'name', 'position_x', 'position_y', 'colspan', 'rowspan', 'order')
            ->orderBy('order')
            ->get();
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
