<?php

declare(strict_types=1);

namespace ErnestDefoe\Postcards\Tests\integration\api;

use ErnestDefoe\Postcards\Tests\integration\PostcardsTestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * 🚨 The discussion list costs the same number of queries for 1 discussion or
 * 20, for a guest and an admin: the cards are one eager load.
 */
class QueryCountTest extends PostcardsTestCase
{
    private function queries(?int $as): int
    {
        $this->get('/api/discussions', $as); // warm settings and permissions
        $count = 0;
        $this->database()->listen(function () use (&$count): void {
            $count++;
        });
        $response = $this->get('/api/discussions', $as, ['include' => 'user,lastPostedUser,tags']);
        $this->assertSame(200, $response->getStatusCode(), substr((string) $response->getBody(), 0, 1000));

        return $count;
    }

    #[Test]
    public function the_list_costs_the_same_for_one_discussion_or_twenty(): void
    {
        $this->start(2, 'First', '![a](https://example.com/0.jpg) words');
        $before = [$this->queries(null), $this->queries(1)];

        for ($i = 1; $i < 20; $i++) {
            $this->start(2, "Discussion $i", "![a](https://example.com/$i.jpg) words $i");
        }
        $after = [$this->queries(null), $this->queries(1)];

        $this->assertSame($before, $after, 'The list costs more queries with more discussions: an N+1 crept in.');
        $this->assertCount(20, $this->json($this->get('/api/discussions'))['data']);
    }
}
