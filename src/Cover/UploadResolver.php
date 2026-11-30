<?php

namespace ErnestDefoe\Postcards\Cover;

/**
 * Turns fof/upload file uuids into their URL and size. Newer fof/upload posts
 * store only the uuid in the post; the URL is filled in at render time.
 *
 * Bound to the fof/upload implementation only while that extension is enabled
 * (extend.php); otherwise CardWriter gets none and such a picture is no cover.
 */
interface UploadResolver
{
    /**
     * One query for any number of uuids.
     *
     * @param string[] $uuids
     * @return array<string, array{url: string, width: ?int, height: ?int}>
     */
    public function resolveMany(array $uuids): array;
}
