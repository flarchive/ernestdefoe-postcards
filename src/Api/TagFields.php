<?php

namespace ErnestDefoe\Postcards\Api;

use ErnestDefoe\Postcards\Cover\CoverStore;
use ErnestDefoe\Postcards\TagStyle;
use ErnestDefoe\Postcards\TagStyles;
use Flarum\Api\Context;
use Flarum\Api\Schema;
use Flarum\Tags\Tag;
use WeakMap;

/**
 * Postcards' settings on every tag: `postcardsCover` (the uploaded cover's
 * URL), `postcardsCoverMode` (empty | always), `postcardsCards` (on | off |
 * null) and `postcardsLayout` (grid | masonry | wide | null). The last three
 * are writable by admins through core's tag update.
 *
 * Every tag's settings come from one cached map (TagStyles), read once per
 * request (the forum payload carries every tag, each with four of these
 * fields), never a query or a cache read per tag.
 */
class TagFields
{
    /** @var WeakMap<object, array<int, array<string, ?string>>> the map, per request */
    private WeakMap $memo;

    public function __construct(
        private CoverStore $covers,
        private TagStyles $styles,
    ) {
        $this->memo = new WeakMap();
    }

    public function __invoke(): array
    {
        return [
            Schema\Str::make('postcardsCover')
                ->nullable()
                ->get(fn (Tag $tag, Context $context) => $this->covers->url($this->value($tag, 'cover_path', $context))),

            $this->choice('postcardsCoverMode', 'cover_mode', TagStyle::MODES, false),
            $this->choice('postcardsCards', 'cards', TagStyle::CARDS, true),
            $this->choice('postcardsLayout', 'layout', TagStyle::LAYOUTS, true),
        ];
    }

    /** @param string[] $allowed */
    private function choice(string $name, string $column, array $allowed, bool $nullable): Schema\Str
    {
        return Schema\Str::make($name)
            ->nullable($nullable)
            ->get(fn (Tag $tag, Context $context) => $this->value($tag, $column, $context) ?? ($nullable ? null : $allowed[0]))
            ->writable(fn (Tag $tag, Context $context) => $context->getActor()->isAdmin())
            ->rule('nullable', $nullable)
            ->rule('in:'.implode(',', $allowed))
            ->save(fn (Tag $tag, ?string $value) => $this->styles->set((int) $tag->id, $column, $value));
    }

    private function value(Tag $tag, string $column, Context $context): ?string
    {
        $this->memo[$context->request] ??= $this->styles->all();
        $value = $this->memo[$context->request][(int) $tag->id][$column] ?? null;

        return is_string($value) ? $value : null;
    }
}
