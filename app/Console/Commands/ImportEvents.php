<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Models\EventCategory;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ImportEvents extends Command
{
    protected $signature = 'ple:import-events
        {file : Path to the exported events.json}
        {--dry-run : Preview without writing (default)}
        {--commit : Insert the previewed events}
        {--status=draft : Laravel status for scheduled events}
        {--cancelled-status=cancelled : Laravel status for cancelled events}
        {--allow-uncategorised : Permit null category IDs}
        {--repeat-existing-titles : Include later sessions of the three existing titles}';

    protected $description = 'Import Motion demo events without updating existing records';

    private const EXISTING_TITLES = [
        'human by design', 'beyond tomorrow', 'street breakfast',
    ];

    private const CATEGORY_NAMES = [
        'music' => 'Talks',
        'language' => 'Workshops',
        'literature' => 'Ideas',
        'family' => 'Everyone',
        'heritage' => 'Outside',
        'community' => 'The City',
        'theatre' => 'Stage',
        'online' => 'Online',
    ];

    public function handle(): int
    {
        if ($this->option('dry-run') && $this->option('commit')) {
            $this->error('Choose either --dry-run or --commit, not both.');
            return self::FAILURE;
        }

        try {
            $path = $this->argument('file');
            if (!is_file($path) || !is_readable($path)) {
                throw new RuntimeException("Cannot read {$path}");
            }

            $records = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($records) || !array_is_list($records)) {
                throw new RuntimeException('Expected an array of event objects.');
            }

            $categories = EventCategory::query()->get();
            $existingSlugs = Event::query()->pluck('slug')->flip();
            $plan = [];
            $missingCategories = [];
            $seenIds = [];
            $skipped = 0;
            $existingTitles = 0;

            foreach ($records as $record) {
                if (!is_array($record)
                    || empty($record['id']) || empty($record['title'])
                    || empty($record['startAt'])) {
                    throw new RuntimeException('An event is missing its ID, title or start time.');
                }

                $id = (string) $record['id'];
                $title = trim($record['title']);

                if (isset($seenIds[$id])) {
                    throw new RuntimeException("Duplicate seed ID: {$id}");
                }
                $seenIds[$id] = true;

                // These original occurrences are represented by manual records.
                if (in_array($id, ['evt-001', 'evt-002', 'evt-014'], true)) {
                    $existingTitles++;
                    continue;
                }

                if (!$this->option('repeat-existing-titles')
                    && in_array(Str::lower($title), self::EXISTING_TITLES, true)) {
                    $existingTitles++;
                    continue;
                }

                // Deterministic slug: repeated titles are separate sessions.
                $slug = Str::slug($title) . '-' . Str::slug($id);
                if ($existingSlugs->has($slug)) {
                    $skipped++;
                    continue;
                }

                $categoryKey = $record['categoryId'] ?? '';
                $candidates = array_unique([
                    Str::slug($categoryKey),
                    Str::slug(self::CATEGORY_NAMES[$categoryKey] ?? $categoryKey),
                ]);
                $matches = $categories->filter(function ($category) use ($candidates) {
                    $attributes = $category->getAttributes();
                    foreach (['name', 'title', 'slug'] as $field) {
                        if (!empty($attributes[$field])
                            && in_array(Str::slug($attributes[$field]), $candidates, true)) {
                            return true;
                        }
                    }
                    return false;
                });

                if ($matches->count() !== 1) {
                    $missingCategories[$categoryKey] = self::CATEGORY_NAMES[$categoryKey] ?? $categoryKey;
                }

                $startsAt = $this->normaliseDate($record['startAt']);
                $endsAt = isset($record['endAt']) ? $this->normaliseDate($record['endAt']) : null;

                if ($endsAt !== null && $endsAt->lessThanOrEqualTo($startsAt)) {
                    throw new RuntimeException("Invalid event interval: {$id}");
                }

                $image = $record['imageUrl'] ?? null;
                if (!is_string($image) || !preg_match('~^https?://~i', $image)) {
                    $image = null;
                }

                $venue = $record['venueId'] ?? null;

                $plan[] = [
                    'event_category_id' => $matches->count() === 1 ? $matches->first()->getKey() : null,
                    'title' => $title,
                    'slug' => $slug,
                    'description' => $record['description'] ?? null,
                    'venue' => $venue ? Str::headline($venue) : null,
                    'location' => null,
                    'image_url' => $image,
                    'link' => null, // RN booking links are example.com placeholders.
                    'starts_at' => $startsAt->format('Y-m-d H:i:s'),
                    'ends_at' => $endsAt?->format('Y-m-d H:i:s'),
                    'capacity' => $record['capacity'] ?? null,
                    'status' => ($record['status'] ?? '') === 'cancelled'
                        ? $this->option('cancelled-status') : $this->option('status'),
                ];
            }

            $this->table(
                ['Title', 'Category ID', 'Starts at (' . config('app.timezone', 'UTC') . ')', 'Venue', 'Status'],
                array_map(fn ($row) => [
                    $row['title'],
                    $row['event_category_id'] ?? 'UNMATCHED',
                    $row['starts_at'],
                    $row['venue'],
                    $row['status'],
                ], $plan)
            );

            $this->info('Source records: ' . count($records));
            $this->info("Existing manual titles/IDs skipped: {$existingTitles}");
            $this->info("Previously imported slugs skipped: {$skipped}");
            $this->info('New events: ' . count($plan));

            foreach ($missingCategories as $key => $name) {
                $this->warn("Unmatched or ambiguous category: {$key} ({$name})");
            }

            if (!$this->option('commit')) {
                $this->info('Dry run complete. No database changes made.');
                return self::SUCCESS;
            }

            if ($missingCategories && !$this->option('allow-uncategorised')) {
                $this->error('Resolve category mappings or use --allow-uncategorised to insert with null category IDs.');
                return self::FAILURE;
            }

            $created = DB::transaction(function () use ($plan) {
                $count = 0;
                foreach ($plan as $attributes) {
                    $event = Event::query()->firstOrCreate(
                        ['slug' => $attributes['slug']],
                        $attributes
                    );
                    $count += (int) $event->wasRecentlyCreated;
                }
                return $count;
            });

            $this->info("Imported {$created} new events. Existing records were not updated.");
            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }
    }

    private function normaliseDate(string $value): CarbonImmutable
    {
        // Handle seed values such as 2027-03-06T25:00:00+01:00.
        if (!preg_match('/^(\d{4}-\d{2}-\d{2})T(\d{2}):(\d{2}):(\d{2})(Z|[+-]\d{2}:\d{2})$/', $value, $parts)
            || (int) $parts[2] > 25
            || (int) $parts[3] > 59
            || (int) $parts[4] > 59) {
            throw new RuntimeException("Invalid seed datetime: {$value}");
        }

        $date = CarbonImmutable::parse($parts[1] . 'T00:00:00' . $parts[5]);
        if ($date->format('Y-m-d') !== $parts[1]) {
            throw new RuntimeException("Invalid seed calendar date: {$value}");
        }

        return $date->addSeconds(
            (int) $parts[2] * 3600 + (int) $parts[3] * 60 + (int) $parts[4]
        )->setTimezone(config('app.timezone', 'UTC'));
    }
}
