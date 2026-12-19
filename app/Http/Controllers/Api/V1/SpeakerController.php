<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Speaker;

class SpeakerController extends Controller
{
    public function index()
    {
    $speakers = Speaker::query()

        ->whereHas('events', function ($query) {
            $query->where('events.status', 'published');
        })

        ->with([
            'category',
            'events' => fn ($query) =>
                $query->where('events.status', 'published'),
        ])

        ->orderBy('name')
        ->get()

        ->map(fn ($speaker) => [

            'id' => (string) $speaker->id,

            'slug' => $speaker->slug,

            'name' => $speaker->name,

            'role' => $speaker->role ?? '',

            'bio' => $speaker->bio ?? '',

            'imageUrl' => $speaker->image_url ?? '',

            'category' => $speaker->category?->name,

            'appearances' => $speaker->events
                ->map(fn ($event) => [

                    'eventId' => (string) $event->id,

                    'eventTitle' => $event->title,

                    'talkTitle' => $event->pivot->talk_title ?? '',

                ])->values(),

        ]);

    return response()->json([
        'data' => $speakers,
    ]);
}

    public function forEvent(Event $event)
    {
        abort_unless($event->status === 'published', 404);

        $speakers = $event->speakers()
            ->with('category')
            ->orderBy('speakers.name')
            ->get()
            ->map(fn ($speaker) =>
                $this->formatSpeaker($speaker, $event)
            );

        return response()->json([
            'data' => $speakers,
        ]);
    }

    private function formatSpeaker(
        Speaker $speaker,
        Event $event
    ): array {
        return [
            'id' => (string) $speaker->id,

            'appearanceId' => "{$speaker->id}-{$event->id}",

            'name' => $speaker->name,

            'role' => $speaker->role ?? '',

            'bio' => $speaker->bio ?? '',

            'imageUrl' => $speaker->image_url ?? '',

            'talkTitle' => $speaker->pivot->talk_title ?? '',

            'eventId' => (string) $event->id,

            'category' => $speaker->category?->name,
        ];
    }
}