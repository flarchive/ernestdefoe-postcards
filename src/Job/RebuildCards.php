<?php

namespace ErnestDefoe\Postcards\Job;

use ErnestDefoe\Postcards\Cover\Rebuilder;
use Illuminate\Contracts\Queue\Queue;
use Psr\Log\LoggerInterface;

/**
 * Picks every discussion's cover and excerpt again, 200 at a time. Queued
 * when Postcards is enabled (Extend\FirstBuild) and by the admin page's
 * Rebuild button; `php flarum postcards:rebuild` runs the same chunks directly.
 */
class RebuildCards extends ChunkedJob
{
    public function handle(Rebuilder $rebuilder, Queue $queue, LoggerInterface $log): void
    {
        $this->work(fn (int $after) => $rebuilder->chunk($after), $queue, $log);
    }
}
