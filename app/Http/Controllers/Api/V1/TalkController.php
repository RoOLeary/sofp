<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\TalkResource;
use App\Models\Event;
use App\Models\Speaker;
use App\Models\Talk;
use Illuminate\Database\Eloquent\Builder;

class TalkController extends Controller
{
    /**
     * All publicly visible Talks.
     */
    public function catalogue()
    {
        $talks = $this->publicTalksQuery()
            ->get();

        return TalkResource::collection($talks);
    }

    /**
     * Published Talks for a specific Event.
     */
    public function index(Event $event)
    {
        abort_unless(
            $event->status === 'published',
            404
        );

        $talks = $this->publicTalksQuery()

            ->where('talks.event_id', $event->id)

            ->get();

        return TalkResource::collection($talks);
    }

    /**
     * Individual Talk details.
     */
    public function show(Talk $talk)
    {
        $talk = $this->publicTalksQuery()

            ->findOrFail($talk->getKey());

        return new TalkResource($talk);
    }

    /**
     * Published Talks associated with a Speaker.
     */
    public function forSpeaker(Speaker $speaker)
    {
        abort_unless(
            $speaker->status === 'published',
            404
        );

        $talks = $this->publicTalksQuery()

            ->whereHas(
                'speakers',
                fn ($query) => $query->whereKey($speaker->id)
            )

            ->get();

        return TalkResource::collection($talks);
    }

    /**
     * Shared query for publicly visible Talks.
     */
    private function publicTalksQuery(): Builder
    {
        return Talk::query()

            ->publiclyVisible()

            ->with([
                'event.venueRecord',

                'venue',

                'speakers' => fn ($query) =>
                    $query->publiclyVisible(),
            ])

            ->orderByRaw(
                'CASE WHEN talks.starts_at IS NULL
                THEN 1 ELSE 0 END'
            )

            ->orderBy('talks.starts_at')

            ->orderBy('talks.title')

            ->orderBy('talks.id');
    }
}