<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\EventResource;
use App\Models\Event;

class EventController extends Controller
{
    public function index()
    {
        $events = Event::query()
            ->with([
                'category',
                'ticketTypes' => fn ($query) =>
                    $query->where('is_active', true),
            ])
            ->when(!app()->isLocal(), fn ($query) =>
                $query->where('status', 'published')
            )
            ->orderBy('starts_at')
            ->get();

        return EventResource::collection($events);
    }

    public function show(Event $event)
    {
        abort_unless(
            app()->isLocal() || $event->status === 'published',
            404
        );

        $event->load([
            'category',
            'ticketTypes' => fn ($query) =>
                $query->where('is_active', true),
        ]);

        return new EventResource($event);
    }
}