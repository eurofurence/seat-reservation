<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PageStatsTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function page_stats_count_every_query_of_the_page()
    {
        $admin = User::factory()->admin()->create();

        // Start the request with a fresh scope and query log, like a real request.
        $this->app->forgetScopedInstances();
        DB::flushQueryLog();
        DB::enableQueryLog();

        // The admin dashboard also resolves ShareAdminData's sidebar events late.
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pageStats.queries', count(DB::getQueryLog()))
                ->whereType('pageStats.ms', 'integer')
                ->whereType('pageStats.sql_percent', 'integer'));
    }
}
