<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\VenueResource;
use App\Models\Event;
use App\Models\Speaker;
use App\Models\Talk;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class SpeakerController extends Controller
{
    /**
     * All publicly visible speakers.
     */
    public function index(Request $request)
    {
        $speakers = $this->speakerQuery()
            ->when(
                $request->boolean('featured'),
                fn ($query) => $query->where('speakers.is_featured', true)
            )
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
     * Shared query for publicly visible speakers
     * and their published talks.
     */
    private function speakerQuery(?Event $event = null): Builder
    {
        $talkFilter = function ($query) use ($event) {
            $query->publiclyVisible();

            if ($event) {
                $query->where('talks.event_id', $event->id);
            }
        };

        return Speaker::query()
            ->publiclyVisible()

            ->when($event !== null, function ($query) use ($talkFilter) {
                $query->whereHas('talks', $talkFilter);
            })

            ->with([
                'category',

                'talks' => function ($query) use ($talkFilter) {
                    $talkFilter($query);

                    $query
                        ->with([
                            'event.venueRecord',
                            'venue',
                        ])
                        ->orderByRaw(
                            'CASE WHEN talks.starts_at IS NULL THEN 1 ELSE 0 END'
                        )
                        ->orderBy('talks.starts_at')
                        ->orderBy('talks.id');
                },
            ]);
    }

    /**
     * Resolve the effective venue for a talk.
     *
     * Explicit talk venue takes precedence.
     * Otherwise inherit the parent event venue.
     */
    private function formatVenue(Talk $talk): array
    {
        $venue = $talk->venue
            ?? $talk->event?->venueRecord;

        return [

            'venueId' => $venue
                ? (string) $venue->id
                : null,

            'venue' => $venue
                ? new VenueResource($venue)
                : null,

            'venueInherited' => $venue !== null
                && $talk->venue_id === null,

        ];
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

            ...$this->formatVenue($talk),

        ])->values();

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

            ...$this->formatVenue($talk),

        ])->values();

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

            'appearances' => $appearances,

        ];
    }
}