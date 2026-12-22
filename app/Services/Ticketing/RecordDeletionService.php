<?php

namespace App\Services\Ticketing;

use App\Models\Customer;
use App\Models\Event;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Ticket;
use App\Models\CheckIn;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class RecordDeletionService
{
    public function preview(Order $order): array
    {
        Gate::authorize('delete-ticketing-records');

        $items = OrderItem::where('order_id', $order->id);
        $tickets = Ticket::whereIn(
            'order_item_id',
            (clone $items)->select('id')
        );

        return [
            'items' => $items->count(),
            'tickets' => $tickets->count(),
            'check_ins' => CheckIn::whereIn(
                'ticket_id',
                (clone $tickets)->select('id')
            )->count(),
        ];
    }

    public function deleteOrder(int $orderId): void
    {
        Gate::authorize('delete-ticketing-records');

        $eventId = Order::findOrFail($orderId)->event_id;

        $deleted = DB::transaction(function () use ($orderId, $eventId) {
            // Maintain the existing event-first locking convention.
            Event::query()->lockForUpdate()->findOrFail($eventId);

            $order = Order::query()
                ->where('event_id', $eventId)
                ->lockForUpdate()
                ->findOrFail($orderId);

            $free = $order->source === 'mobile'
                && $order->payment_status === 'not_required'
                && (int) $order->total === 0;

            $demo = $order->source === 'manual_demo'
                && in_array(
                    $order->payment_status,
                    ['not_required', 'simulated'],
                    true
                );

            if (!$free && !$demo) {
                throw ValidationException::withMessages([
                    'delete' => 'This order cannot be permanently deleted.',
                ]);
            }

            // Fail closed if payment records exist.
            $hasPayments = Schema::hasColumn('payments', 'order_id')
                ? DB::table('payments')
                    ->where('order_id', $orderId)->exists()
                : DB::table('payments')->exists();

            if ($hasPayments) {
                throw ValidationException::withMessages([
                    'delete' => 'Payment records prevent permanent deletion.',
                ]);
            }

            $counts = $this->preview($order);

            $items = OrderItem::where('order_id', $orderId);
            $tickets = Ticket::whereIn(
                'order_item_id',
                (clone $items)->select('id')
            );

            CheckIn::whereIn(
                'ticket_id',
                (clone $tickets)->select('id')
            )->delete();

            $tickets->delete();
            $items->delete();
            $order->delete();

            return $counts;
        }, 3);

        Log::notice('Order permanently deleted', [
            'actor_id' => auth()->id(),
            'order_id' => $orderId,
            'deleted' => $deleted,
        ]);
    }

    public function deleteCustomer(int $customerId): void
    {
        Gate::authorize('delete-ticketing-records');

        DB::transaction(function () use ($customerId) {
            $customer = Customer::query()
                ->lockForUpdate()
                ->findOrFail($customerId);

            if ($customer->orders()->exists()) {
                throw ValidationException::withMessages([
                    'delete' => 'Remove the customer orders first.',
                ]);
            }

            $customer->delete();
        }, 3);

        Log::notice('Customer permanently deleted', [
            'actor_id' => auth()->id(),
            'customer_id' => $customerId,
        ]);
    }
}
