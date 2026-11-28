<?php

namespace ErnestDefoe\Postcards\Cover;

use Flarum\Foundation\ValidationException;
use Flarum\Locale\TranslatorInterface;
use Psr\Http\Message\UploadedFileInterface;

/**
 * Checks an uploaded cover BY ITS BYTES before anything decodes it: the type
 * is sniffed from the content (the client's name and type are ignored), and
 * the canvas size is read from the header, because a small file can declare a
 * huge canvas and decoding it would exhaust memory.
 */
class UploadedImage
{
    public const MAX_BYTES = 5 * 1024 * 1024;

    public const ALLOWED = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    /** Decoding costs ~4 bytes a pixel, so this caps one decode near 100 MB. */
    public const MAX_PIXELS = 25_000_000;

    public function __construct(private TranslatorInterface $translator)
    {
    }

    /** @return string the file's bytes, once they've passed every check */
    public function bytes(mixed $file): string
    {
        if (! $file instanceof UploadedFileInterface || $file->getError() !== UPLOAD_ERR_OK) {
            $this->fail('no_image');
        }

        if ((int) $file->getSize() > self::MAX_BYTES) {
            $this->fail('too_large');
        }

        $bytes = (string) $file->getStream();
        $type = (string) (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);

        if (! in_array($type, self::ALLOWED, true)) {
            $this->fail('bad_type');
        }

        $size = getimagesizefromstring($bytes);

        if (! $size || $size[0] < 1 || $size[1] < 1 || $size[0] * $size[1] > self::MAX_PIXELS) {
            $this->fail('too_many_pixels');
        }

        return $bytes;
    }

    private function fail(string $key): never
    {
        throw new ValidationException(['cover' => $this->translator->trans('ernestdefoe-postcards.api.'.$key)]);
    }
}
