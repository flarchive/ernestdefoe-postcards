<?php

namespace ErnestDefoe\Postcards\Views;

use ErnestDefoe\Postcards\Card;
use Flarum\Discussion\Discussion;

/**
 * One chunk of the view import: `discussions.view_count` (written by FoF or
 * michaelbelgium Discussion Views) for 500 discussions, merged into the cards
 * in one upsert. Each card keeps the larger of the two numbers, so running it
 * twice, or after Postcards has counted for a while, never lowers a count.
 */
class ViewImporter
{
    public const CHUNK = 500;

    /** @return int|null the last discussion id done, or null when there are no more */
    public function chunk(int $afterId): ?int
    {
        $theirs = Discussion::query()
            ->where('id', '>', $afterId)
            ->orderBy('id')
            ->limit(self::CHUNK)
            ->pluck('view_count', 'id');

        $ours = Card::query()->whereIn('discussion_id', $theirs->keys())->pluck('view_count', 'discussion_id');
        $rows = [];

        foreach ($theirs as $id => $count) {
            $best = max((int) $count, (int) ($ours[$id] ?? 0));

            if ($best > 0 && $best > (int) ($ours[$id] ?? 0)) {
                $rows[] = ['discussion_id' => (int) $id, 'view_count' => $best];
            }
        }

        if ($rows !== []) {
            Card::query()->upsert($rows, ['discussion_id'], ['view_count']);
        }

        return $theirs->count() === self::CHUNK ? (int) $theirs->keys()->last() : null;
    }
}
