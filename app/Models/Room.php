<?php

namespace App\Models;

use App\Booking\RoomLayoutLoader;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $fillable = [
        'name',
        'stage_x',
        'stage_y',
    ];

    protected $casts = [
        'stage_x' => 'integer',
        'stage_y' => 'integer',
    ];

    protected static function booted(): void
    {
        // The DB cascade to events skips Event's model events.
        static::deleted(function () {
            Event::invalidateSidebarCache();
            RoomLayoutLoader::invalidate();
        });
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(Block::class)->seating()->orderBy('order');
    }

    public function stageBlocks(): HasMany
    {
        return $this->hasMany(Block::class)->stage()->orderBy('order');
    }

    public function markerBlocks(): HasMany
    {
        return $this->hasMany(Block::class)->marker()->orderBy('order');
    }

    public function allBlocks(): HasMany
    {
        return $this->hasMany(Block::class)->orderBy('order');
    }

    // Total bookable seats in this room (seating blocks only, stage blocks excluded)
    public static function totalSeatsCount(?int $roomId): int
    {
        return self::seatCounts([$roomId])[$roomId] ?? 0;
    }

    /** @return array<int, int> room id => bookable seat count */
    public static function seatCounts(array $roomIds): array
    {
        return Seat::join('rows', 'seats.row_id', '=', 'rows.id')
            ->join('blocks', 'rows.block_id', '=', 'blocks.id')
            ->where('blocks.type', 'seating')
            ->whereIn('blocks.room_id', $roomIds)
            ->groupBy('blocks.room_id')
            ->selectRaw('blocks.room_id, count(*) as seat_count')
            ->pluck('seat_count', 'room_id')
            ->all();
    }
}
