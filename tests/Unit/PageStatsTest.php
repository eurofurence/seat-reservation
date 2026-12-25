<?php

namespace Tests\Unit;

use App\Support\PageStats;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class PageStatsTest extends TestCase
{
    #[Test]
    public function summary_reports_duration_query_count_and_sql_share()
    {
        $stats = new PageStats;
        $stats->recordQuery(30);
        $stats->recordQuery(20);

        $summary = $stats->summary(Request::create('/', server: ['REQUEST_TIME_FLOAT' => microtime(true) - 0.2]));

        $this->assertSame(2, $summary['queries']);
        $this->assertGreaterThanOrEqual(200, $summary['ms']);
        // 50ms of SQL out of the measured duration; delta 1 covers the rounding of both values.
        $this->assertEqualsWithDelta(50 / $summary['ms'] * 100, $summary['sql_percent'], 1);
    }
}
