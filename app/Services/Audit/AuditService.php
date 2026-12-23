<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Ticket;
use Illuminate\Support\Str;
use InvalidArgumentException;

class AuditService
{
    public function recordTicket(
        AuditActor $actor,
        string $action,
        int $ticketId,
        int $eventId,
        ?string $method = null,
        ?string $requestId = null,
    ): AuditLog {
        $status = match ($action) {
            'ticket.redeemed' => 'redeemed',
            'ticket.cancelled' => 'cancelled',
            default => throw new InvalidArgumentException(
                'Unsupported audit action.'
            ),
        };

        if ($action === 'ticket.redeemed') {
            if (!in_array($method, ['camera', 'manual'], true)) {
                throw new InvalidArgumentException(
                    'Invalid redemption method.'
                );
            }
        } elseif ($method !== null) {
            throw new InvalidArgumentException(
                'Unexpected redemption method.'
            );
        }

        if ($requestId !== null && !Str::isUuid($requestId)) {
            throw new InvalidArgumentException(
                'Invalid request identifier.'
            );
        }

        $entry = new AuditLog();

        $entry->forceFill([
            'category' => 'ticketing',
            'action' => $action,

            'actor_type' => $actor->type,
            'actor_id' => $actor->id,
            'actor_name' => $actor->name,

            'subject_type' => 'ticket',
            'subject_id' => (string) $ticketId,

            'event_id' => $eventId,

            'source' => $actor->source,
            'outcome' => 'success',

            'old_values' => [
                'status' => 'valid',
            ],

            'new_values' => [
                'status' => $status,
            ],

            'metadata' => $method !== null
                ? ['method' => $method]
                : null,

            'request_id' => $requestId,
            'created_at' => now('UTC'),
        ]);

        $entry->saveOrFail();

        return $entry;
    }

    public function recordOrderCreated(
        AuditActor $actor,
        Order $order,
    ): AuditLog {
        return $this->recordLifecycle(
            $actor,
            'order.created',
            'order',
            (int) $order->id,
            (int) $order->event_id,
            null,
            [
                'status' => $order->status,
                'payment_status' => $order->payment_status,
                'total' => (int) $order->total,
                'currency' => $order->currency,
            ],
            [
                'order_source' => $order->source,
                'customer_id' => (int) $order->customer_id,
            ],
        );
    }

    public function recordTicketIssued(
        AuditActor $actor,
        Ticket $ticket,
        Order $order,
    ): AuditLog {
        return $this->recordLifecycle(
            $actor,
            'ticket.issued',
            'ticket',
            (int) $ticket->id,
            (int) $order->event_id,
            null,
            [
                'status' => $ticket->status,
            ],
            [
                'order_id' => (int) $order->id,
                'order_item_id' => (int) $ticket->order_item_id,
            ],
        );
    }

    public function recordOrderCancelled(
        AuditActor $actor,
        Order $order,
    ): AuditLog {
        return $this->recordLifecycle(
            $actor,
            'order.cancelled',
            'order',
            (int) $order->id,
            (int) $order->event_id,
            [
                'status' => 'confirmed',
            ],
            [
                'status' => $order->status,
                'payment_status' => $order->payment_status,
            ],
        );
    }

    private function recordLifecycle(
        AuditActor $actor,
        string $action,
        string $subjectType,
        int $subjectId,
        int $eventId,
        ?array $oldValues,
        array $newValues,
        ?array $metadata = null,
    ): AuditLog {
        $entry = new AuditLog();

        $entry->forceFill([
            'category' => 'ticketing',
            'action' => $action,

            'actor_type' => $actor->type,
            'actor_id' => $actor->id,
            'actor_name' => $actor->name,

            'subject_type' => $subjectType,
            'subject_id' => (string) $subjectId,
            'event_id' => $eventId,

            'source' => $actor->source,
            'outcome' => 'success',

            'old_values' => $oldValues,
            'new_values' => $newValues,
            'metadata' => $metadata,

            'created_at' => now('UTC'),
        ]);

        $entry->saveOrFail();

        return $entry;
    }

}
