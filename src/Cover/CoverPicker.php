<?php

namespace ErnestDefoe\Postcards\Cover;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Reads a first post's stored formatter XML (never a render) and finds what
 * its card shows: the first picture or video, in the order they appear, and a
 * plain-text excerpt.
 *
 * 🚨 Spoilers are taken out before anything else, so a spoiler's picture is
 * never a cover and its text is never an excerpt. Every tag with SPOILER in
 * its name counts (Markdown's >!, BBCode [spoiler], Scribe's details).
 *
 * A post with neither also gives its first link: a card can show that page's
 * preview image when the forum asks for it (link_previews, datlechin's Link
 * Preview fetches it).
 *
 * Nothing is fetched: a YouTube thumbnail URL is built from the video id, and
 * an image is only ever a URL the browser loads.
 */
class CoverPicker
{
    public const EXCERPT_MAX = 300;

    /**
     * 🚨 The excerpt keeps text ONLY from these: the root, paragraphs, inline
     * formatting, links, headings, lists and mentions. Anything else (code,
     * media and their alt text, quotes, tables, and above all another
     * extension's hidden-content tags such as "reply to see") is dropped with
     * everything inside it. An allow-list, so a tag nobody has seen yet can't
     * leak what it hides.
     */
    private const TEXT = [
        'r', 't', 'p', 'P', 'br', 'BR', 'B', 'I', 'U', 'S', 'STRONG', 'EM', 'DEL', 'INS', 'SUB', 'SUP', 'MARK', 'SPAN', 'C',
        'URL', 'EMAIL', 'H1', 'H2', 'H3', 'H4', 'H5', 'H6', 'LIST', 'LI', 'COLOR', 'SIZE', 'CENTER', 'ALIGN', 'LEFT', 'RIGHT',
        'JUSTIFY', 'USERMENTION', 'POSTMENTION', 'GROUPMENTION', 'TAGMENTION', 'EMOJI', 'EMOTE',
    ];

    /** Elements whose text should not run into the next block's. */
    private const BLOCKS = ['P', 'p', 'LI', 'H1', 'H2', 'H3', 'H4', 'H5', 'H6', 'BR', 'br', 'LIST'];

    public function pick(?string $xml): Pick
    {
        $doc = $this->load($xml);

        if ($doc === null || ! $doc->documentElement) {
            return new Pick();
        }

        $this->remove($doc, fn (DOMElement $el) => str_contains(strtoupper($el->nodeName), 'SPOILER'));

        $pick = $this->firstMedia($doc)->withExcerpt($this->excerpt($doc));

        // After excerpt(): only links in text it keeps count, so a link inside
        // a quote, code or another extension's hidden block is never used.
        return $pick->kind === 'none' ? $pick->withLink($this->firstLink($doc)) : $pick;
    }

    /** The first web link (http or https) the post's text makes, or null. */
    private function firstLink(DOMDocument $doc): ?string
    {
        foreach ($doc->getElementsByTagName('URL') as $el) {
            $url = $this->url($el->getAttribute('url'));

            if ($url !== null && preg_match('~^https?://~i', $url)) {
                return $url;
            }
        }

        return null;
    }

    private function load(?string $xml): ?DOMDocument
    {
        if ($xml === null || trim($xml) === '' || $xml[0] !== '<') {
            return null;
        }

        $previous = libxml_use_internal_errors(true);
        $doc = new DOMDocument();
        // LIBXML_NONET: never fetch anything an entity or DTD might name.
        $loaded = $doc->loadXML($xml, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $loaded ? $doc : null;
    }

    private function firstMedia(DOMDocument $doc): Pick
    {
        foreach ($doc->getElementsByTagName('*') as $el) {
            $pick = $this->media($el);

            if ($pick !== null) {
                return $pick;
            }
        }

        return new Pick();
    }

    private function media(DOMElement $el): ?Pick
    {
        switch ($el->nodeName) {
            case 'IMG':
                $url = $this->url($el->getAttribute('src'));

                return $url ? new Pick('image', $url, $this->int($el, 'width'), $this->int($el, 'height')) : null;
            case 'UPL-IMAGE-PREVIEW':
            case 'UPL-IMAGE':
                return $this->upload($el);
            case 'YOUTUBE':
                return $this->youtube($el->getAttribute('id'));
            case 'SCRIBEVIDEO':
                return $el->getAttribute('provider') === 'youtube' ? $this->youtube($el->getAttribute('id')) : new Pick('video');
            case 'VIMEO':
                // Vimeo has no thumbnail URL that can be built from an id.
                return new Pick('video');
            default:
                return null;
        }
    }

    private function upload(DOMElement $el): ?Pick
    {
        $url = $this->url($el->getAttribute('url'));

        if ($url) {
            return new Pick('image', $url, $this->int($el, 'image_width'), $this->int($el, 'image_height'));
        }

        $uuid = $el->getAttribute('uuid');

        return preg_match('/^[0-9a-f-]{8,64}$/i', $uuid) ? new Pick('image', uuid: $uuid) : null;
    }

    /**
     * hqdefault is 480×360 with the 16:9 picture letterboxed in it, so the
     * stored size is the picture's own (480×270) and the card crops the bars.
     */
    private function youtube(string $id): Pick
    {
        if (! preg_match('/^[A-Za-z0-9_-]{6,20}$/', $id)) {
            return new Pick('video');
        }

        return new Pick('video', 'https://i.ytimg.com/vi/'.$id.'/hqdefault.jpg', 480, 270);
    }

    private function excerpt(DOMDocument $doc): ?string
    {
        $this->remove($doc, fn (DOMElement $el) => ! in_array($el->nodeName, self::TEXT, true));

        foreach (iterator_to_array($doc->getElementsByTagName('*')) as $el) {
            if (in_array($el->nodeName, self::BLOCKS, true)) {
                $el->parentNode?->insertBefore($doc->createTextNode(' '), $el->nextSibling);
            }
        }

        $text = trim((string) preg_replace('/\s+/u', ' ', (string) $doc->documentElement?->textContent));

        return $text === '' ? null : $this->shorten($text);
    }

    private function shorten(string $text): string
    {
        if (mb_strlen($text) <= self::EXCERPT_MAX) {
            return $text;
        }

        $cut = mb_substr($text, 0, self::EXCERPT_MAX);
        $space = mb_strrpos($cut, ' ');

        if ($space !== false && $space > self::EXCERPT_MAX * 0.6) {
            $cut = mb_substr($cut, 0, $space);
        }

        return rtrim($cut, " \t,.;:-").'…';
    }

    /** @param callable(DOMElement): bool $match */
    private function remove(DOMDocument $doc, callable $match): void
    {
        // A copy of the live list: removing while walking it skips nodes.
        foreach (iterator_to_array($doc->getElementsByTagName('*')) as $el) {
            if ($el->parentNode instanceof DOMNode && $match($el)) {
                $el->parentNode->removeChild($el);
            }
        }
    }

    /** Only web addresses: http(s) or a path on this forum. Anything else is dropped. */
    private function url(string $url): ?string
    {
        $url = trim($url);

        if ($url === '' || strlen($url) > 2000) {
            return null;
        }

        return preg_match('~^(https?://|/(?!/))[^\s"\'<>\\\\]*$~i', $url) ? $url : null;
    }

    private function int(DOMElement $el, string $name): ?int
    {
        $value = (int) $el->getAttribute($name);

        return $value > 0 && $value <= 20000 ? $value : null;
    }
}
