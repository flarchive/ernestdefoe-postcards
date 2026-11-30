<?php

namespace ErnestDefoe\Postcards\Console;

use ErnestDefoe\Postcards\Cover\Rebuilder;
use Illuminate\Console\Command;

/**
 * php flarum postcards:rebuild: pick every discussion's cover and excerpt
 * again, right here rather than queued, for boards too big for the admin
 * button. Same chunks of 200 as the queued job.
 */
class RebuildCommand extends Command
{
    protected $signature = 'postcards:rebuild';

    protected $description = 'Pick every discussion\'s cover and excerpt again, 200 discussions at a time.';

    public function handle(Rebuilder $rebuilder): int
    {
        $after = 0;
        $chunks = 0;

        do {
            $after = $rebuilder->chunk($after);
            $chunks++;
        } while ($after !== null);

        $this->info("Done: $chunks chunk(s) of up to ".Rebuilder::CHUNK.' discussions.');

        return self::SUCCESS;
    }
}
