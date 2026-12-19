<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Event;

class SpeakerController extends Controller
{
    public function index(Event $event)
    {
        abort_unless(
            app()->isLocal() || $event->status === 'published',
            404
        );

        $speakers = $event->speakers()
            ->with('category')
            ->orderBy('speakers.name')
            ->get()
            ->map(fn ($speaker) => [

                'id' => (string) $speaker->id,

                'name' => $speaker->name,

                'role' => $speaker->role ?? '',

                'bio' => $speaker->bio ?? '',

                'imageUrl' => $speaker->image_url ?? '',

                'talkTitle' => $speaker->pivot->talk_title ?? '',

                'eventId' => (string) $event->id,

                'category' => $speaker->category?->name,

            ]);

        return response()->json([
            'data' => $speakers,
        ]);
    }
}