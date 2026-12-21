<?php
namespace App\Services\Ticketing;

use App\Models\Customer;
use App\Models\Event;
use App\Models\Order;
use App\Models\TicketType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        private InventoryService $inventory,
        private TicketIssuingService $issuer,
    ) {}

    public function createManualOrder(
        int $customerId,
        int $ticketTypeId,
        int $quantity,
        bool $simulatePayment,
        string $requestKey,
    ): Order {
    if (\Illuminate\Support\Facades\Gate::denies('access-ticketing-demo')) {
            throw ValidationException::withMessages(['order' => 'Demo ordering is only available locally.']);
        }

        $typeEventId = TicketType::findOrFail($ticketTypeId)->event_id;

        if ($typeEventId === null) {
            throw ValidationException::withMessages([
                'ticketTypeId' => 'This ticket type has not been assigned to an event.',
            ]);
        }

        return DB::transaction(function () use ($customerId, $ticketTypeId, $quantity, $simulatePayment, $requestKey, $typeEventId) {
            // All order writers must lock the parent event first.
            $event = Event::query()->lockForUpdate()->findOrFail($typeEventId);

            $existing = Order::where('request_key', $requestKey)->first();
            if ($existing) {
                return $existing;
            }

            $type = TicketType::query()->where('event_id', $event->id)
                ->lockForUpdate()->findOrFail($ticketTypeId);

            $customer = Customer::findOrFail($customerId);

            $this->inventory->assertAvailable($event, $type, $quantity);
            $total = $type->price * $quantity;

            if ($total > 0 && !$simulatePayment) {
                throw ValidationException::withMessages([
                    'simulatePayment' => 'Tick the demo payment option to issue a paid test order.',
                ]);
            }

            $order = Order::create([
                'customer_id' => $customer->id,
                'event_id' => $event->id,
                'reference' => 'ORD-' . Str::ulid(),
                'request_key' => $requestKey,
                'buyer_name' => $customer->name,
                'buyer_email' => $customer->email,
                'status' => 'confirmed',
                'payment_status' => $total === 0 ? 'not_required' : 'simulated',
                'source' => 'manual_demo',
                'total' => $total,
                'currency' => $type->currency,
                'confirmed_at' => now(),
            ]);

            $order->items()->create([
                'ticket_type_id' => $type->id,
                'ticket_name' => $type->name,
                'quantity' => $quantity,
                'unit_price' => $type->price,
                'total' => $total,
            ]);

            $this->issuer->issue($order);

            return $order;
        }, 3);
    }
}
