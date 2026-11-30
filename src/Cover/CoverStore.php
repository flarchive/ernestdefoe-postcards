<?php

namespace ErnestDefoe\Postcards\Cover;

use ErnestDefoe\Postcards\TagStyles;
use Flarum\Foundation\ValidationException;
use Flarum\Locale\TranslatorInterface;
use Flarum\Settings\SettingsRepositoryInterface;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Filesystem\Cloud;
use Illuminate\Contracts\Filesystem\Factory;
use Intervention\Image\ImageManager;

/**
 * The uploaded covers: one per tag, plus the forum's default.
 *
 * Files go on core's `flarum-assets` disk (where the logo lives), so the web
 * server serves them and any storage driver an admin configured applies. Each
 * upload is re-encoded once, at most 1600px wide, as WebP when the server can
 * write it and JPEG otherwise, under a random name. The file it replaces is
 * deleted after the new name is saved, and only names this store writes are
 * ever deleted.
 */
class CoverStore
{
    public const DEFAULT_KEY = 'ernestdefoe-postcards.default_cover';

    public const MAX_WIDTH = 1600;

    public const QUALITY = 82;

    /** The shape of every name put() writes. */
    private const NAME = '/^postcards-(tag-\d+|default)-[0-9a-f]{12}\.(webp|jpg)$/D';

    private ?Cloud $disk = null;

    /**
     * Built on every API request (the endpoint and field classes that use it
     * are), so the constructor only keeps references; the disk is opened on
     * first use.
     */
    public function __construct(
        private Factory $filesystem,
        private ImageManager $images,
        private SettingsRepositoryInterface $settings,
        private Cache $cache,
        private TranslatorInterface $translator,
        private TagStyles $styles,
    ) {
    }

    /** Store a tag's cover (or the default's, for $tagId null) and return its URL. */
    public function put(?int $tagId, string $bytes): string
    {
        $image = $this->images->read($bytes)->scaleDown(width: self::MAX_WIDTH);
        $webp = $this->images->driver()->supports('webp');
        $encoded = (string) ($webp ? $image->toWebp(self::QUALITY) : $image->toJpeg(self::QUALITY));
        $name = 'postcards-'.($tagId === null ? 'default' : 'tag-'.$tagId).'-'.bin2hex(random_bytes(6)).($webp ? '.webp' : '.jpg');

        $this->locked($tagId, function () use ($tagId, $name, $encoded) {
            $old = $this->path($tagId);
            $this->disk()->put($name, $encoded);

            try {
                $this->record($tagId, $name);
            } catch (\Throwable $e) {
                $this->disk()->delete($name);

                throw $e;
            }

            $this->deleteFile($old);
        });

        return $this->disk()->url($name);
    }

    public function remove(?int $tagId): void
    {
        $this->locked($tagId, function () use ($tagId) {
            $this->deleteFile($this->path($tagId));
            $this->record($tagId, null);
        });
    }

    public function url(?string $path): ?string
    {
        return $path ? $this->disk()->url($path) : null;
    }

    /** Deletes every file this store wrote. Called when the extension is purged. */
    public static function purge(Factory $filesystem): void
    {
        $disk = self::assets($filesystem);
        $disk->delete(array_values(preg_grep(self::NAME, $disk->files()) ?: []));
    }

    private function path(?int $tagId): ?string
    {
        $path = $tagId === null
            ? $this->settings->get(self::DEFAULT_KEY)
            : ($this->styles->all()[$tagId]['cover_path'] ?? null);

        return is_string($path) && $path !== '' ? $path : null;
    }

    private function record(?int $tagId, ?string $name): void
    {
        if ($tagId === null) {
            $this->settings->set(self::DEFAULT_KEY, $name ?? '');

            return;
        }

        $this->styles->set($tagId, 'cover_path', $name);
    }

    private function deleteFile(?string $path): void
    {
        if ($path !== null && preg_match(self::NAME, $path)) {
            $this->disk()->delete($path);
        }
    }

    /**
     * One change to one cover at a time. Never waits: this runs in an admin's
     * request, so a second change arriving meanwhile is refused (retry) rather
     * than holding a PHP worker.
     */
    private function locked(?int $tagId, callable $callback): void
    {
        $store = $this->cache->getStore();

        if (! $store instanceof LockProvider) {
            $callback();

            return;
        }

        $lock = $store->lock('postcards-cover:'.($tagId ?? 'default'), 30);

        if (! $lock->get()) {
            throw new ValidationException(['cover' => $this->translator->trans('ernestdefoe-postcards.api.busy')]);
        }

        try {
            $callback();
        } finally {
            $lock->release();
        }
    }

    private function disk(): Cloud
    {
        return $this->disk ??= self::assets($this->filesystem);
    }

    private static function assets(Factory $filesystem): Cloud
    {
        $disk = $filesystem->disk('flarum-assets');

        if (! $disk instanceof Cloud) {
            throw new \RuntimeException('The flarum-assets disk cannot produce public URLs.');
        }

        return $disk;
    }
}
