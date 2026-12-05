<?php

namespace ErnestDefoe\Postcards\Integration;

use ErnestDefoe\Postcards\Cover\UploadResolver;
use Flarum\Foundation\AbstractServiceProvider;

/** Registered only while fof/upload is enabled (extend.php). */
class FofUploadsProvider extends AbstractServiceProvider
{
    public function register(): void
    {
        $this->container->bind(UploadResolver::class, FofUploads::class);
    }
}
