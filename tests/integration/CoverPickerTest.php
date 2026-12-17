<?php

declare(strict_types=1);

namespace ErnestDefoe\Postcards\Tests\integration;

use ErnestDefoe\Postcards\Cover\CoverPicker;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/** The picker reads stored formatter XML only; these are the shapes Flarum, fof/upload and Scribe store. */
class CoverPickerTest extends TestCase
{
    private CoverPicker $picker;

    protected function setUp(): void
    {
        $this->picker = new CoverPicker();
    }

    #[Test]
    public function the_first_picture_is_the_cover_and_the_text_is_the_excerpt(): void
    {
        $pick = $this->picker->pick('<r><p>Hello <STRONG><s>**</s>world<e>**</e></STRONG></p><IMG alt="a cat" src="https://example.com/cat.jpg"><s>![</s>a cat<e>](https://example.com/cat.jpg)</e></IMG><IMG src="https://example.com/dog.jpg"/></r>');

        $this->assertSame('image', $pick->kind);
        $this->assertSame('https://example.com/cat.jpg', $pick->url);
        $this->assertSame('Hello world', $pick->excerpt);
    }

    #[Test]
    public function a_spoilers_picture_and_text_are_never_used(): void
    {
        $pick = $this->picker->pick('<r><SPOILER><s>&gt;!</s>Snape <IMG src="https://example.com/secret.jpg"/></SPOILER> Safe text <ISPOILER>hidden</ISPOILER><SCRIBESPOILER label="x">also hidden</SCRIBESPOILER></r>');

        $this->assertSame('none', $pick->kind);
        $this->assertNull($pick->url);
        $this->assertSame('Safe text', $pick->excerpt);
    }

    #[Test]
    public function only_known_text_reaches_the_excerpt(): void
    {
        $pick = $this->picker->pick('<r><p>Visible <STRONG>bold</STRONG> <URL url="https://x.test">link</URL></p><REPLY2SEE>reply to read this</REPLY2SEE><QUOTE>someone else</QUOTE><CODE>rm -rf</CODE><p>end</p></r>');

        $this->assertSame('Visible bold link end', $pick->excerpt);
    }

    #[Test]
    public function a_youtube_video_gets_its_thumbnail_without_any_request(): void
    {
        $pick = $this->picker->pick('<r>Watch <YOUTUBE id="dQw4w9WgXcQ" url="https://youtu.be/dQw4w9WgXcQ">https://youtu.be/dQw4w9WgXcQ</YOUTUBE></r>');

        $this->assertSame('video', $pick->kind);
        $this->assertSame('https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg', $pick->url);
        $this->assertSame([480, 270], [$pick->width, $pick->height]);
        $this->assertSame('Watch', $pick->excerpt);

        $scribe = $this->picker->pick('<r><SCRIBEVIDEO provider="youtube" id="dQw4w9WgXcQ"/></r>');
        $this->assertSame('https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg', $scribe->url);

        $vimeo = $this->picker->pick('<r><VIMEO id="123456">https://vimeo.com/123456</VIMEO></r>');
        $this->assertSame(['video', null], [$vimeo->kind, $vimeo->url]);
    }

    #[Test]
    public function fof_upload_pictures_by_url_or_by_uuid(): void
    {
        $byUrl = $this->picker->pick('<r><UPL-IMAGE-PREVIEW url="https://forum.test/assets/files/a.png" image_width="800" image_height="600">[upl-image-preview url=https://forum.test/assets/files/a.png]</UPL-IMAGE-PREVIEW></r>');
        $this->assertSame(['image', 'https://forum.test/assets/files/a.png', 800, 600], [$byUrl->kind, $byUrl->url, $byUrl->width, $byUrl->height]);
        $this->assertNull($byUrl->excerpt);

        $byUuid = $this->picker->pick('<r><UPL-IMAGE-PREVIEW uuid="0f8fad5b-d9cb-469f-a165-70867728950e"/></r>');
        $this->assertSame('0f8fad5b-d9cb-469f-a165-70867728950e', $byUuid->uuid);
        $this->assertSame('none', $byUuid->resolved([])->kind);
        $this->assertSame('https://x.test/f.png', $byUuid->resolved(['0f8fad5b-d9cb-469f-a165-70867728950e' => ['url' => 'https://x.test/f.png', 'width' => null, 'height' => null]])->url);
    }

    #[Test]
    public function only_web_addresses_are_kept(): void
    {
        foreach (['javascript:alert(1)', 'data:image/png;base64,AAAA', '//evil.test/x.png', 'https://x.test/a b.png'] as $url) {
            $pick = $this->picker->pick('<r><IMG src="'.htmlspecialchars($url).'"/></r>');
            $this->assertSame('none', $pick->kind, $url);
        }

        $this->assertSame('/assets/files/a.png', $this->picker->pick('<r><IMG src="/assets/files/a.png"/></r>')->url);
    }

    #[Test]
    public function plain_text_and_broken_xml_are_safe(): void
    {
        $this->assertSame('Just words', $this->picker->pick('<t>Just words</t>')->excerpt);
        $this->assertSame('none', $this->picker->pick('<r><IMG src="x"')->kind);
        $this->assertSame('none', $this->picker->pick('')->kind);
        $this->assertSame('none', $this->picker->pick(null)->kind);
    }

    #[Test]
    public function long_text_is_cut_at_a_word(): void
    {
        $excerpt = (string) $this->picker->pick('<t>'.str_repeat('word ', 200).'</t>')->excerpt;

        $this->assertLessThanOrEqual(CoverPicker::EXCERPT_MAX + 1, mb_strlen($excerpt));
        $this->assertStringEndsWith('word…', $excerpt);
    }

    #[Test]
    public function a_post_without_a_picture_or_video_keeps_its_first_web_link(): void
    {
        $pick = $this->picker->pick('<r><p>Mail <EMAIL email="a@b.test">me</EMAIL>, read <URL url="https://news.example/story">this</URL> and <URL url="https://other.example/">that</URL></p></r>');

        $this->assertSame('none', $pick->kind);
        $this->assertSame('https://news.example/story', $pick->link);
        $this->assertSame('https://news.example/story', $pick->toRow()['link']);
    }

    #[Test]
    public function a_link_in_a_quote_code_spoiler_or_hidden_block_is_never_used(): void
    {
        $pick = $this->picker->pick('<r><QUOTE><URL url="https://quoted.example/">q</URL></QUOTE><REPLY2SEE><URL url="https://hidden.example/">h</URL></REPLY2SEE><SPOILER><URL url="https://spoiler.example/">s</URL></SPOILER><p>Only text, and a <URL url="javascript:alert(1)">bad one</URL></p></r>');

        $this->assertNull($pick->link);
    }

    #[Test]
    public function a_post_with_its_own_picture_or_video_keeps_no_link(): void
    {
        $image = $this->picker->pick('<r><p><URL url="https://news.example/">x</URL></p><IMG src="https://example.com/cat.jpg"/></r>');
        $video = $this->picker->pick('<r><p><URL url="https://news.example/">x</URL></p><VIMEO id="1" url="https://vimeo.com/1"/></r>');

        $this->assertNull($image->link);
        $this->assertNull($video->link);
    }
}
