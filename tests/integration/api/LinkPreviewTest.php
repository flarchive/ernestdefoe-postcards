<?php

declare(strict_types=1);

namespace ErnestDefoe\Postcards\Tests\integration\api;

use ErnestDefoe\Postcards\Card;
use ErnestDefoe\Postcards\Tests\integration\PostcardsTestCase;
use PHPUnit\Framework\Attributes\Test;

/** Link preview covers: the card's first link is sent only when the admin asked for it and Link Preview can fetch it. */
class LinkPreviewTest extends PostcardsTestCase
{
    protected array $alsoEnable = ['datlechin-link-preview'];

    private const POST = 'Worth reading: [the story](https://news.example/story)';

    #[Test]
    public function the_link_is_stored_but_not_sent_while_the_setting_is_off(): void
    {
        $id = $this->start(2, 'News', self::POST);

        $this->assertSame('https://news.example/story', Card::query()->find($id)->link);
        $this->assertNull($this->cardInList($id)['link']);
    }

    #[Test]
    public function with_the_setting_on_guests_and_members_get_the_link(): void
    {
        $this->setting('ernestdefoe-postcards.link_previews', '1');
        $id = $this->start(2, 'News', self::POST);

        $this->assertSame('https://news.example/story', $this->cardInList($id)['link']);
        $this->assertSame('https://news.example/story', $this->cardInList($id, 3)['link']);
    }

    #[Test]
    public function a_card_with_its_own_picture_sends_no_link(): void
    {
        $this->setting('ernestdefoe-postcards.link_previews', '1');
        $id = $this->start(2, 'Pictured', self::POST."\n\n![x](https://example.com/x.jpg)");

        $this->assertNull($this->cardInList($id)['link']);
    }

    #[Test]
    public function turning_the_setting_on_rebuilds_cards_made_before_links_were_kept(): void
    {
        $id = $this->start(2, 'Old', self::POST);
        Card::query()->whereKey($id)->update(['link' => null]);

        $saved = $this->send($this->request('POST', '/api/settings', ['authenticatedAs' => 1, 'json' => ['ernestdefoe-postcards.link_previews' => '1']]));
        $this->assertSame(204, $saved->getStatusCode(), (string) $saved->getBody());

        $this->assertSame('https://news.example/story', Card::query()->find($id)->link);
    }
}
