<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('speakers', function (Blueprint $table) {
            $table->string('status')
                ->default('draft')
                ->index();

            $table->boolean('is_featured')
                ->default(false);
        });

        DB::table('speakers')
            ->whereIn('id', function ($query) {
                $query->select('event_speaker.speaker_id')
                    ->from('event_speaker')
                    ->join(
                        'events',
                        'events.id',
                        '=',
                        'event_speaker.event_id'
                    )
                    ->where('events.status', 'published');
            })
            ->orWhereIn('id', function ($query) {
                $query->select('talk_speaker.speaker_id')
                    ->from('talk_speaker')
                    ->join(
                        'talks',
                        'talks.id',
                        '=',
                        'talk_speaker.talk_id'
                    )
                    ->join(
                        'events',
                        'events.id',
                        '=',
                        'talks.event_id'
                    )
                    ->where('talks.status', 'published')
                    ->where('events.status', 'published');
            })
            ->update([
                'status' => 'published',
            ]);
    }

    public function down(): void
    {
        Schema::table('speakers', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropColumn(['status', 'is_featured']);
        });
    }
};