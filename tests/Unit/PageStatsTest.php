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
        $this->assertEqualsWithDelta(25, $summary['sql_percent'], 2);
    }
}
