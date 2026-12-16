<?php

namespace App\Support;

use Inertia\Response;
use Inertia\ResponseFactory;

class InertiaResponseFactory extends ResponseFactory
{
    /** Added as the last page prop, so it is resolved after every other prop and its queries. */
    public function render($component, $props = []): Response
    {
        return parent::render($component, $props)
            ->with('pageStats', fn () => app(PageStats::class)->summary(request()));
    }
}
