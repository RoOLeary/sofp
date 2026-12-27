<?php

namespace App\Services\Media;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class MediaCatalogue
{
    private const DIRECTORIES = [
        'media', 'events', 'speakers', 'talks',
    ];

    public function __construct(
        private ThumbnailService $thumbnails,
    ) {}

    private function disk()
    {
        return Storage::disk(
            config('filesystems.media_disk', 'public')
        );
    }

    private function cacheKey(): string
    {
        return 'media-catalogue:v1:'.
            config('filesystems.media_disk', 'public');
    }

    public function forget(): void
    {
        Cache::forget($this->cacheKey());
    }

    public function allows(string $path): bool
    {
        $parts = explode('/', $path);

        return count($parts) > 1
            && in_array($parts[0], self::DIRECTORIES, true)
            && !str_contains($path, '\\')
            && collect($parts)->every(
                fn ($part) => $part !== ''
                    && !str_starts_with($part, '.')
            );
    }

    public function isImage(string $path): bool
    {
        return $this->allows($path)
            && in_array(
                strtolower(pathinfo($path, PATHINFO_EXTENSION)),
                ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif'],
                true
            );
    }

    public function files(): array
    {
        return Cache::remember(
            $this->cacheKey(),
            now()->addMinute(),
            function () {
                $disk = $this->disk();

                $entries = [];
                $existing = [];

                foreach (
                    $disk->getDriver()->listContents('', true)
                    as $entry
                ) {
                    if (!$entry->isFile()) {
                        continue;
                    }

                    $path = $entry->path();
                    $existing[$path] = true;

                    if ($this->allows($path)) {
                        $entries[$path] = $entry->fileSize();
                    }
                }

                $files = [];

                foreach ($entries as $path => $bytes) {
                    $ext = strtolower(
                        pathinfo($path, PATHINFO_EXTENSION)
                    );

                    $type = match (true) {
                        $this->isImage($path) => 'image',
                        in_array($ext, ['mp3', 'wav', 'ogg', 'm4a']) => 'audio',
                        in_array($ext, ['mp4', 'mov', 'webm']) => 'video',
                        default => 'document',
                    };

                    $size = match (true) {
                        $bytes === null => '—',
                        $bytes >= 1048576 => round($bytes / 1048576, 1).' MB',
                        $bytes >= 1024 => round($bytes / 1024, 1).' KB',
                        default => $bytes.' B',
                    };

                    $thumbnail = $this->thumbnails->path($path);

                    $files[] = [
                        'id' => sha1($path),
                        'name' => basename($path),
                        'path' => $path,
                        'folder' => dirname($path),
                        'type' => $type,
                        'ext' => strtoupper($ext),
                        'bytes' => $bytes,
                        'size' => $size,
                        'url' => $disk->url($path),
                        'thumbnail_url' => $type === 'image'
                            && isset($existing[$thumbnail])
                                ? $disk->url($thumbnail)
                                : null,
                    ];
                }

                return $files;
            }
        );
    }

    public function upload(
        UploadedFile $file,
        string $directory = 'media',
    ): string {
        if (!in_array($directory, self::DIRECTORIES, true)) {
            throw new RuntimeException('Invalid media directory.');
        }

        $path = $file->store(
            $directory,
            config('filesystems.media_disk', 'public')
        );

        if (!$path) {
            throw new RuntimeException('Unable to store media.');
        }

        if ($this->thumbnails->supports($path)) {
            try {
                $this->thumbnails->generate($path);
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        $this->forget();

        return $path;
    }
}
