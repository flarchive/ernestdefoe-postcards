<?php

namespace ErnestDefoe\Postcards\Views;

use Flarum\Api\Context;
use Flarum\Discussion\Discussion;

/**
 * After-hook on the discussion Show endpoint. Opening a discussion always
 * goes through it (the first page load's server-side preload, and every
 * in-app visit), so views are counted with no extra request and no beacon.
 */
class CountView
{
    public function __construct(private ViewCounter $counter)
    {
    }

    public function __invoke(Context $context, Discussion $discussion): Discussion
    {
        $this->counter->count($discussion, $context->request);

        return $discussion;
    }
}
