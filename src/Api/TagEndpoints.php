<?php

namespace ErnestDefoe\Postcards\Api;

use ErnestDefoe\Postcards\Cover\CoverStore;
use ErnestDefoe\Postcards\Cover\UploadedImage;
use Flarum\Api\Context;
use Flarum\Api\Endpoint;
use Illuminate\Support\Arr;

/**
 * Cover uploads, the way core uploads an avatar: actions on the tags
 * resource, admin only.
 *
 * POST/DELETE /api/tags/{id}/postcards-cover answer with the tag, so its new
 * `postcardsCover` arrives with it. The forum's default cover is on the forum
 * resource (ForumEndpoints), since it needs no tag.
 */
class TagEndpoints
{
    public function __construct(
        private CoverStore $covers,
        private UploadedImage $uploads,
    ) {
    }

    public function __invoke(): array
    {
        return [
            Endpoint\Endpoint::make('postcards.cover.upload')
                ->route('POST', '/{id}/postcards-cover')
                ->authenticated()
                ->admin()
                ->action(function (Context $context) {
                    $this->covers->put((int) $context->model->id, $this->file($context));

                    return $context->model;
                }),

            Endpoint\Endpoint::make('postcards.cover.delete')
                ->route('DELETE', '/{id}/postcards-cover')
                ->authenticated()
                ->admin()
                ->action(function (Context $context) {
                    $this->covers->remove((int) $context->model->id);

                    return $context->model;
                }),
        ];
    }

    private function file(Context $context): string
    {
        return $this->uploads->bytes(Arr::get($context->request->getUploadedFiles(), 'cover'));
    }
}
