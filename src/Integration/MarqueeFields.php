<?php

namespace ErnestDefoe\Postcards\Integration;

use ErnestDefoe\Marquee\Backdrops;
use Flarum\Api\Schema;
use Flarum\Discussion\Discussion;

/**
 * `postcardsBackdrop` on a discussion linked to a Marquee title: the title's
 * wide background, for cards that show Marquee's art instead of the post's.
 * It is the discussion's own uploaded background for that title when there is
 * one, otherwise the backdrop Marquee stored when the title was linked (a
 * TMDB/IGDB path the card turns into a URL with Marquee's exported
 * posterUrl). Null when the discussion chose "no background"; the card then
 * uses the poster, which already comes with the title.
 *
 * Registered only while Marquee is enabled. Only read where Marquee has
 * already loaded the title with the discussion (it includes it on every list
 * request), so it never adds a query, and nothing is ever fetched from TMDB.
 */
class MarqueeFields
{
    public function __construct(private Backdrops $backdrops)
    {
    }

    public function __invoke(): array
    {
        return [
            Schema\Str::make('postcardsBackdrop')
                ->nullable()
                ->visible(fn (Discussion $discussion) => $discussion->relationLoaded('marqueeMedia'))
                ->get(fn (Discussion $discussion) => $this->backdrop($discussion)),
        ];
    }

    private function backdrop(Discussion $discussion): ?string
    {
        $media = $discussion->getRelation('marqueeMedia');

        if ($media === null) {
            return null;
        }

        $own = $this->backdrops->values((array) ($discussion->getAttribute('marquee_backdrops') ?? []))[(string) $media->getKey()] ?? null;

        if ($own !== null) {
            return $own === Backdrops::NONE ? null : $own;
        }

        $stored = $media->getAttribute('data')['backdrop'] ?? null;

        return is_string($stored) && $stored !== '' ? $stored : null;
    }
}
