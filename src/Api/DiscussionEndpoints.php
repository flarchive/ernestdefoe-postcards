<?php

namespace ErnestDefoe\Postcards\Api;

use ErnestDefoe\Postcards\Job\ImportViews;
use ErnestDefoe\Postcards\Job\RebuildCards;
use Flarum\Api\Endpoint;
use Flarum\Foundation\ValidationException;
use Flarum\Locale\TranslatorInterface;
use Illuminate\Contracts\Queue\Queue;
use Illuminate\Database\ConnectionInterface;

/**
 * The admin page's two tools, as actions on the discussions resource:
 * POST /api/discussions/postcards-rebuild and /postcards-import-views. Both
 * queue a job that works 200–500 discussions at a time. With a queue worker
 * it runs in the background; on the sync queue it runs in this request, for
 * at most Job\ChunkedJob::BUDGET_SECONDS.
 */
class DiscussionEndpoints
{
    public function __construct(
        private Queue $queue,
        private ConnectionInterface $db,
        private TranslatorInterface $translator,
    ) {
    }

    public function __invoke(): array
    {
        return [
            Endpoint\Endpoint::make('postcards.rebuild')
                ->route('POST', '/postcards-rebuild')
                ->authenticated()
                ->admin()
                ->action(function () {
                    $this->queue->push(new RebuildCards());

                    return ['meta' => ['queued' => true]];
                }),

            Endpoint\Endpoint::make('postcards.importViews')
                ->route('POST', '/postcards-import-views')
                ->authenticated()
                ->admin()
                ->action(function () {
                    // Only FoF or michaelbelgium Discussion Views add this column. Checked
                    // here, once per admin click, not decided at boot: the import is meant
                    // for after that extension is disabled, while its column is still there.
                    if (! $this->db->getSchemaBuilder()->hasColumn('discussions', 'view_count')) {
                        throw new ValidationException(['views' => $this->translator->trans('ernestdefoe-postcards.api.no_views_to_import')]);
                    }

                    $this->queue->push(new ImportViews());

                    return ['meta' => ['queued' => true]];
                }),
        ];
    }
}
