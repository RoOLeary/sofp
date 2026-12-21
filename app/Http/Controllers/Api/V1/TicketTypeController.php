<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\TicketTypeResource;
use App\Models\Event;

class TicketTypeController extends Controller
{
    public function index(Event $event)
    {
        abort_unless(
            app()->isLocal() || $event->status === 'published',
            404
        );

        $ticketTypes = $event->ticketTypes()
            ->active()
            ->withInventory()
            ->orderBy('price')
            ->get();

        return TicketTypeResource::collection($ticketTypes);
    }

    public function show(Event $event, int $ticketType)
    {
        abort_unless(
            app()->isLocal() || $event->status === 'published',
            404
        );

        $ticket = $event->ticketTypes()
            ->active()
            ->withInventory()
            ->findOrFail($ticketType);

        return new TicketTypeResource($ticket);
    }
}