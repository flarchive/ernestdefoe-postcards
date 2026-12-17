<?php

namespace ErnestDefoe\Postcards\Api;

use Flarum\Api\Context;
use Flarum\Post\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Loads each listed discussion's first post THROUGH core's post visibility
 * scope, in one query for the whole page: a first post the viewer may not
 * see (hidden, waiting for approval, private, or anything another extension
 * scopes away) simply doesn't load, and DiscussionFields then sends no cover
 * and no excerpt for it.
 *
 * Only the id (the match key) and type (Flarum builds the post class from it)
 * are read, never the post's content.
 */
class VisibleFirstPost
{
    /** @param Relation<Post, \Flarum\Discussion\Discussion, mixed>|Builder<Post> $query */
    public function __invoke(Relation|Builder $query, Context $context): void
    {
        $builder = $query instanceof Relation ? $query->getQuery() : $query;

        $builder->select(['posts.id', 'posts.type'])
            ->whereVisibleTo($context->getActor());
    }
}
