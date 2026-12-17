<?php

namespace ErnestDefoe\Postcards\Integration;

use ErnestDefoe\Postcards\Cover\UploadResolver;
use FoF\Upload\File;

/**
 * fof/upload's files, looked up by uuid. Only registered while fof/upload is
 * enabled, so its classes are never loaded otherwise. Runs when a first post
 * is saved or covers are rebuilt (one query per batch), never when the list
 * is read.
 */
class FofUploads implements UploadResolver
{
    public function resolveMany(array $uuids): array
    {
        if ($uuids === []) {
            return [];
        }

        $found = [];

        foreach (File::query()->whereIn('uuid', array_values(array_unique($uuids)))->get() as $file) {
            $url = (string) $file->url;

            if ($url === '') {
                continue;
            }

            $width = (int) ($file->getAttribute('image_width') ?? 0);
            $height = (int) ($file->getAttribute('image_height') ?? 0);
            $found[(string) $file->uuid] = ['url' => $url, 'width' => $width ?: null, 'height' => $height ?: null];
        }

        return $found;
    }
}
