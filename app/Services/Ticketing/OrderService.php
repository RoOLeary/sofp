<?php
namespace App\Services\Ticketing;

use App\Models\Customer;
use App\Models\Event;
use App\Models\Order;
use App\Models\TicketType;
use App\Models\User;
use App\Services\Audit\AuditActor;
use App\Services\Audit\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        private InventoryService $inventory,
        private TicketIssuingService $issuer,
        private PricingService $pricing,
    ) {}

    private function pricingAttributes(array $quote): array
    {
        return [
            'original_unit_price' => $quote['original_unit_price'],
            'unit_price' => $quote['discounted_unit_price'],
            'discount_total' => $quote['discount_total'],
            'discount_code' => null,
            'tax_rate' => $quote['tax_rate'],
            'tax_total' => $quote['tax_total'],
            'net_total' => $quote['net_total'],
            'total' => $quote['total'],
        ];
    }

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
            $quote = $this->pricing->quote($type, $quantity);
            $total = $quote['total'];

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
                ...$this->pricingAttributes($quote),
            ]);

            $operator = auth()->user();

            abort_unless($operator instanceof User, 403);

            $actor = AuditActor::staff($operator);

            app(AuditService::class)
                ->recordOrderCreated($actor, $order);

            $this->issuer->issue($order, $actor);

            return $order;
        }, 3);
    }

    public function createFreeAppOrder(
        Customer $customer,
        int $eventId,
        int $ticketTypeId,
        int $quantity,
        string $buyerName,
        string $buyerEmail,
        string $requestKey,
    ): Order {
        $scopedKey = 'ple:' . hash(
            'sha256',
            $customer->id . ':' . strtolower($requestKey)
        );

        return DB::transaction(function () use (
            $customer,
            $eventId,
            $ticketTypeId,
            $quantity,
            $buyerName,
            $buyerEmail,
            $scopedKey
        ) {
            // Preserve the existing event-first locking convention.
            $event = Event::query()
                ->lockForUpdate()
                ->findOrFail($eventId);

            // Serialise order creation for this customer.
            $customer = Customer::query()
                ->lockForUpdate()
                ->findOrFail($customer->id);

            $existing = Order::query()
                ->where('request_key', $scopedKey)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                $items = $existing->items()->get();
                $item = $items->first();

                if (
                    (int) $existing->customer_id !== $customer->id ||
                    (int) $existing->event_id !== $eventId ||
                    $existing->source !== 'mobile' ||
                    $existing->buyer_name !== $buyerName ||
                    $existing->buyer_email !== $buyerEmail ||
                    $items->count() !== 1 ||
                    (int) $item->ticket_type_id !== $ticketTypeId ||
                    (int) $item->quantity !== $quantity
                ) {
                    abort(409, 'This request key has already been used.');
                }

                return $existing;
            }

            if ($event->status !== 'published') {
                throw ValidationException::withMessages([
                    'event_id' => 'This event is not open for registration.',
                ]);
            }

            $type = TicketType::query()
                ->where('event_id', $event->id)
                ->lockForUpdate()
                ->findOrFail($ticketTypeId);

            if ($type->price !== 0) {
                throw ValidationException::withMessages([
                    'ticket_type_id' => 'Paid registrations are not yet supported.',
                ]);
            }

            $this->inventory->assertAvailable(
                $event,
                $type,
                $quantity
            );

            $quote = $this->pricing->quote($type, $quantity);

            $order = Order::create([
                'customer_id' => $customer->id,
                'event_id' => $event->id,
                'reference' => 'ORD-' . Str::ulid(),
                'request_key' => $scopedKey,
                'buyer_name' => $buyerName,
                'buyer_email' => $buyerEmail,
                'status' => 'confirmed',
                'payment_status' => 'not_required',
                'source' => 'mobile',
                'total' => 0,
                'currency' => $type->currency,
                'confirmed_at' => now(),
            ]);

            $order->items()->create([
                'ticket_type_id' => $type->id,
                'ticket_name' => $type->name,
                'quantity' => $quantity,
                ...$this->pricingAttributes($quote),
            ]);

            $actor = AuditActor::supabase(
                (string) $customer->supabase_user_id
            );

            app(AuditService::class)
                ->recordOrderCreated($actor, $order);

            $this->issuer->issue($order, $actor);

            return $order;
        }, 3);
    }

}
