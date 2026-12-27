<?php

namespace App\Services\Ticketing;

use App\Models\Event;
use App\Models\OrderItem;
use App\Models\Ticket;
use App\Models\TicketType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    /**
     * Tickets that consume inventory.
     */
    public static function countedTickets(): Builder
    {
        return Ticket::query()
            ->whereIn('tickets.status', ['valid', 'redeemed']);
    }

    /**
     * Pending orders with an active inventory hold.
     */
    public static function reservedOrderItems(): Builder
    {
        return OrderItem::query()
            ->join(
                'orders',
                'orders.id',
                '=',
                'order_items.order_id'
            )
            ->where('orders.status', 'pending')
            ->where('orders.expires_at', '>', now());
    }

    public function typeReserved(TicketType $type): int
    {
        return (int) self::reservedOrderItems()
            ->where('order_items.ticket_type_id', $type->id)
            ->sum('order_items.quantity');
    }

    public function eventReserved(Event $event): int
    {
        return (int) self::reservedOrderItems()
            ->where('orders.event_id', $event->id)
            ->sum('order_items.quantity');
    }

    /**
     * Number of tickets consuming inventory for a ticket type.
     */
    public function typeUsed(TicketType $type): int
    {
        return self::countedTickets()
            ->whereHas('orderItem', fn ($query) =>
                $query->where('ticket_type_id', $type->id)
            )
            ->count();
    }

    /**
     * Number of tickets consuming inventory for an event.
     */
    public function eventUsed(Event $event): int
    {
        return self::countedTickets()
            ->whereHas('orderItem.order', fn ($query) =>
                $query->where('event_id', $event->id)
            )
            ->count();
    }

    /**
     * Public-facing availability snapshot.
     */
    public function availability(TicketType $type): array
    {
        $type->loadMissing('event');

        $event = $type->event;

        $attributes = $type->getAttributes();

        $typeUsed = array_key_exists('inventory_type_used', $attributes)
            ? (int) $attributes['inventory_type_used']
            : $this->typeUsed($type);

        $typeReserved = array_key_exists(
            'inventory_type_reserved',
            $attributes
        )
            ? (int) $attributes['inventory_type_reserved']
            : $this->typeReserved($type);

        $typeRemaining = max(
            0,
            $type->capacity - $typeUsed - $typeReserved
        );

        $eventRemaining = null;

        if ($event && $event->capacity !== null) {

            $eventUsed = array_key_exists(
                'inventory_event_used',
                $attributes
            )
                ? (int) $attributes['inventory_event_used']
                : $this->eventUsed($event);

            $eventReserved = array_key_exists(
                'inventory_event_reserved',
                $attributes
            )
                ? (int) $attributes['inventory_event_reserved']
                : $this->eventReserved($event);

            $eventRemaining = max(
                0,
                $event->capacity - $eventUsed - $eventReserved
            );
        }

        $remaining = $eventRemaining !== null
            ? min($typeRemaining, $eventRemaining)
            : $typeRemaining;

        $status = match (true) {

            !$event,
            !$type->is_active,
            $event?->status !== 'published' => 'unavailable',

            ($event->ends_at ?? $event->starts_at)
                ->isPast() => 'event_ended',

            $type->sales_start_at?->isFuture() === true
                => 'not_started',

            $type->sales_end_at?->isPast() === true
                => 'closed',

            $remaining <= 0 => 'sold_out',

            $type->max_per_order < 1 => 'unavailable',

            default => 'available',

        };

        $isAvailable = $status === 'available';

        return [

            'availability_status' => $status,

            'is_available' => $isAvailable,

            'is_sold_out' => $remaining === 0,

            'remaining_type_capacity' => $typeRemaining,

            'remaining_event_capacity' => $eventRemaining,

            'remaining_capacity' => $remaining,

            'available_quantity' => $isAvailable
                ? min($remaining, $type->max_per_order)
                : 0,

        ];
    }

    /**
     * Called inside the order transaction,
     * after locking the event and ticket type.
     */
    public function assertAvailable(
        Event $event,
        TicketType $type,
        int $quantity
    ): void {
        $fail = fn (string $message) =>
            throw ValidationException::withMessages([
                'quantity' => $message,
            ]);

        if (
            !in_array($event->status, ['draft', 'published'], true)
            || ($event->ends_at ?? $event->starts_at)->isPast()
        ) {
            $fail('This event cannot accept orders.');
        }

        if (
            !$type->is_active ||
            $type->event_id === null ||
            $type->event_id != $event->id
        ) {
            $fail('This ticket type is unavailable.');
        }

        if (
            $type->sales_start_at?->isFuture() ||
            $type->sales_end_at?->isPast()
        ) {
            $fail('This ticket type is outside its sales window.');
        }

        if (
            $quantity < 1 ||
            $quantity > $type->max_per_order
        ) {
            $fail('Quantity exceeds the limit for this ticket type.');
        }

        // Always query fresh inventory during an order.

        $typeUsed = $this->typeUsed($type);

        if ($typeUsed + $this->typeReserved($type) + $quantity > $type->capacity) {
            $fail('Not enough tickets of this type remain.');
        }

        if ($event->capacity !== null) {

            $eventUsed = $this->eventUsed($event);

            if ($eventUsed + $this->eventReserved($event) + $quantity > $event->capacity) {
                $fail('Event capacity would be exceeded.');
            }
        }
    }
}