<?php

namespace App\Http\Middleware;

use App\Models\Event;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;

class ShareAdminData
{
    public function handle(Request $request, Closure $next)
    {
        // Sidebar events, cached as arrays since cache.serializable_classes is off.
        Inertia::share([
            'sidebarEvents' => function () {
                $key = Event::sidebarCacheKey();
                $events = Cache::get($key);

                if ($events === null) {
                    $events = Event::select('id', 'name', 'starts_at')
                        ->where('starts_at', '>', Carbon::now())
                        ->orderBy('starts_at')
                        ->orderBy('id')
                        ->limit(10)
                        ->get()
                        ->toArray();

                    Cache::put($key, $events, $this->secondsUntilExpiry($events));
                }

                return $events;
            },
        ]);

        return $next($request);
    }

    /** Next half hour, or the first event's start if sooner. */
    private function secondsUntilExpiry(array $events): int
    {
        $now = Carbon::now();
        $expiresAt = $now->copy()->minute($now->minute < 30 ? 30 : 0)->second(0);
        if ($now->minute >= 30) {
            $expiresAt->addHour();
        }

        if ($events !== []) {
            $expiresAt = $expiresAt->min(Carbon::parse($events[0]['starts_at']));
        }

        return max(1, (int) $now->diffInSeconds($expiresAt));
    }
}
