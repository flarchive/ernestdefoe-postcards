<?php

declare(strict_types=1);

namespace ErnestDefoe\Postcards\Tests\integration\api;

use ErnestDefoe\Postcards\Tests\integration\PostcardsTestCase;
use PHPUnit\Framework\Attributes\Test;

/** Without Link Preview nothing could fetch the image, so the link is never sent, whatever the setting. */
class LinkPreviewOffTest extends PostcardsTestCase
{
    #[Test]
    public function no_link_without_link_preview(): void
    {
        $this->setting('ernestdefoe-postcards.link_previews', '1');
        $id = $this->start(2, 'News', 'Worth reading: [the story](https://news.example/story)');

        $this->assertNull($this->cardInList($id)['link']);
    }
}
