<?php

namespace ErnestDefoe\Postcards\Job;

use Flarum\Queue\AbstractJob;
use Illuminate\Contracts\Queue\Queue;
use Illuminate\Queue\SyncQueue;
use Psr\Log\LoggerInterface;

/**
 * A job that works through the discussions one chunk at a time.
 *
 * With a queue worker, each job does ONE chunk and queues the next, so no job
 * runs for long. On the sync queue (Flarum's default) queueing the next chunk
 * would run it nested inside this one, holding every chunk in memory, so the
 * chunks run one after another in a loop instead, for at most
 * BUDGET_SECONDS; what's left is logged with how to finish it.
 */
abstract class ChunkedJob extends AbstractJob
{
    public const BUDGET_SECONDS = 20;

    final public function __construct(public int $afterId = 0)
    {
    }

    /**
     * @param callable(int): ?int $chunk does the chunk after an id; returns the last id done, or null when finished
     */
    protected function work(callable $chunk, Queue $queue, LoggerInterface $log): void
    {
        $inline = $queue instanceof SyncQueue;
        $started = microtime(true);
        $after = $this->afterId;

        do {
            $after = $chunk($after);
        } while ($after !== null && $inline && microtime(true) - $started < self::BUDGET_SECONDS);

        if ($after === null) {
            return;
        }

        if ($inline) {
            $log->warning('[postcards] '.static::class.' stopped after '.self::BUDGET_SECONDS." s on the sync queue, after discussion $after. Run `php flarum postcards:rebuild`, or use a queue worker.");

            return;
        }

        $queue->push(new static($after));
    }
}
