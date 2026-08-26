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
        // Share upcoming events with all admin pages for the sidebar. Cached as plain arrays:
        // cache.serializable_classes is off, so cached models would come back as incomplete objects.
        Inertia::share([
            'events' => function () {
                return Cache::remember(
                    Event::SIDEBAR_CACHE_KEY,
                    $this->secondsUntilNextHalfHour(),
                    fn () => Event::select('id', 'name', 'starts_at')
                        ->where('starts_at', '>', Carbon::now())
                        ->orderBy('starts_at')
                        ->limit(10)
                        ->get()
                        ->toArray()
                );
            },
        ]);

        return $next($request);
    }

    private function secondsUntilNextHalfHour(): int
    {
        $now = Carbon::now();
        $next = $now->copy()->minute($now->minute < 30 ? 30 : 0)->second(0);
        if ($now->minute >= 30) {
            $next->addHour();
        }

        return max(1, $now->diffInSeconds($next));
    }
}
