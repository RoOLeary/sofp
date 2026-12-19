<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Speaker;

class SpeakerController extends Controller
{
    public function index()
    {
        $events = Event::query()
            ->where('status', 'published')
            ->with('speakers.category')
            ->get();

        $speakers = $events
            ->flatMap(fn ($event) =>
                $event->speakers->map(fn ($speaker) =>
                    $this->formatSpeaker($speaker, $event)
                )
            )
            ->sortBy('name')
            ->values();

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