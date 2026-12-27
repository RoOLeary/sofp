<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Ticket;
use App\Models\User;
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

    public function recordOrderExpired(
        AuditActor $actor,
        Order $order,
    ): AuditLog {
        return $this->recordLifecycle(
            $actor,
            'order.expired',
            'order',
            (int) $order->id,
            (int) $order->event_id,
            [
                'status' => 'pending',
                'payment_status' => 'pending',
            ],
            [
                'status' => $order->status,
                'payment_status' => $order->payment_status,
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


    public function recordOrderDeleted(
        AuditActor $actor,
        Order $order,
        array $counts,
    ): AuditLog {
        if ($actor->type !== 'laravel_staff') {
            throw new InvalidArgumentException(
                'Staff identity required.'
            );
        }

        return $this->recordLifecycle(
            $actor,
            'order.deleted',
            'order',
            (int) $order->id,
            (int) $order->event_id,
            [
                'status' => $order->status,
                'payment_status' => $order->payment_status,
                'total' => (int) $order->total,
                'currency' => $order->currency,
            ],
            [
                'deleted' => true,
            ],
            [
                'reference' => $order->reference,
                'order_source' => $order->source,
                'customer_id' => (int) $order->customer_id,
                'deleted_items' => (int) $counts['items'],
                'deleted_tickets' => (int) $counts['tickets'],
                'deleted_check_ins' => (int) $counts['check_ins'],
            ],
        );
    }

    public function recordCustomerDeleted(
        AuditActor $actor,
        Customer $customer,
    ): AuditLog {
        if ($actor->type !== 'laravel_staff') {
            throw new InvalidArgumentException(
                'Staff identity required.'
            );
        }

        return $this->recordLifecycle(
            $actor,
            'customer.deleted',
            'customer',
            (int) $customer->id,
            null,
            [
                'linked_app_account' =>
                    $customer->supabase_user_id !== null,
            ],
            [
                'deleted' => true,
            ],
        );
    }


    public function recordStaffSaved(
        AuditActor $actor,
        User $user,
        bool $creating,
        array $previousRoles,
        bool $previouslyVerified,
        array $changedFields,
        bool $manuallyVerified,
    ): void {
        if ($actor->type !== 'laravel_staff') {
            throw new InvalidArgumentException(
                'Staff identity required.'
            );
        }

        $userId = (int) $user->getKey();

        $previousRoles = array_values(
            array_unique($previousRoles)
        );

        $currentRoles = $user->getRoleNames()
            ->unique()
            ->values()
            ->all();

        sort($previousRoles);
        sort($currentRoles);

        $verified = $user->hasVerifiedEmail();

        // Store field names only, never their actual values.
        $changedFields = array_values(array_intersect(
            $changedFields,
            ['name', 'email', 'password', 'avatar', 'avatar_path']
        ));

        if ($creating) {
            $this->recordLifecycle(
                actor: $actor,
                action: 'staff.created',
                subjectType: 'user',
                subjectId: $userId,
                eventId: null,
                oldValues: null,
                newValues: [
                    'roles' => $currentRoles,
                    'email_verified' => $verified,
                ],
                category: 'administration',
            );
        } else {
            if (
                !empty($changedFields) ||
                $previouslyVerified !== $verified
            ) {
                $this->recordLifecycle(
                    actor: $actor,
                    action: 'staff.updated',
                    subjectType: 'user',
                    subjectId: $userId,
                    eventId: null,
                    oldValues: [
                        'email_verified' => $previouslyVerified,
                    ],
                    newValues: [
                        'email_verified' => $verified,
                    ],
                    metadata: [
                        'changed_fields' => $changedFields,
                    ],
                    category: 'administration',
                );
            }

            if ($previousRoles !== $currentRoles) {
                $this->recordLifecycle(
                    actor: $actor,
                    action: 'staff.role_changed',
                    subjectType: 'user',
                    subjectId: $userId,
                    eventId: null,
                    oldValues: [
                        'roles' => $previousRoles,
                    ],
                    newValues: [
                        'roles' => $currentRoles,
                    ],
                    category: 'administration',
                );
            }
        }

        if ($manuallyVerified && !$previouslyVerified && $verified) {
            $this->recordLifecycle(
                actor: $actor,
                action: 'staff.email_verified',
                subjectType: 'user',
                subjectId: $userId,
                eventId: null,
                oldValues: [
                    'email_verified' => false,
                ],
                newValues: [
                    'email_verified' => true,
                ],
                category: 'administration',
            );
        }
    }

    public function recordStaffDeleted(
        AuditActor $actor,
        int $userId,
        array $formerRoles,
    ): AuditLog {
        if ($actor->type !== 'laravel_staff') {
            throw new InvalidArgumentException(
                'Staff identity required.'
            );
        }

        $formerRoles = array_values(
            array_unique($formerRoles)
        );

        sort($formerRoles);

        return $this->recordLifecycle(
            actor: $actor,
            action: 'staff.deleted',
            subjectType: 'user',
            subjectId: $userId,
            eventId: null,
            oldValues: [
                'roles' => $formerRoles,
            ],
            newValues: [
                'deleted' => true,
            ],
            category: 'administration',
        );
    }

    public function recordExportRequested(
        AuditActor $actor,
        array $filters,
        int $matchedRows,
    ): AuditLog {
        if ($actor->type !== 'laravel_staff') {
            throw new InvalidArgumentException(
                'Staff identity required.'
            );
        }

        $filterNames = array_keys(array_filter(
            $filters,
            fn ($value) => $value !== null && $value !== ''
        ));

        $filterNames = array_values(array_intersect(
            $filterNames,
            [
                'search', 'category', 'action',
                'source', 'outcome', 'dateFrom', 'dateTo',
            ]
        ));

        $entry = new AuditLog();

        $entry->forceFill([
            'category' => 'administration',
            'action' => 'audit.export_requested',

            'actor_type' => $actor->type,
            'actor_id' => $actor->id,
            'actor_name' => $actor->name,

            'subject_type' => 'audit_log',
            'subject_id' => null,
            'event_id' => null,

            'source' => 'back_office',
            'outcome' => 'success',

            'metadata' => [
                'matched_rows' => $matchedRows,
                'filter_names' => $filterNames,
            ],

            'created_at' => now('UTC'),
        ]);

        $entry->saveOrFail();

        return $entry;
    }

    public function recordReportingExport(
        AuditActor $actor,
        ?int $eventId,
        int $rows,
    ): AuditLog {
        if ($actor->type !== 'laravel_staff') {
            throw new InvalidArgumentException(
                'Staff identity required.'
            );
        }

        $entry = new AuditLog();

        $entry->forceFill([
            'category' => 'administration',
            'action' => 'report.export_requested',

            'actor_type' => $actor->type,
            'actor_id' => $actor->id,
            'actor_name' => $actor->name,

            'subject_type' => $eventId !== null
                ? 'event'
                : 'report',

            'subject_id' => $eventId !== null
                ? (string) $eventId
                : null,

            'event_id' => $eventId,

            'source' => 'back_office',
            'outcome' => 'success',

            'metadata' => [
                'matched_rows' => $rows,
            ],

            'created_at' => now('UTC'),
        ]);

        $entry->saveOrFail();

        return $entry;
    }

    private function recordLifecycle(
        AuditActor $actor,
        string $action,
        string $subjectType,
        int $subjectId,
        ?int $eventId,
        ?array $oldValues,
        array $newValues,
        ?array $metadata = null,
        string $category = 'ticketing',
    ): AuditLog {
        $entry = new AuditLog();

        $entry->forceFill([
            'category' => $category,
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


    public function recordAuthentication(
        string $action,
        ?User $user = null,
    ): AuditLog {
        $outcome = match ($action) {
            'auth.login', 'auth.logout' => 'success',
            'auth.login_failed' => 'failure',
            default => throw new InvalidArgumentException(
                'Unsupported authentication audit action.'
            ),
        };

        // A failed login does not establish actor identity.

        if ($outcome === 'failure') {
            $user = null;
        } elseif ($user === null) {
            throw new InvalidArgumentException(
                'Authenticated user identity required.'
            );
        }

        $entry = new AuditLog();

        $entry->forceFill([
            'category' => 'authentication',
            'action' => $action,

            'actor_type' => $user
                ? 'laravel_staff'
                : 'anonymous',

            'actor_id' => $user
                ? (string) $user->getKey()
                : null,

            'actor_name' => $user?->name,

            'subject_type' => $user ? 'user' : null,
            'subject_id' => $user
                ? (string) $user->getKey()
                : null,

            'source' => 'back_office',
            'outcome' => $outcome,
            'created_at' => now('UTC'),
        ]);

        $entry->saveOrFail();

        return $entry;
    }

}
