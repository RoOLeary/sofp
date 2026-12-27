<?php

namespace App\Console\Commands;

use App\Services\Media\ThumbnailService;
use App\Services\Media\MediaCatalogue;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

class GenerateMediaThumbnails extends Command
{
    protected $signature = 'media:thumbnails {--force}';

    protected $description = 'Generate WebP thumbnails for media assets';

    public function handle(ThumbnailService $service, MediaCatalogue $catalogue): int
    {
        $disk = Storage::disk(
            config('filesystems.media_disk', 'public')
        );

        $paths = $disk->allFiles();
        $existing = array_fill_keys($paths, true);

        $generated = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($paths as $path) {
            if (
                ! $catalogue->allows($path)
                || ! $service->supports($path)
            ) {
                continue;
            }

            if (
                ! $this->option('force')
                && isset($existing[$service->path($path)])
            ) {
                $skipped++;

                continue;
            }

            try {
                $service->generate($path);

                $this->info("Generated: {$path}");

                $generated++;
            } catch (Throwable $exception) {
                $this->error(
                    "Failed: {$path} — {$exception->getMessage()}"
                );

                $failed++;
            }
        }

        $catalogue->forget();

        $this->newLine();

        $this->table(
            ['Metric', 'Total'],
            [
                ['Generated', $generated],
                ['Skipped', $skipped],
                ['Failed', $failed],
            ]
        );

        return $failed > 0
            ? self::FAILURE
            : self::SUCCESS;
    }
}