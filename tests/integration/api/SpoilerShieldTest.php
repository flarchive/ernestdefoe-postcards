<?php

declare(strict_types=1);

namespace ErnestDefoe\Postcards\Tests\integration\api;

use Carbon\Carbon;
use ErnestDefoe\Postcards\Tests\integration\PostcardsTestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * 🚨 With Spoiler Shield, a discussion it gates for the viewer gives no cover
 * and no excerpt. Spoiler Shield redacts gated discussions in the API response
 * by allow-list, so the card object goes with everything else; this proves it
 * on the raw bytes, for a guest (who is behind on every work).
 */
class SpoilerShieldTest extends PostcardsTestCase
{
    protected array $alsoEnable = ['ernestdefoe-spoiler-shield'];

    #[Test]
    public function a_gated_discussion_shows_no_cover_or_excerpt_to_a_reader_who_is_behind(): void
    {
        $now = Carbon::now();
        $this->database()->table('spoiler_works')->insert(['id' => 1, 'title' => 'The Long Road', 'kind' => 'book', 'steps' => json_encode(['Ch 1', 'Ch 2', 'Ch 3', 'Ch 4']), 'created_at' => $now, 'updated_at' => $now]);
        $gated = $this->start(2, 'Chapter four', "Mira was the masked archer\n\n![x](https://example.com/ending.jpg)");
        $open = $this->start(2, 'General chat', "Hello\n\n![x](https://example.com/open.jpg)");
        $this->database()->table('discussions')->where('id', $gated)->update(['spoiler_work' => 'w:1', 'spoiler_position' => 4, 'spoiler_label' => 'Ch 4']);

        $body = (string) $this->get('/api/discussions')->getBody();

        $this->assertStringNotContainsString('ending.jpg', $body);
        $this->assertStringNotContainsString('masked archer', $body);
        $this->assertSame('https://example.com/open.jpg', $this->cardInList($open)['url'] ?? null, 'Ungated discussions keep their cards.');
    }
}
