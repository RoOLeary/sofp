<?php

namespace App\Services\Media;

use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ThumbnailService
{
    public const DIRECTORY = '_thumbnails';

    public function supports(string $path): bool
    {
        return in_array(
            strtolower(pathinfo($path, PATHINFO_EXTENSION)),
            ['jpg', 'jpeg', 'png', 'webp', 'gif'],
            true
        );
    }

    public function path(string $source): string
    {
        return self::DIRECTORY.'/'.sha1($source).'.webp';
    }

    public function generate(string $source): string
    {
        $disk = Storage::disk(
            config('filesystems.media_disk', 'public')
        );

        if (! $this->supports($source)) {
            throw new RuntimeException('Unsupported image format.');
        }

        $stream = $disk->readStream($source);

        if (! is_resource($stream)) {
            throw new RuntimeException('Unable to read image.');
        }

        try {
            $contents = stream_get_contents(
                $stream,
                20 * 1024 * 1024 + 1
            );
        } finally {
            fclose($stream);
        }

        if ($contents === false || strlen($contents) > 20 * 1024 * 1024) {
            throw new RuntimeException('Image exceeds processing limit.');
        }

        $dimensions = @getimagesizefromstring($contents);

        if (! $dimensions || $dimensions[0] * $dimensions[1] > 24_000_000) {
            throw new RuntimeException('Invalid or oversized image.');
        }

        $image = @imagecreatefromstring($contents);

        if (! $image) {
            throw new RuntimeException('Unable to decode image.');
        }

        $thumbnail = null;

        try {
            $width = imagesx($image);
            $height = imagesy($image);

            $ratio = min(480 / $width, 480 / $height, 1);

            $newWidth = max(1, (int) round($width * $ratio));
            $newHeight = max(1, (int) round($height * $ratio));

            $thumbnail = imagecreatetruecolor(
                $newWidth,
                $newHeight
            );

            if (! $thumbnail) {
                throw new RuntimeException('Unable to allocate thumbnail.');
            }

            imagealphablending($thumbnail, false);
            imagesavealpha($thumbnail, true);

            if (! imagecopyresampled(
                $thumbnail,
                $image,
                0,
                0,
                0,
                0,
                $newWidth,
                $newHeight,
                $width,
                $height
            )) {
                throw new RuntimeException('Unable to resize image.');
            }

            ob_start();

            try {
                $success = imagewebp($thumbnail, null, 80);
                $webp = ob_get_contents();
            } finally {
                ob_end_clean();
            }

            if (! $success || ! $webp) {
                throw new RuntimeException('WebP encoding failed.');
            }

            $path = $this->path($source);

            if (! $disk->put($path, $webp)) {
                throw new RuntimeException('Unable to save thumbnail.');
            }

            return $path;
        } finally {
            if ($thumbnail instanceof \GdImage) {
                imagedestroy($thumbnail);
            }

            imagedestroy($image);
        }
    }
}