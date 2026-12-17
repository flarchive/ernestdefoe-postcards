<?php

namespace ErnestDefoe\Postcards\Console;

use Carbon\Carbon;
use ErnestDefoe\Postcards\Seen;
use ErnestDefoe\Postcards\Views\ViewCounter;
use Illuminate\Console\Command;

/**
 * Forgets views older than the counting window, hourly, in batches of 5,000 so
 * a busy forum's first prune never holds a long lock.
 */
class PruneSeenCommand extends Command
{
    protected $signature = 'postcards:prune';

    protected $description = 'Forget Postcards views older than the counting window.';

    public function handle(): int
    {
        $before = Carbon::now()->subMinutes(ViewCounter::WINDOW_MINUTES * 2);

        do {
            $deleted = Seen::query()->where('seen_at', '<', $before)->limit(5000)->delete();
        } while ($deleted === 5000);

        return self::SUCCESS;
    }
}
