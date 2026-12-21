<?php
namespace App\Services\Ticketing;

use App\Models\Event;
use App\Models\Ticket;
use App\Models\TicketType;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    // Called inside the order transaction, after locking the event and type.
    public function assertAvailable(Event $event, TicketType $type, int $quantity): void
    {
        $fail = fn (string $message) => throw ValidationException::withMessages(['quantity' => $message]);

        if (!in_array($event->status, ['draft', 'published'], true) || ($event->ends_at ?? $event->starts_at)->isPast()) {
            $fail('This event cannot accept orders.');
        }
        if (
            !$type->is_active ||
            $type->event_id === null ||
            $type->event_id != $event->id
        ) {
            $fail('This ticket type is unavailable.');
        }
        if ($type->sales_start_at?->isFuture() || $type->sales_end_at?->isPast()) {
            $fail('This ticket type is outside its sales window.');
        }
        if ($quantity < 1 || $quantity > $type->max_per_order) {
            $fail('Quantity exceeds the limit for this ticket type.');
        }

        $counted = fn () => Ticket::query()->whereIn('status', ['valid', 'redeemed']);
        $typeUsed = $counted()->whereHas('orderItem', fn ($query) =>
            $query->where('ticket_type_id', $type->id))->count();

        if ($typeUsed + $quantity > $type->capacity) {
            $fail('Not enough tickets of this type remain.');
        }

        if ($event->capacity !== null) {
            $eventUsed = $counted()->whereHas('orderItem.order', fn ($query) =>
                $query->where('event_id', $event->id))->count();

            if ($eventUsed + $quantity > $event->capacity) {
                $fail('Event capacity would be exceeded.');
            }
        }
    }
}
