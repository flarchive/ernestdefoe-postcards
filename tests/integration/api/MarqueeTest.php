<?php

declare(strict_types=1);

namespace ErnestDefoe\Postcards\Tests\integration\api;

use Carbon\Carbon;
use ErnestDefoe\Postcards\Tests\integration\PostcardsTestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * A discussion linked to a Marquee title carries that title's backdrop, so
 * its card can show the title's art (Forogramero, Discuss d/40540/4). Read
 * from what Marquee stored, with no extra query and nothing fetched.
 */
class MarqueeTest extends PostcardsTestCase
{
    protected array $alsoEnable = ['ernestdefoe-marquee'];

    private const INCLUDE = 'user,lastPostedUser,tags,marqueeMedia';

    private function linkTo(int $discussionId, int $mediaId, ?array $backdrops = null): void
    {
        $this->database()->table('discussions')->where('id', $discussionId)->update([
            'marquee_media_id' => $mediaId,
            'marquee_backdrops' => $backdrops === null ? null : json_encode($backdrops),
        ]);
    }

    private function media(int $id, ?string $backdrop): void
    {
        $this->database()->table('marquee_media')->insert([
            'id' => $id, 'kind' => 'movie', 'external_id' => (string) (438630 + $id), 'title' => "Dune $id", 'year' => 2021,
            'poster' => '/poster'.$id.'.jpg', 'data' => json_encode(['backdrop' => $backdrop]), 'fetched_at' => Carbon::now(),
        ]);
    }

    /** @return array<string, mixed> the discussion's attributes in the list */
    private function listed(int $discussionId): array
    {
        foreach ($this->json($this->get('/api/discussions', null, ['include' => self::INCLUDE]))['data'] as $row) {
            if ((int) $row['id'] === $discussionId) {
                return $row['attributes'];
            }
        }

        return [];
    }

    #[Test]
    public function a_linked_title_sends_its_stored_backdrop(): void
    {
        $this->media(1, '/zRKQW58MBEY078AxkHxEJzUskCl.jpg');
        $id = $this->start(2, 'Dune (2021)', 'Thoughts on the film?');
        $this->linkTo($id, 1);

        $this->assertSame('/zRKQW58MBEY078AxkHxEJzUskCl.jpg', $this->listed($id)['postcardsBackdrop']);
    }

    #[Test]
    public function the_discussions_own_background_wins_and_none_means_none(): void
    {
        $this->media(1, '/stored.jpg');
        $this->media(2, '/stored2.jpg');
        $own = $this->start(2, 'Own background', 'x');
        $none = $this->start(2, 'No background', 'y');
        $this->linkTo($own, 1, ['1' => 'marquee-backdrops/abc.webp']);
        $this->linkTo($none, 2, ['2' => 'none']);

        $this->assertStringEndsWith('/assets/marquee-backdrops/abc.webp', (string) $this->listed($own)['postcardsBackdrop']);
        $this->assertNull($this->listed($none)['postcardsBackdrop']);
    }

    #[Test]
    public function a_discussion_without_a_title_has_no_backdrop(): void
    {
        $id = $this->start(2, 'Plain', 'Words');

        $this->assertNull($this->listed($id)['postcardsBackdrop'] ?? null);
    }

    #[Test]
    public function the_list_costs_the_same_for_one_linked_discussion_or_twenty(): void
    {
        $count = function (?int $as): int {
            $this->get('/api/discussions', $as, ['include' => self::INCLUDE]);
            $n = 0;
            $this->database()->listen(function () use (&$n): void {
                $n++;
            });
            $this->get('/api/discussions', $as, ['include' => self::INCLUDE]);

            return $n;
        };

        $this->media(1, '/b1.jpg');
        $this->linkTo($this->start(2, 'Title 0', 'x'), 1);
        $before = [$count(null), $count(1)];

        for ($i = 2; $i <= 20; $i++) {
            $this->media($i, "/b$i.jpg");
            $this->linkTo($this->start(2, "Title $i", 'x'), $i);
        }
        $after = [$count(null), $count(1)];

        $this->assertSame($before, $after);
    }
}
