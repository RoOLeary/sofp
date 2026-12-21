<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\EventResource;
use App\Models\Event;

class EventController extends Controller
{
    /**
     * Event catalogue.
     */
    public function index()
    {
        $events = Event::query()

            ->with([
                'category',

                'venueRecord',

                'ticketTypes' => fn ($query) =>
                    $query->active()->withInventory(),
            ])

            ->when(
                !app()->isLocal(),
                fn ($query) => $query->where(
                    'status',
                    'published'
                )
            )

            ->orderBy('starts_at')
            ->orderBy('title')
            ->get();

        return EventResource::collection($events);
    }

    /**
     * Individual Event and its programme.
     */
    public function show(Event $event)
    {
        abort_unless(
            app()->isLocal() ||
            $event->status === 'published',
            404
        );

        $event->load([

            'category',

            'venueRecord',

            'ticketTypes' => fn ($query) =>
                $query->active()->withInventory(),

            'talks' => function ($query) {

                $query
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
                    ->orderBy('talks.title');

            },

        ]);

        return new EventResource($event);
    }
}