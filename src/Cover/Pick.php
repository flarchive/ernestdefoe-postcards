<?php

namespace ErnestDefoe\Postcards\Cover;

/**
 * What one first post offers a card: its cover (if any) and its excerpt.
 *
 * `uuid` is set when the cover is an fof/upload file the post names only by
 * uuid; CardWriter resolves those for a whole batch in one query.
 */
final class Pick
{
    public function __construct(
        public readonly string $kind = 'none',
        public readonly ?string $url = null,
        public readonly ?int $width = null,
        public readonly ?int $height = null,
        public readonly ?string $excerpt = null,
        public readonly ?string $uuid = null,
        public readonly ?string $link = null,
    ) {
    }

    public function withExcerpt(?string $excerpt): self
    {
        return new self($this->kind, $this->url, $this->width, $this->height, $excerpt, $this->uuid, $this->link);
    }

    /** The post's first link, kept only on a pick with no cover of its own. */
    public function withLink(?string $link): self
    {
        return new self($this->kind, $this->url, $this->width, $this->height, $this->excerpt, $this->uuid, $this->kind === 'none' ? $link : null);
    }

    /**
     * The pick with its uuid swapped for the file it names, or no cover when
     * the file is gone.
     *
     * @param array<string, array{url: string, width: ?int, height: ?int}> $files
     */
    public function resolved(array $files): self
    {
        if ($this->uuid === null) {
            return $this;
        }

        $file = $files[$this->uuid] ?? null;

        return $file
            ? new self('image', $file['url'], $file['width'], $file['height'], $this->excerpt)
            : new self('none', null, null, null, $this->excerpt, null, $this->link);
    }

    /** @return array{kind: string, url: ?string, width: ?int, height: ?int, excerpt: ?string, link: ?string} */
    public function toRow(): array
    {
        return ['kind' => $this->kind, 'url' => $this->url, 'width' => $this->width, 'height' => $this->height, 'excerpt' => $this->excerpt, 'link' => $this->link];
    }
}
