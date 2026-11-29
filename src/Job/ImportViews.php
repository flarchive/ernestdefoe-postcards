<?php

namespace ErnestDefoe\Postcards\Job;

use ErnestDefoe\Postcards\Views\ViewImporter;
use Illuminate\Contracts\Queue\Queue;
use Psr\Log\LoggerInterface;

/**
 * Copies FoF or michaelbelgium Discussion Views totals into Postcards'
 * counter, 500 discussions at a time (Views\ViewImporter). Only queued when
 * their column exists (Api\DiscussionEndpoints checks).
 */
class ImportViews extends ChunkedJob
{
    public function handle(ViewImporter $importer, Queue $queue, LoggerInterface $log): void
    {
        $this->work(fn (int $after) => $importer->chunk($after), $queue, $log);
    }
}
