<?php

declare(strict_types=1);

namespace ErnestDefoe\Postcards\Tests\integration\api;

use ErnestDefoe\Postcards\Card;
use ErnestDefoe\Postcards\Extend\FirstBuild;
use ErnestDefoe\Postcards\Job\RebuildCards;
use ErnestDefoe\Postcards\Tests\integration\PostcardsTestCase;
use Flarum\Discussion\Discussion;
use Flarum\Extension\ExtensionManager;
use PHPUnit\Framework\Attributes\Test;

class CardsTest extends PostcardsTestCase
{
    #[Test]
    public function a_new_discussion_gets_its_cover_and_excerpt_in_the_list(): void
    {
        $id = $this->start(2, 'Garden', "Finally open.\n\n![plots](https://example.com/garden.jpg)");

        $card = $this->cardInList($id);
        $this->assertSame('image', $card['kind']);
        $this->assertSame('https://example.com/garden.jpg', $card['url']);
        $this->assertSame('Finally open.', $card['excerpt']);
        $this->assertSame(0, $card['views']);
    }

    #[Test]
    public function editing_and_hiding_the_first_post_change_the_card(): void
    {
        $id = $this->start(2, 'Garden', 'No picture yet.');
        $this->assertSame('none', $this->cardInList($id)['kind']);
        $postId = (int) Discussion::query()->whereKey($id)->value('first_post_id');

        $edit = $this->send($this->request('PATCH', "/api/posts/$postId", ['authenticatedAs' => 2, 'json' => ['data' => [
            'type' => 'posts', 'id' => (string) $postId, 'attributes' => ['content' => 'Now with one ![x](https://example.com/new.jpg)'],
        ]]]));
        $this->assertSame(200, $edit->getStatusCode(), (string) $edit->getBody());
        $this->assertSame('https://example.com/new.jpg', $this->cardInList($id)['url']);

        $hide = $this->send($this->request('PATCH', "/api/posts/$postId", ['authenticatedAs' => 1, 'json' => ['data' => [
            'type' => 'posts', 'id' => (string) $postId, 'attributes' => ['isHidden' => true],
        ]]]));
        $this->assertSame(200, $hide->getStatusCode(), (string) $hide->getBody());
        $card = Card::query()->find($id);
        $this->assertSame(['none', null, null], [$card->kind, $card->url, $card->excerpt]);
    }

    #[Test]
    public function a_reply_never_changes_the_cover(): void
    {
        $id = $this->start(2, 'Garden', 'Words only.');
        $reply = $this->send($this->request('POST', '/api/posts', ['authenticatedAs' => 3, 'json' => ['data' => [
            'type' => 'posts', 'attributes' => ['content' => '![mine](https://example.com/reply.jpg)'],
            'relationships' => ['discussion' => ['data' => ['type' => 'discussions', 'id' => (string) $id]]],
        ]]]));
        $this->assertSame(201, $reply->getStatusCode(), (string) $reply->getBody());

        $this->assertSame('none', $this->cardInList($id)['kind']);
    }

    #[Test]
    public function the_rebuild_job_fills_every_discussion_and_keeps_view_counts(): void
    {
        $a = $this->start(2, 'One', '![a](https://example.com/a.jpg)');
        $b = $this->start(2, 'Two', 'Text');
        Card::query()->whereKey($a)->update(['view_count' => 7, 'url' => null, 'kind' => 'none']);
        Card::query()->whereKey($b)->delete();

        $this->app()->getContainer()->call([new RebuildCards(), 'handle']);

        $this->assertSame(['image', 7], [Card::query()->find($a)->kind, Card::query()->find($a)->view_count]);
        $this->assertSame('Text', Card::query()->find($b)->excerpt);
    }

    #[Test]
    public function enabling_the_extension_builds_every_card(): void
    {
        $a = $this->start(2, 'One', '![a](https://example.com/a.jpg)');
        Card::query()->delete();

        // What core calls right after running the migrations on enable.
        $container = $this->app()->getContainer();
        $extension = $container->make(ExtensionManager::class)->getExtension('ernestdefoe-postcards');
        (new FirstBuild())->onEnable($container, $extension);

        $this->assertSame('https://example.com/a.jpg', Card::query()->find($a)?->url);
    }

    #[Test]
    public function the_card_is_only_sent_where_it_was_loaded(): void
    {
        $id = $this->start(2, 'Garden', '![a](https://example.com/a.jpg)');

        // The discussion page and a post's discussion never carry it: absent, not null,
        // so they can't wipe the card the list already put in the store.
        $show = $this->json($this->get("/api/discussions/$id"));
        $this->assertArrayNotHasKey('postcards', $show['data']['attributes']);
    }

    #[Test]
    public function a_discussion_the_viewer_cannot_see_shows_no_card(): void
    {
        $id = $this->start(2, 'Secret', '![a](https://example.com/secret.jpg)');
        Discussion::query()->whereKey($id)->update(['hidden_at' => \Carbon\Carbon::now(), 'hidden_user_id' => 1]);

        $this->assertNull($this->cardInList($id));
        $this->assertNull($this->cardInList($id, 3));
        $this->assertSame('https://example.com/secret.jpg', $this->cardInList($id, 1)['url'] ?? null);
    }

    #[Test]
    public function the_forum_sends_the_settings_typed(): void
    {
        $forum = $this->json($this->get('/api'))['data']['attributes']['postcards'];

        $this->assertSame('masonry', $forum['layout']);
        $this->assertSame(3, $forum['columns']);
        $this->assertTrue($forum['toggle']);
        $this->assertFalse($forum['show_search']);
        $this->assertNull($forum['defaultCover']);
        $this->assertSame('all', $forum['excerpt_on']);
        $this->assertSame('cards', $forum['toggle_default']);
        $this->assertFalse($forum['avatar_link']);
        $this->assertTrue($forum['show_started']);
    }

    #[Test]
    public function a_member_can_choose_the_list(): void
    {
        $response = $this->send($this->request('PATCH', '/api/users/2', ['authenticatedAs' => 2, 'json' => ['data' => [
            'type' => 'users', 'id' => '2', 'attributes' => ['preferences' => ['postcardsView' => 'list']],
        ]]]));
        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());
        $this->assertSame('list', $this->json($response)['data']['attributes']['preferences']['postcardsView']);
    }
}
