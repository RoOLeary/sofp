<?php

namespace App\Services\Developer;

use App\Http\Controllers\Api\V1\EventController;
use App\Models\Event;
use App\Models\Ticket;
use Illuminate\Support\Facades\Gate;

final class ApiInspector
{
    public function inspect(Event|Ticket $record): array
    {
        Gate::authorize('inspect-api');

        return $record instanceof Event
            ? $this->event($record)
            : $this->ticket($record);
    }

    private function event(Event $event): array
    {
        $published = $event->status === 'published';

        $available = $published || app()->isLocal();

        return [
            'title' => $event->title,
            'entity' => 'Event',
            'method' => 'GET',

            'endpoint' => route(
                'api.v1.events.show',
                ['event' => $event->slug]
            ),

            'visibility' => $published
                ? 'Public'
                : 'Not publicly published',

            'color' => $published ? 'green' : 'amber',

            'description' => $available
                ? 'Event detail and published programme.'
                : 'This event is not available through the production public API.',

            'payload' => $available
                ? app(EventController::class)
                    ->show($event->fresh())
                    ->response()
                    ->getData(true)
                : null,

            'note' => 'Resource preview; no HTTP request was performed.',
        ];
    }

    private function ticket(Ticket $ticket): array
    {
        return [
            'title' => $ticket->reference,
            'entity' => 'Issued ticket',
            'method' => 'GET',

            'endpoint' => route(
                'api.v1.me.tickets.index'
            ),

            'visibility' => 'Owner authenticated',
            'color' => 'amber',

            'description' =>
                'Issued tickets are retrieved through the authenticated attendee ticket collection.',

            'payload' => [
                'id' => $ticket->id,
                'status' => $ticket->status,
                'issued_at' =>
                    $ticket->issued_at?->toIso8601String(),
                'redeemed_at' =>
                    $ticket->redeemed_at?->toIso8601String(),
            ],

            'related' => [
                'method' => 'POST',
                'label' => 'Cancel ticket',
                'endpoint' => route(
                    'api.v1.me.tickets.cancel',
                    ['ticket' => $ticket->id]
                ),
            ],

            'note' =>
                'Redacted record preview. Attendee details and admission credentials are intentionally omitted. No attendee authentication is impersonated.',
        ];
    }
}
