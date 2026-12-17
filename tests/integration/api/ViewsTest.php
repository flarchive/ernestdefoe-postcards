<?php

declare(strict_types=1);

namespace ErnestDefoe\Postcards\Tests\integration\api;

use Carbon\Carbon;
use ErnestDefoe\Postcards\Card;
use ErnestDefoe\Postcards\Tests\integration\PostcardsTestCase;
use PHPUnit\Framework\Attributes\Test;

class ViewsTest extends PostcardsTestCase
{
    #[Test]
    public function opening_a_discussion_counts_once_per_viewer_per_half_hour(): void
    {
        $id = $this->start(2, 'Garden', 'Words');

        $this->get("/api/discussions/$id");       // guest
        $this->get("/api/discussions/$id");       // same guest again: not counted
        $this->get("/api/discussions/$id", 3);    // a member
        $this->get("/api/discussions/$id", 2);    // the author: not counted
        $this->get("/api/discussions/$id", null, [], 'Googlebot/2.1 (+http://www.google.com/bot.html)');
        $this->get("/api/discussions/$id", null, [], 'Mozilla/5.0 (compatible; bingbot/2.0)');

        $this->assertSame(2, Card::query()->find($id)->view_count);
        $this->assertSame(2, $this->database()->table('postcards_seen')->count());

        // Half an hour later the same member counts again.
        $this->database()->table('postcards_seen')->update(['seen_at' => Carbon::now()->subMinutes(31)]);
        $this->get("/api/discussions/$id", 3);
        $this->assertSame(3, Card::query()->find($id)->view_count);
    }

    #[Test]
    public function nothing_is_counted_while_cards_hide_the_count(): void
    {
        $this->setting('ernestdefoe-postcards.foot_views', '0');
        $id = $this->start(2, 'Garden', 'Words');

        $this->get("/api/discussions/$id", 3);

        $this->assertSame(0, (int) Card::query()->find($id)?->view_count);
        $this->assertSame(0, $this->database()->table('postcards_seen')->count());
    }

    #[Test]
    public function no_ip_address_or_browser_is_stored(): void
    {
        $id = $this->start(2, 'Garden', 'Words');
        $this->get("/api/discussions/$id");

        $viewer = (string) $this->database()->table('postcards_seen')->value('viewer');
        $this->assertMatchesRegularExpression('/^g[0-9a-f]{32}$/', $viewer);
    }

    #[Test]
    public function the_prune_command_forgets_old_views(): void
    {
        $id = $this->start(2, 'Garden', 'Words');
        $this->database()->table('postcards_seen')->insert([
            ['discussion_id' => $id, 'viewer' => 'u3', 'seen_at' => Carbon::now()->subHours(3)],
            ['discussion_id' => $id, 'viewer' => 'u4', 'seen_at' => Carbon::now()],
        ]);

        $this->app()->getContainer()->make(\ErnestDefoe\Postcards\Console\PruneSeenCommand::class)->handle();

        $this->assertSame(['u4'], $this->database()->table('postcards_seen')->pluck('viewer')->all());
    }
}
