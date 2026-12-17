<?php

namespace App\Models;

use App\Booking\RoomLayoutLoader;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Row extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $guarded = [];

    protected $fillable = [
        'block_id',
        'name',
        'order',
        'seats_count',
        'custom_seat_count',
        'alignment',
    ];

    protected $casts = [
        'order' => 'integer',
        'alignment' => 'string',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => RoomLayoutLoader::invalidate());
        static::deleted(fn () => RoomLayoutLoader::invalidate());
    }

    public function block()
    {
        return $this->belongsTo(Block::class);
    }

    public function seats()
    {
        return $this->hasMany(Seat::class)->orderBy('number');
    }
}
