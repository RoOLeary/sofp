<?php
namespace App\Services\Reporting;

use App\Models\CheckIn;
use App\Models\Event;
use App\Models\Order;
use App\Models\Ticket;
use App\Models\TicketType;

class ReportingService
{
    public function overview(?int $eventId = null): array
    {
        $orders = Order::query()->when($eventId !== null, fn ($q) => $q->where('event_id', $eventId))
            ->where('source','mobile')->where('status','confirmed');
        $tickets = Ticket::query()->whereHas('orderItem.order', fn ($q) =>
            $q->where('source','mobile')->when($eventId !== null, fn ($q) => $q->where('event_id',$eventId)));
        $checkIns = CheckIn::query()
            ->when($eventId !== null, fn ($q) => $q->where('event_id', $eventId))
            ->whereHas('ticket.orderItem.order', fn ($q) =>
                $q->where('source', 'mobile')
            );
        $issued = (clone $tickets)->count();
        $redeemed = (clone $tickets)->where('status','redeemed')->count();

        return [
            'events' => Event::query()->when($eventId !== null, fn ($q) => $q->whereKey($eventId))->count(),
            'orders' => (clone $orders)->count(),
            'customers' => (clone $orders)->distinct()->count('customer_id'),
            'issued' => $issued,
            'cancelled' => (clone $tickets)
                ->where('status', 'cancelled')->count(),
            'valid' => (clone $tickets)->where('status','valid')->count(),
            'redeemed' => $redeemed,
            'check_ins' => $checkIns->count(),
            'attendance_percent' => ($eligible = $redeemed + (clone $tickets)->where('status','valid')->count()) > 0
                ? round($redeemed * 100 / $eligible, 1) : 0,
            'simulated_total' => (clone $orders)->where('payment_status','simulated')->where('currency','EUR')->sum('total'),
        ];
    }

    public function ticketTypes(?int $eventId = null)
    {
        return TicketType::query()
            ->assigned()
            ->with('event')
            ->when(
                $eventId !== null,
                fn ($query) => $query->where('event_id', $eventId)
            )
            ->orderBy('event_id')
            ->orderBy('name')
            ->get()
            ->map(function ($type) {
                $issued = Ticket::whereHas(
                    'orderItem',
                    fn ($query) => $query->where('ticket_type_id', $type->id)
                )->whereHas(
                    'orderItem.order',
                    fn ($query) => $query->where('source', 'mobile')
                );

                $valid = (clone $issued)
                    ->where('status', 'valid')
                    ->count();

                $redeemed = (clone $issued)
                    ->where('status', 'redeemed')
                    ->count();

                return [
                    'id' => $type->id,
                    'event_id' => $type->event_id,
                    'event' => $type->event->title,
                    'name' => $type->name,
                    'capacity' => $type->capacity,
                    'issued' => (clone $issued)->count(),
                    'redeemed' => $redeemed,
                    'remaining' => max(
                        0,
                        app(\App\Services\Ticketing\InventoryService::class)
                            ->availability($type)['remaining_capacity']
                    ),
                ];
            });
    }
}
