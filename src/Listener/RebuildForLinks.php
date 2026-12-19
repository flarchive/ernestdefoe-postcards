<?php

namespace ErnestDefoe\Postcards\Listener;

use ErnestDefoe\Postcards\Job\RebuildCards;
use Flarum\Settings\Event\Saved;
use Illuminate\Contracts\Queue\Queue;

/**
 * Turning on link preview covers rebuilds every card once, so discussions
 * written before Postcards kept first links get theirs too.
 */
class RebuildForLinks
{
    public function __construct(private Queue $queue)
    {
    }

    public function handle(Saved $event): void
    {
        if (in_array($event->settings['ernestdefoe-postcards.link_previews'] ?? null, ['1', 1, true], true)) {
            $this->queue->push(new RebuildCards());
        }
    }
}
