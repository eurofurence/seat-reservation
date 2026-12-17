<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class Event extends Model
{
    use HasFactory;

    /** Admin sidebar events (see ShareAdminData). */
    public const SIDEBAR_CACHE_KEY = 'admin.sidebar.events';

    private const SIDEBAR_GENERATION_KEY = 'admin.sidebar.events.generation';

    protected $guarded = [];

    protected $fillable = [
        'room_id',
        'name',
        'reservation_ends_at',
        'starts_at',
        'booking_starts_at',
        'tickets',
        'max_tickets',
        'notifications_sent',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'reservation_ends_at' => 'datetime',
        'booking_starts_at' => 'datetime',
        'tickets' => 'integer',
        'max_tickets' => 'integer',
        'notifications_sent' => 'array',
    ];

    protected static function booted(): void
    {
        // The sidebar only shows name and starts_at.
        static::created(fn () => self::invalidateSidebarCache());
        static::updated(fn (Event $event) => $event->wasChanged(['name', 'starts_at']) && self::invalidateSidebarCache());
        static::deleted(fn () => self::invalidateSidebarCache());
    }

    /** Read before querying, so a fill racing an invalidation writes to a dead key. */
    public static function sidebarCacheKey(): string
    {
        return self::SIDEBAR_CACHE_KEY.'.'.Cache::get(self::SIDEBAR_GENERATION_KEY, 'initial');
    }

    /** Best effort: a cache failure must not fail the save or delete that already committed. */
    public static function invalidateSidebarCache(): void
    {
        rescue(function () {
            if (! Cache::forever(self::SIDEBAR_GENERATION_KEY, Str::uuid()->toString())) {
                Log::warning('Could not invalidate the admin sidebar cache.');
            }
        });
    }

    public function isBookingOpen(): bool
    {
        return is_null($this->booking_starts_at) || $this->booking_starts_at->isPast();
    }

    // "Locked" state (see EventIndex.vue::getEventStatus) - reservation deadline has passed.
    public function isReservationClosed(): bool
    {
        return $this->reservation_ends_at !== null && $this->reservation_ends_at->isPast();
    }

    // "Completed" state (see EventIndex.vue::getEventStatus) - the event itself has already started.
    public function hasEnded(): bool
    {
        return $this->starts_at !== null && $this->starts_at->isPast();
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    // Counts how many seats are still bookable.
    //
    // An eager-loaded `bookings_count` (withCount('bookings')) is used when present.
    public function calculateTicketsLeft(?int $roomSeats = null): int
    {
        $maxTickets = $this->max_tickets ?? $this->tickets ?? 0;
        if ($maxTickets === 0) {
            // If no ticket limit is set, use seat availability
            $maxTickets = $roomSeats ?? Room::totalSeatsCount($this->room_id);
        }

        $bookedTickets = $this->bookings_count ?? $this->bookings()->count(); // Each booking = 1 ticket

        return max(0, $maxTickets - $bookedTickets);
    }
}
