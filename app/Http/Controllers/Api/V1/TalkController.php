<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\TalkResource;
use App\Models\Event;
use App\Models\Speaker;
use App\Models\Talk;

class TalkController extends Controller
{
    /**
     * All published talks for an event.
     */
    public function index(Event $event)
    {
        abort_unless($event->status === 'published', 404);

        $talks = $event->talks()
            ->publiclyVisible()
            ->with([
                'event',
                'speakers' => fn ($query) => $query->publiclyVisible(),
            ])
            ->orderBy('starts_at')
            ->orderBy('title')
            ->get();

        return TalkResource::collection($talks);
    }

    /**
     * Individual talk details.
     */
    public function show(Talk $talk)
    {
        $talk = Talk::query()
            ->publiclyVisible()
            ->with([
                'event',
                'speakers' => fn ($query) => $query->publiclyVisible(),
            ])
            ->findOrFail($talk->getKey());

        return new TalkResource($talk);
    }

    /**
     * Published talks associated with a speaker.
     */
    public function forSpeaker(Speaker $speaker)
    {
        abort_unless($speaker->status === 'published', 404);
        $talks = $speaker->talks()
            ->publiclyVisible()
            ->with([
                'event',
                'speakers' => fn ($query) => $query->publiclyVisible(),
            ])
            ->orderBy('starts_at')
            ->orderBy('title')
            ->get();

        return TalkResource::collection($talks);
    }
}