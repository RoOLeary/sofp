<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Models\Venue;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BackfillVenues extends Command
{
    protected $signature = 'ple:backfill-venues {--dry-run}';

    protected $description = 'Create venues from legacy event data';

    public function handle(): int
    {
        $events = Event::query()
            ->whereNotNull('venue')
            ->whereNull('venue_id')
            ->get()
            ->filter(fn ($event) => filled(trim($event->venue)));

        $groups = $events->groupBy(
            fn ($event) => trim($event->venue)
        );

        $this->table(
            ['Venue', 'Slug', 'Events'],
            $groups->map(fn ($events, $name) => [
                $name,
                Str::slug($name),
                $events->count(),
            ])->values()->all()
        );

        if ($this->option('dry-run')) {
            $this->info('Dry run complete. No changes made.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($groups) {
            foreach ($groups as $name => $events) {
                $venue = Venue::firstOrCreate(
                    ['name' => $name],
                    ['slug' => Str::slug($name)]
                );

                Event::query()
                    ->whereIn('id', $events->pluck('id'))
                    ->whereNull('venue_id')
                    ->update([
                        'venue_id' => $venue->id,
                    ]);
            }
        });

        $this->info('Venue backfill completed successfully.');

        return self::SUCCESS;
    }
}