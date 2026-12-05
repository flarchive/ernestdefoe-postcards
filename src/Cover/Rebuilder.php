<?php

namespace ErnestDefoe\Postcards\Cover;

use Flarum\Discussion\Discussion;

/**
 * One chunk of the cover rebuild: 200 discussions with their first posts (two
 * reads) and one upsert.
 */
class Rebuilder
{
    public const CHUNK = 200;

    public function __construct(private CardWriter $writer)
    {
    }

    /** @return int|null the last discussion id done, or null when there are no more */
    public function chunk(int $afterId): ?int
    {
        $discussions = Discussion::query()
            ->where('id', '>', $afterId)
            ->orderBy('id')
            ->limit(self::CHUNK)
            ->with('firstPost')
            ->get();

        $this->writer->write($discussions);

        return $discussions->count() === self::CHUNK ? (int) $discussions->last()->id : null;
    }
}
