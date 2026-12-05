<?php

namespace ErnestDefoe\Postcards;

use Illuminate\Contracts\Cache\Repository as Cache;

/**
 * Postcards' settings for every tag: read from the cache (tags are serialized
 * on every page, so this keeps them off the database), written here, and the
 * cache forgotten on every write.
 *
 * A row that ends up saying nothing different from the defaults is deleted
 * rather than kept, so "does this tag have settings?" is always "does it have
 * a row?".
 */
class TagStyles
{
    public const CACHE_KEY = 'ernestdefoe-postcards.tag-styles';

    public function __construct(private Cache $cache)
    {
    }

    /** @return array<int, array{cover_path: ?string, cover_mode: string, cards: ?string, layout: ?string}> by tag id */
    public function all(): array
    {
        return $this->cache->rememberForever(self::CACHE_KEY, fn () => TagStyle::query()
            ->get(['tag_id', 'cover_path', 'cover_mode', 'cards', 'layout'])
            ->mapWithKeys(fn (TagStyle $style) => [$style->tag_id => [
                'cover_path' => $style->cover_path,
                'cover_mode' => $style->cover_mode,
                'cards' => $style->cards,
                'layout' => $style->layout,
            ]])
            ->all());
    }

    public function set(int $tagId, string $column, ?string $value): void
    {
        $style = TagStyle::query()->firstOrNew(['tag_id' => $tagId]);
        $style->setAttribute($column, $value ?? ($column === 'cover_mode' ? 'empty' : null));

        if (! $style->isEmpty()) {
            $style->save();
        } elseif ($style->exists) {
            $style->delete();
        }

        $this->cache->forget(self::CACHE_KEY);
    }

    public function forget(int $tagId): void
    {
        TagStyle::query()->whereKey($tagId)->delete();
        $this->cache->forget(self::CACHE_KEY);
    }
}
