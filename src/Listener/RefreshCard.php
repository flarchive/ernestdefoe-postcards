<?php

namespace ErnestDefoe\Postcards\Listener;

use ErnestDefoe\Postcards\Cover\CardWriter;
use Flarum\Post\Event\Hidden;
use Flarum\Post\Event\Posted;
use Flarum\Post\Event\Restored;
use Flarum\Post\Event\Revised;
use Flarum\Post\Post;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Re-picks a discussion's cover whenever its first post is written, edited,
 * hidden or restored. The work is one XML walk and one upsert, so it runs
 * inline; reading the list never parses anything.
 */
class RefreshCard
{
    public function __construct(private CardWriter $writer)
    {
    }

    public function subscribe(Dispatcher $events): void
    {
        $events->listen(Posted::class, [$this, 'posted']);
        $events->listen(Revised::class, [$this, 'changed']);
        $events->listen(Hidden::class, [$this, 'changed']);
        $events->listen(Restored::class, [$this, 'changed']);
    }

    /**
     * A new discussion's first post is posted before core points the
     * discussion at it, so "no first post yet" also means "this is it".
     */
    public function posted(Posted $event): void
    {
        $discussion = $event->post->discussion;

        if ($discussion && ($discussion->first_post_id === null || $discussion->first_post_id === $event->post->id)) {
            $this->refresh($event->post);
        }
    }

    public function changed(Revised|Hidden|Restored $event): void
    {
        if ($event->post->discussion?->first_post_id === $event->post->id) {
            $this->refresh($event->post);
        }
    }

    private function refresh(Post $post): void
    {
        $discussion = $post->discussion;
        $discussion->setRelation('firstPost', $post);

        $this->writer->write([$discussion]);
    }
}
