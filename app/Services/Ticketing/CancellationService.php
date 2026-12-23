<?php

namespace App\Services\Ticketing;

use App\Models\Event;
use App\Models\Order;
use App\Models\Ticket;
use App\Services\Audit\AuditActor;
use App\Services\Audit\AuditService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class CancellationService
{
    public static function canCancel(Ticket $ticket, Order $order): bool
    {
        return $ticket->status === 'valid'
            && $ticket->redeemed_at === null
            && $ticket->cancelled_at === null
            && $order->status === 'confirmed'
            && $order->source === 'mobile'
            && $order->payment_status === 'not_required'
            && (int) $order->total === 0;
    }

    private function ownedTickets(string $userId): Builder
    {
        return Ticket::query()->whereHas(
            'orderItem.order.customer',
            fn ($query) => $query->where(
                'supabase_user_id', $userId
            )
        );
    }

    public function cancelTicket(
        string $userId,
        int $ticketId
    ): array {
        abort_unless(Str::isUuid($userId), 401);

        // Determine the event before acquiring transaction locks.
        // Tickets belonging to other customers return 404.

        $initial = $this->ownedTickets($userId)
            ->with('orderItem.order')
            ->findOrFail($ticketId);

        $eventId = $initial->orderItem->order->event_id;

        return DB::transaction(function () use (
            $userId,
            $ticketId,
            $eventId
        ) {
            // Shared event-first locking convention.

            Event::query()->lockForUpdate()->findOrFail($eventId);

            $ticket = $this->ownedTickets($userId)
                ->whereHas(
                    'orderItem.order',
                    fn ($query) => $query->where(
                        'event_id', $eventId
                    )
                )
                ->lockForUpdate()
                ->findOrFail($ticketId);

            $order = Order::query()
                ->where('event_id', $eventId)
                ->whereHas(
                    'customer',
                    fn ($query) => $query->where(
                        'supabase_user_id', $userId
                    )
                )
                ->lockForUpdate()
                ->findOrFail($ticket->orderItem->order_id);

            // Protect against retries and double submissions.

            if ($ticket->status === 'cancelled') {
                return $this->result($ticket, $order, true);
            }

            if (
                $ticket->status === 'redeemed'
                || $ticket->redeemed_at !== null
            ) {
                throw new ConflictHttpException(
                    'A redeemed ticket cannot be cancelled.'
                );
            }

            if (!self::canCancel($ticket, $order)) {
                throw new ConflictHttpException(
                    'This ticket is not eligible for cancellation.'
                );
            }

            $time = now();

            $changed = Ticket::query()
                ->whereKey($ticket->id)
                ->where('status', 'valid')
                ->whereNull('redeemed_at')
                ->whereNull('cancelled_at')
                ->update([
                    'status' => 'cancelled',
                    'cancelled_at' => $time,
                    'cancelled_by_supabase_user_id' => $userId,
                ]);

            if ($changed !== 1) {
                throw new ConflictHttpException(
                    'Ticket status has changed.'
                );
            }

            // Preserve a partially cancelled order.

            $hasRemainingTickets = $order->tickets()
                ->where('tickets.status', '!=', 'cancelled')
                ->exists();

            if (!$hasRemainingTickets) {
                $order->update([
                    'status' => 'cancelled',
                    'cancelled_at' => $time,
                ]);

                app(AuditService::class)
                    ->recordOrderCancelled(
                        AuditActor::supabase($userId),
                        $order,
                    );
            }

            // Record cancellation inside the existing transaction.

            app(AuditService::class)->recordTicket(
                AuditActor::supabase($userId),
                'ticket.cancelled',
                (int) $ticket->id,
                (int) $eventId,
            );

            $ticket->refresh();

            return $this->result($ticket, $order, false);
        }, 3);
    }

    private function result(
        Ticket $ticket,
        Order $order,
        bool $alreadyCancelled
    ): array {
        return [
            'id' => $ticket->id,
            'reference' => $ticket->reference,
            'status' => $ticket->status,
            'order_id' => $order->id,
            'order_status' => $order->status,
            'cancelled_at' => $ticket->cancelled_at?->toIso8601String(),
            'already_cancelled' => $alreadyCancelled,
            'can_cancel' => false,
            'qr_token' => null,
        ];
    }
}
