<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Speaker;

class SpeakerController extends Controller
{
    /**
     * All publicly visible speakers.
     */
    public function index()
    {
        $speakers = $this->speakerQuery()
            ->orderBy('name')
            ->get()
            ->map(fn ($speaker) => $this->formatSpeaker($speaker));

        return response()->json([
            'data' => $speakers,
        ]);
    }

    /**
     * Individual speaker profile.
     */
    public function show(Speaker $speaker)
    {
        $speaker = $this->speakerQuery()
            ->findOrFail($speaker->id);

        return response()->json([
            'data' => $this->formatSpeaker($speaker),
        ]);
    }

    /**
     * Speakers associated with a specific event.
     */
    public function forEvent(Event $event)
    {
        abort_unless($event->status === 'published', 404);

        $speakers = $this->speakerQuery($event)
            ->orderBy('name')
            ->get()
            ->map(function ($speaker) use ($event) {

                $data = $this->formatSpeaker($speaker);

                $talk = $speaker->talks->first();

                return array_merge($data, [

                    'appearanceId' => "{$speaker->id}-{$event->id}",

                    'eventId' => (string) $event->id,

                    'talkId' => $talk
                        ? (string) $talk->id
                        : null,

                    'talkTitle' => $talk?->title ?? '',

                ]);
            });

        return response()->json([
            'data' => $speakers,
        ]);
    }

    /**
     * Shared query for published speaker appearances.
    */
  
    private function speakerQuery(?Event $event = null)
    {
        $eventFilter = function ($query) use ($event) {
            $query->where('events.status', 'published');

            if ($event) {
                $query->where('events.id', $event->id);
            }
        };

        $talkFilter = function ($query) use ($event) {
            $query->publiclyVisible();

            if ($event) {
                $query->where('talks.event_id', $event->id);
            }
        };

        return Speaker::query()
            ->publiclyVisible()

        // Only restrict speakers by appearances when
        // explicitly requesting speakers for an event.

            ->when($event !== null, function ($query) use (
                $eventFilter,
                $talkFilter
            ) {
                $query->where(function ($query) use (
                    $eventFilter,
                    $talkFilter
                ) {
                    $query
                        ->whereHas('events', $eventFilter)
                        ->orWhereHas('talks', $talkFilter);
                });
            })

            ->with([
                'category',

                'events' => $eventFilter,

                'talks' => function ($query) use ($talkFilter) {
                    $talkFilter($query);

                    $query
                        ->with('event')
                        ->orderByRaw(
                            'CASE WHEN talks.starts_at IS NULL THEN 1 ELSE 0 END'
                        )
                        ->orderBy('talks.starts_at')
                        ->orderBy('talks.id');
                },
            ]);
    }

    /**
     * Format the reusable speaker profile.
     */
    private function formatSpeaker(Speaker $speaker): array
    {
        $talks = $speaker->talks->map(fn ($talk) => [

            'id' => (string) $talk->id,

            'eventId' => (string) $talk->event_id,

            'eventTitle' => $talk->event?->title ?? '',


            'title' => $talk->title,

            'slug' => $talk->slug,

            'excerpt' => $talk->excerpt,

            'type' => $talk->type,

            'stage' => $talk->stage,

            'imageUrl' => $talk->image_url,

            'startsAt' => $talk->starts_at?->toIso8601String(),

            'endsAt' => $talk->ends_at?->toIso8601String(),

        ])->values();

        /*
         * Appearances generated from dedicated talk records.
         */
        $appearances = $speaker->talks->map(fn ($talk) => [

            'appearanceId' =>
                "{$speaker->id}-{$talk->event_id}-{$talk->id}",

            'eventId' => (string) $talk->event_id,

            'eventTitle' => $talk->event?->title ?? '',

            'talkId' => (string) $talk->id,

            'talkTitle' => $talk->title,

            'type' => $talk->type,

            'stage' => $talk->stage,

            'startsAt' => $talk->starts_at?->toIso8601String(),

            'endsAt' => $talk->ends_at?->toIso8601String(),

        ]);

        /*
         * Retain direct event appearances where the speaker
         * has no published talks associated with that event.
         */
        $legacyAppearances = $speaker->events

            ->reject(fn ($event) =>
                $speaker->talks->contains(
                    fn ($talk) => $talk->event_id == $event->id
                )
            )

            ->map(fn ($event) => [

                'appearanceId' => "{$speaker->id}-{$event->id}",

                'eventId' => (string) $event->id,

                'eventTitle' => $event->title,

                'talkId' => null,

                'talkTitle' => '',

                'type' => null,

                'stage' => null,

                'startsAt' => null,

                'endsAt' => null,

            ]);

        return [

            'id' => (string) $speaker->id,

            'slug' => $speaker->slug,

            'name' => $speaker->name,

            'is_featured' => (bool) $speaker->is_featured,

            'role' => $speaker->role ?? '',

            'bio' => $speaker->bio ?? '',

            'imageUrl' => $speaker->image_url ?? '',

            'category' => $speaker->category?->name,

            'socialLinks' => (object) ($speaker->social_links ?? []),

            'talks' => $talks,

            'appearances' => $appearances
                ->concat($legacyAppearances)
                ->values(),

        ];
    }
}