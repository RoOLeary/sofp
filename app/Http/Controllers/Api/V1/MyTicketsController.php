<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MyTicketsController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $userId = $request->attributes->get('supabase_user_id');

        abort_unless(
            is_string($userId) && Str::isUuid($userId),
            401
        );

        $tickets = Ticket::query()
            ->whereHas(
                'orderItem.order.customer',
                fn ($query) => $query->where(
                    'supabase_user_id',
                    $userId
                )
            )
            ->with([
                'orderItem.order.event.venueRecord',
            ])
            ->orderByDesc('issued_at')
            ->get()
            ->map(function (Ticket $ticket) {
                $item = $ticket->orderItem;
                $order = $item->order;
                $event = $order->event;

                return [
                    'id' => $ticket->id,
                    'reference' => $ticket->reference,
                    'order_id' => $order->id,
                    'order_reference' => $order->reference,
                    'event_id' => $event->id,
                    'ticket_type_id' => $item->ticket_type_id,
                    'ticket_type' => $item->ticket_name,
                    'attendee_name' => $ticket->attendee_name,
                    'status' => $ticket->status,

                    'qr_token' => (
                        $ticket->status === 'valid' &&
                        $order->status === 'confirmed'
                    ) ? $ticket->qr_token : null,

                    'issued_at' => $ticket->issued_at?->toIso8601String(),
                    'redeemed_at' => $ticket->redeemed_at?->toIso8601String(),

                    'event' => [
                        'id' => $event->id,
                        'slug' => $event->slug,
                        'title' => $event->title,
                        'venue' => $event->venueRecord?->name
                            ?? $event->venue,
                        'location' => $event->location,
                        'image_url' => $event->image_url,
                        'starts_at' => $event->starts_at?->toIso8601String(),
                        'ends_at' => $event->ends_at?->toIso8601String(),
                    ],
                ];
            });

        return response()->json([
            'data' => $tickets,
        ])->header('Cache-Control', 'no-store');
    }
}
