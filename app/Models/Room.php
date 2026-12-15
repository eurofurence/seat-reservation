<?php

namespace App\Models;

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
        static::deleted(fn () => Event::invalidateSidebarCache());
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
    public function totalSeatsCount(): int
    {
        return Seat::whereHas('row.block', function ($query) {
            $query->seating()->where('room_id', $this->id);
        })->count();
    }
}
