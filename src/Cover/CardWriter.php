<?php

namespace ErnestDefoe\Postcards\Cover;

use Carbon\Carbon;
use ErnestDefoe\Postcards\Card;
use Flarum\Discussion\Discussion;
use Flarum\Post\CommentPost;
use Flarum\Post\Post;

/**
 * Works out the cards for any number of discussions and saves them in ONE
 * upsert. Called with one discussion when its first post changes, and with a
 * chunk of 200 by the rebuild job.
 *
 * The view count is never written here: an upsert updates only the cover
 * columns, so rebuilding covers keeps every count.
 */
class CardWriter
{
    private const COVER_COLUMNS = ['kind', 'url', 'width', 'height', 'excerpt', 'link', 'updated_at'];

    public function __construct(
        private CoverPicker $picker,
        // Bound only while fof/upload is enabled (Integration\FofUploadsProvider).
        private ?UploadResolver $uploads = null,
    ) {
    }

    /**
     * @param iterable<Discussion> $discussions each with `firstPost` loaded (or loadable)
     */
    public function write(iterable $discussions): void
    {
        $picks = [];

        foreach ($discussions as $discussion) {
            $picks[(int) $discussion->id] = $this->pickFor($discussion->firstPost);
        }

        if ($picks === []) {
            return;
        }

        $uuids = array_values(array_filter(array_map(fn (Pick $pick) => $pick->uuid, $picks)));
        $files = $uuids && $this->uploads ? $this->uploads->resolveMany($uuids) : [];
        $now = Carbon::now();
        $rows = [];

        foreach ($picks as $id => $pick) {
            $rows[] = ['discussion_id' => $id, 'updated_at' => $now] + $pick->resolved($files)->toRow();
        }

        Card::query()->upsert($rows, ['discussion_id'], self::COVER_COLUMNS);
    }

    /**
     * A hidden or missing first post shows nothing: its picture and words are
     * no longer on the forum, so they're not on the card either.
     */
    private function pickFor(?Post $post): Pick
    {
        if (! $post instanceof CommentPost || $post->hidden_at !== null) {
            return new Pick();
        }

        return $this->picker->pick($post->parsed_content);
    }
}
