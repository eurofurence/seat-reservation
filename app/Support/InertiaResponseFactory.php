<?php

namespace App\Support;

use Inertia\Response;
use Inertia\ResponseFactory;

class InertiaResponseFactory extends ResponseFactory
{
    /**
     * Added as the last page prop, so it is resolved after every other prop and its queries.
     * always(): partial reloads include it too.
     */
    public function render($component, $props = []): Response
    {
        return parent::render($component, $props)
            ->with('pageStats', $this->always(fn () => app(PageStats::class)->summary(request())));
    }
}
