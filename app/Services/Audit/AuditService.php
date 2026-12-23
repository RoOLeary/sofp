<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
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
}
