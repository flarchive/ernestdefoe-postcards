<?php

namespace ErnestDefoe\Postcards\Api;

use ErnestDefoe\Postcards\Cover\CoverStore;
use ErnestDefoe\Postcards\Cover\UploadedImage;
use Flarum\Api\Context;
use Flarum\Api\Endpoint;
use Illuminate\Support\Arr;

/**
 * POST/DELETE /api/postcards-default-cover: the forum's default cover, shown
 * on discussions with no picture and no tag cover. Admin only; answers with
 * the cover's URL in `meta`.
 */
class ForumEndpoints
{
    public function __construct(
        private CoverStore $covers,
        private UploadedImage $uploads,
    ) {
    }

    public function __invoke(): array
    {
        return [
            Endpoint\Endpoint::make('postcards.defaultCover.upload')
                ->route('POST', '/postcards-default-cover')
                ->authenticated()
                ->admin()
                ->action(function (Context $context) {
                    $bytes = $this->uploads->bytes(Arr::get($context->request->getUploadedFiles(), 'cover'));

                    return ['meta' => ['url' => $this->covers->put(null, $bytes)]];
                }),

            Endpoint\Endpoint::make('postcards.defaultCover.delete')
                ->route('DELETE', '/postcards-default-cover')
                ->authenticated()
                ->admin()
                ->action(function () {
                    $this->covers->remove(null);

                    return ['meta' => ['url' => null]];
                }),
        ];
    }
}
