<?php

namespace ErnestDefoe\Postcards\Api;

use ErnestDefoe\Postcards\Card;
use Flarum\Api\Schema;
use Flarum\Discussion\Discussion;
use Flarum\Extension\ExtensionManager;
use Flarum\Settings\SettingsRepositoryInterface;

/**
 * `postcards` on a discussion: {kind, url, width, height, excerpt, views}.
 *
 * 🚨 Privacy gate: the cover and excerpt come from the first post, so they are
 * sent only when the viewer may see that post (VisibleFirstPost loads it
 * through core's visibility scope). Otherwise the card has its view count and
 * nothing from the post (its first link included).
 *
 * 🚨 Only present where the card was eager-loaded (the discussion list), and
 * ABSENT everywhere else. A discussion serialized as some post's
 * relationship would otherwise lazy-load its card (a query per discussion),
 * and a present-but-null value would overwrite the card the list already has
 * in the store (pushPayload merges attributes).
 */
class DiscussionFields
{
    private ?bool $links = null;

    public function __construct(
        private SettingsRepositoryInterface $settings,
        private ExtensionManager $extensions,
    ) {
    }

    public function __invoke(): array
    {
        return [
            Schema\Arr::make('postcards')
                ->visible(fn (Discussion $discussion) => $discussion->relationLoaded('postcardsCard') && $discussion->relationLoaded('postcardsFirstPost'))
                ->get(fn (Discussion $discussion) => $this->card($discussion->getRelation('postcardsCard'), $discussion->getRelation('postcardsFirstPost') !== null)),
        ];
    }

    /** @return array<string, mixed>|null */
    private function card(?Card $card, bool $postVisible): ?array
    {
        if ($card === null) {
            return null;
        }

        if (! $postVisible) {
            return ['kind' => 'none', 'url' => null, 'width' => null, 'height' => null, 'excerpt' => null, 'link' => null, 'views' => $card->view_count];
        }

        return [
            'kind' => $card->kind,
            'url' => $card->url,
            'width' => $card->width,
            'height' => $card->height,
            'excerpt' => $card->excerpt,
            'link' => $this->links() ? $card->link : null,
            'views' => $card->view_count,
        ];
    }

    /**
     * Whether cards send their first link, for its preview image: only when
     * the admin turned that on and datlechin's Link Preview is there to fetch
     * it. Read once per request.
     */
    private function links(): bool
    {
        return $this->links ??= $this->settings->get('ernestdefoe-postcards.link_previews') === '1'
            && $this->extensions->isEnabled('datlechin-link-preview');
    }
}
