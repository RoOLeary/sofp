<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $appearances = DB::table('event_speaker')
            ->whereNotNull('talk_title')
            ->orderBy('event_id')
            ->orderBy('speaker_id')
            ->get();

        foreach ($appearances as $appearance) {
            $title = trim($appearance->talk_title);

            if ($title === '') {
                continue;
            }

            $baseSlug = Str::slug($title) ?: 'talk';
            $slug = $baseSlug;
            $counter = 2;

            while (
                DB::table('talks')
                    ->where('event_id', $appearance->event_id)
                    ->where('slug', $slug)
                    ->exists()
            ) {
                $slug = $baseSlug . '-' . $counter++;
            }

            $talkId = DB::table('talks')->insertGetId([
                'event_id' => $appearance->event_id,
                'title' => $title,
                'slug' => $slug,
                'type' => 'talk',
                'status' => 'published',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('talk_speaker')->insert([
                'talk_id' => $talkId,
                'speaker_id' => $appearance->speaker_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Intentionally preserve migrated talk data.
    }
};