<?php

/*
 * Postcards: the discussion list as cards.
 *
 * 🚨 No class constants are read at load time here (rules.md: this file is
 * loaded during boot, and a deploy that is mid-way through updating composer
 * would fatal every request), so the setting defaults are literals.
 */

use ErnestDefoe\Postcards\Api;
use ErnestDefoe\Postcards\Card;
use ErnestDefoe\Postcards\Console;
use ErnestDefoe\Postcards\Extend\FirstBuild;
use ErnestDefoe\Postcards\Integration;
use ErnestDefoe\Postcards\Listener;
use ErnestDefoe\Postcards\Views;
use Flarum\Api\Endpoint;
use Flarum\Api\Resource\DiscussionResource;
use Flarum\Api\Resource\ForumResource;
use Flarum\Discussion\Discussion;
use Flarum\Extend;
use Flarum\Post\Post;
use Illuminate\Console\Scheduling\Event;

return [
    (new Extend\Frontend('forum'))
        ->js(__DIR__.'/js/dist/forum.js')
        ->css(__DIR__.'/less/forum.less'),

    (new Extend\Frontend('admin'))
        ->js(__DIR__.'/js/dist/admin.js')
        ->css(__DIR__.'/less/admin.less'),

    new Extend\Locales(__DIR__.'/locale'),

    (new Extend\Settings())
        ->default('ernestdefoe-postcards.layout', 'masonry')
        ->default('ernestdefoe-postcards.masonry_order', 'across')
        ->default('ernestdefoe-postcards.columns', '3')
        ->default('ernestdefoe-postcards.ratio', '16:9')
        ->default('ernestdefoe-postcards.excerpt', '140')
        ->default('ernestdefoe-postcards.excerpt_on', 'all')
        ->default('ernestdefoe-postcards.avatar', '1')
        ->default('ernestdefoe-postcards.avatar_link', '0')
        ->default('ernestdefoe-postcards.show_started', '1')
        ->default('ernestdefoe-postcards.featured', 'off')
        ->default('ernestdefoe-postcards.show_index', '1')
        ->default('ernestdefoe-postcards.show_tags', '1')
        ->default('ernestdefoe-postcards.show_following', '1')
        ->default('ernestdefoe-postcards.show_search', '0')
        ->default('ernestdefoe-postcards.show_user', '0')
        ->default('ernestdefoe-postcards.toggle', '1')
        ->default('ernestdefoe-postcards.toggle_default', 'cards')
        ->default('ernestdefoe-postcards.foot_replies', '1')
        ->default('ernestdefoe-postcards.foot_views', '1')
        ->default('ernestdefoe-postcards.foot_last', '1')
        ->default('ernestdefoe-postcards.play_badge', '1')
        ->default('ernestdefoe-postcards.hover_lift', '1')
        ->default('ernestdefoe-postcards.link_previews', '0'),

    (new Extend\Model(Discussion::class))
        ->hasOne('postcardsCard', Card::class, 'discussion_id')
        ->belongsTo('postcardsFirstPost', Post::class, 'first_post_id'),

    // The list eager-loads every card in one query, and every first post the
    // viewer may see in another (the privacy gate); nothing else loads them.
    (new Extend\ApiResource(DiscussionResource::class))
        ->fields(Api\DiscussionFields::class)
        ->endpoints(Api\DiscussionEndpoints::class)
        ->endpoint(Endpoint\Index::class, fn (Endpoint\Index $endpoint) => $endpoint
            ->eagerLoad('postcardsCard')
            ->eagerLoadWhere('postcardsFirstPost', new Api\VisibleFirstPost())),

    (new Extend\ApiResource(ForumResource::class))
        ->fields(Api\ForumFields::class)
        ->endpoints(Api\ForumEndpoints::class),

    // Each member's list/cards choice.
    (new Extend\User())
        ->registerPreference('postcardsView', fn ($value) => in_array($value, ['cards', 'list'], true) ? $value : null),

    (new Extend\Event())
        ->subscribe(Listener\RefreshCard::class)
        ->listen(Flarum\Settings\Event\Saved::class, Listener\RebuildForLinks::class),

    // Existing discussions get their covers when Postcards is enabled.
    new FirstBuild(),

    (new Extend\Console())
        ->command(Console\RebuildCommand::class),

    // fof/upload posts may name a picture only by its uuid.
    (new Extend\Conditional())
        ->whenExtensionEnabled('fof-upload', fn () => [
            (new Extend\ServiceProvider())->register(Integration\FofUploadsProvider::class),
        ]),

    // Marquee: a discussion linked to a movie, show, game, book or album shows
    // that title's art (cover.ts); this sends the title's wide backdrop.
    (new Extend\Conditional())
        ->whenExtensionEnabled('ernestdefoe-marquee', fn () => [
            // Load the title Marquee includes before the fields are read, rather
            // than while serializing: the same one query, in time for the field.
            (new Extend\ApiResource(DiscussionResource::class))
                ->fields(Integration\MarqueeFields::class)
                ->endpoint(Endpoint\Index::class, fn (Endpoint\Index $endpoint) => $endpoint->eagerLoadWhenIncluded(['marqueeMedia' => ['marqueeMedia']])),
        ]),

    (new Extend\Conditional())
        ->whenExtensionEnabled('flarum-tags', fn () => [
            (new Extend\ApiResource(Flarum\Tags\Api\Resource\TagResource::class))
                ->fields(Api\TagFields::class)
                ->endpoints(Api\TagEndpoints::class),
            (new Extend\Event())
                ->listen(Flarum\Tags\Event\Deleting::class, Listener\ForgetTag::class),
        ]),

    // The built-in view counter runs only when no views extension is there
    // to count: one number, never two counters.
    (new Extend\Conditional())
        ->whenExtensionDisabled('fof-discussion-views', fn () => [
            (new Extend\Conditional())
                ->whenExtensionDisabled('michaelbelgium-discussion-views', fn () => [
                    (new Extend\ApiResource(DiscussionResource::class))
                        ->endpoint(Endpoint\Show::class, fn (Endpoint\Show $endpoint) => $endpoint->after(Views\CountView::class)),
                    (new Extend\Console())
                        ->command(Console\PruneSeenCommand::class)
                        ->schedule(Console\PruneSeenCommand::class, function (Event $event): void {
                            $event->hourly();
                        }),
                ]),
        ]),
];
