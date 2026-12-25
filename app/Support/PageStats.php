<?php

namespace App\Support;

use Illuminate\Http\Request;

/** Per-request timing for the footer. Registered as scoped, so Octane resets it every request. */
class PageStats
{
    private int $queries = 0;

    private float $sqlMilliseconds = 0;

    public function recordQuery(float $milliseconds): void
    {
        $this->queries++;
        $this->sqlMilliseconds += $milliseconds;
    }

    /** @return array{ms: int, queries: int, sql_percent: int} */
    public function summary(Request $request): array
    {
        // Not LARAVEL_START: under Octane that is set once per worker.
        $started = (float) ($request->server('REQUEST_TIME_FLOAT') ?? microtime(true));
        $milliseconds = max((microtime(true) - $started) * 1000, 0.001);

        return [
            'ms' => (int) round($milliseconds),
            'queries' => $this->queries,
            'sql_percent' => (int) round(min($this->sqlMilliseconds / $milliseconds, 1) * 100),
        ];
    }
}
