<?php

declare(strict_types=1);

namespace ErnestDefoe\Postcards\Tests\integration\api;

use Carbon\Carbon;
use ErnestDefoe\Postcards\Tests\integration\PostcardsTestCase;
use Flarum\Discussion\Discussion;
use PHPUnit\Framework\Attributes\Test;

/**
 * 🚨 The cover and excerpt come from the first post, so a viewer who may not
 * see that post gets neither. Checked on the raw response bytes: the picture's
 * URL and the post's words must appear nowhere a guest can read.
 */
class PrivacyTest extends PostcardsTestCase
{
    protected array $alsoEnable = ['flarum-flags', 'flarum-approval'];

    private const SECRET = 'https://example.com/secret-picture.jpg';

    private const WORDS = 'the secret words of the first post';

    private function secretDiscussion(): int
    {
        return $this->start(2, 'Secret', self::WORDS."\n\n![x](".self::SECRET.')');
    }

    private function firstPost(int $discussionId): int
    {
        return (int) Discussion::query()->whereKey($discussionId)->value('first_post_id');
    }

    private function assertGuestSeesNothingFromThePost(int $discussionId, int $canSee = 1): void
    {
        $body = (string) $this->get('/api/discussions')->getBody();

        $this->assertStringContainsString('"id":"'.$discussionId.'"', $body, 'The discussion itself is still listed.');
        $this->assertStringNotContainsString('secret-picture', $body);
        $this->assertStringNotContainsString('secret words', $body);
        $this->assertSame(self::SECRET, $this->cardInList($discussionId, $canSee)['url'] ?? null, 'Someone who may see the post still gets it.');
    }

    #[Test]
    public function a_visible_first_post_gives_its_cover_and_excerpt(): void
    {
        $id = $this->secretDiscussion();

        $card = $this->cardInList($id);
        $this->assertSame(self::SECRET, $card['url']);
        $this->assertSame(self::WORDS, $card['excerpt']);
    }

    #[Test]
    public function a_hidden_first_post_gives_nothing(): void
    {
        $id = $this->secretDiscussion();
        // Straight to the database, so the stored card still holds the cover: the gate must hold on its own.
        $this->database()->table('posts')->where('id', $this->firstPost($id))->update(['hidden_at' => Carbon::now(), 'hidden_user_id' => 1]);

        $this->assertGuestSeesNothingFromThePost($id);
    }

    #[Test]
    public function an_unapproved_first_post_gives_nothing(): void
    {
        $id = $this->secretDiscussion();
        // What flarum/approval stores for a post waiting in the queue: unapproved AND private.
        $this->database()->table('posts')->where('id', $this->firstPost($id))->update(['is_approved' => false, 'is_private' => true]);

        // The author and moderators may see it; guests may not.
        $this->assertGuestSeesNothingFromThePost($id, 2);
    }

    #[Test]
    public function a_private_first_post_gives_nothing(): void
    {
        $id = $this->secretDiscussion();
        $this->database()->table('posts')->where('id', $this->firstPost($id))->update(['is_private' => true]);

        $body = (string) $this->get('/api/discussions')->getBody();
        $this->assertStringContainsString('"id":"'.$id.'"', $body);
        $this->assertStringNotContainsString('secret-picture', $body);
        $this->assertStringNotContainsString('secret words', $body);
        // A private post is seen only where an extension's scope allows it; core allows no one.
        $this->assertNull($this->cardInList($id, 1)['url'] ?? null);
    }
}
