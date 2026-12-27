<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Ticket;
use App\Models\TicketType;
use App\Services\Ticketing\InventoryService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ReservationInventoryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertTrue(app()->environment('testing'));

        config([
            'database.default' => 'reservation_test',
            'database.connections.reservation_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);

        DB::purge('reservation_test');

        $this->assertSame(
            0,
            Artisan::call('migrate', [
                '--database' => 'reservation_test',
                '--force' => true,
            ]),
            Artisan::output(),
        );
    }

    private function fixture(): array
    {
        $category = EventCategory::factory()->create([
            'name' => 'Reservation test',
            'slug' => 'test-' . Str::lower((string) Str::ulid()),
        ]);

        $event = Event::factory()->create([
            'event_category_id' => $category->id,
            'title' => 'Reservation test event',
            'slug' => 'test-' . Str::lower((string) Str::ulid()),
            'description' => 'Test event',
            'venue' => 'Test venue',
            'location' => 'Amsterdam',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDays(2),
            'capacity' => 12,
            'status' => 'published',
        ]);

        $type = TicketType::factory()->create([
            'event_id' => $event->id,
            'name' => 'General admission',
            'price' => 2500,
            'tax_rate' => '0.00',
            'currency' => 'EUR',
            'capacity' => 10,
            'max_per_order' => 10,
            'sales_start_at' => null,
            'sales_end_at' => null,
            'is_active' => true,
        ]);

        $customer = Customer::factory()->create([
            'name' => 'Test attendee',
            'email' => 'attendee@example.test',
            'supabase_user_id' => (string) Str::uuid(),
        ]);

        return compact('event', 'type', 'customer');
    }

    private function hold(array $f, int $quantity): Order
    {
        $order = Order::factory()->create([
            'customer_id' => $f['customer']->id,
            'event_id' => $f['event']->id,
            'reference' => 'ORD-' . Str::ulid(),
            'request_key' => (string) Str::uuid(),
            'buyer_name' => $f['customer']->name,
            'buyer_email' => $f['customer']->email,
            'status' => 'pending',
            'payment_status' => 'pending',
            'source' => 'mobile',
            'total' => 2500 * $quantity,
            'currency' => 'EUR',
            'confirmed_at' => null,
            'expires_at' => now()->addMinutes(10),
        ]);

        OrderItem::factory()->create([
            'order_id' => $order->id,
            'ticket_type_id' => $f['type']->id,
            'ticket_name' => $f['type']->name,
            'quantity' => $quantity,
            'unit_price' => 2500,
            'total' => 2500 * $quantity,
        ]);

        return $order;
    }

    public function test_active_reservations_reduce_availability(): void
    {
        $f = $this->fixture();

        $this->hold($f, 3);

        $inventory = app(InventoryService::class);

        $this->assertSame(0, $inventory->typeUsed($f['type']));
        $this->assertSame(3, $inventory->typeReserved($f['type']));

        $availability = $inventory->availability($f['type']);

        $this->assertSame(7, $availability['remaining_type_capacity']);
        $this->assertSame(9, $availability['remaining_event_capacity']);
        $this->assertSame(7, $availability['available_quantity']);

        // Catalogue subqueries must produce the same result.
        $loaded = TicketType::query()
            ->withInventory()
            ->findOrFail($f['type']->id);

        $this->assertSame(
            $availability,
            $inventory->availability($loaded),
        );
    }

    public function test_expired_and_cancelled_holds_release_capacity(): void
    {
        $f = $this->fixture();

        $expired = $this->hold($f, 3);
        $cancelled = $this->hold($f, 2);

        $expired->update([
            'expires_at' => now()->subMinute(),
        ]);

        $cancelled->update([
            'status' => 'cancelled',
        ]);

        $inventory = app(InventoryService::class);

        $this->assertSame(0, $inventory->typeReserved($f['type']));
        $this->assertSame(
            10,
            $inventory->availability($f['type'])['remaining_capacity'],
        );
    }

    public function test_reservation_consumes_shared_event_capacity(): void
    {
        $f = $this->fixture();

        $other = TicketType::factory()->create([
            'event_id' => $f['event']->id,
            'name' => 'VIP',
            'price' => 5000,
            'currency' => 'EUR',
            'capacity' => 10,
            'max_per_order' => 10,
            'is_active' => true,
            'sales_start_at' => null,
            'sales_end_at' => null,
        ]);

        $this->hold($f, 8);

        $inventory = app(InventoryService::class);
        $availability = $inventory->availability($other);

        $this->assertSame(10, $availability['remaining_type_capacity']);
        $this->assertSame(4, $availability['remaining_event_capacity']);
        $this->assertSame(4, $availability['remaining_capacity']);
    }

    public function test_inventory_rejects_quantity_consumed_by_holds(): void
    {
        $f = $this->fixture();

        $this->hold($f, 8);

        $this->expectException(ValidationException::class);

        app(InventoryService::class)->assertAvailable(
            $f['event'],
            $f['type'],
            3,
        );
    }

    public function test_confirmed_tickets_are_not_counted_twice(): void
    {
        $f = $this->fixture();

        $order = $this->hold($f, 2);
        $item = $order->items()->sole();

        DB::transaction(function () use ($order, $item) {
            $order->update([
                'status' => 'confirmed',
                'payment_status' => 'simulated',
                'confirmed_at' => now(),
                'expires_at' => null,
            ]);

            for ($i = 0; $i < 2; $i++) {
                Ticket::factory()->create([
                    'order_item_id' => $item->id,
                    'reference' => 'TKT-' . Str::ulid(),
                    'qr_token' => bin2hex(random_bytes(32)),
                    'attendee_name' => 'Test attendee',
                    'status' => 'valid',
                    'issued_at' => now(),
                ]);
            }
        });

        $inventory = app(InventoryService::class);

        $this->assertSame(0, $inventory->typeReserved($f['type']));
        $this->assertSame(2, $inventory->typeUsed($f['type']));

        $this->assertSame(
            8,
            $inventory->availability($f['type'])['remaining_capacity'],
        );
    }


    private function reserve(
        array $f,
        string $key,
        int $quantity = 2,
        ?string $code = null,
    ): Order {
        return app(\App\Services\Ticketing\OrderService::class)
            ->createPendingAppOrder(
                customer: $f['customer'],
                eventId: $f['event']->id,
                ticketTypeId: $f['type']->id,
                quantity: $quantity,
                buyerName: $f['customer']->name,
                buyerEmail: $f['customer']->email,
                requestKey: $key,
                discountCode: $code,
            );
    }

    public function test_pending_order_stores_price_and_reserves_inventory(): void
    {
        $f = $this->fixture();

        $f['type']->update(['tax_rate' => '21.00']);

        $f['type']->discountCodes()->create([
            'code' => 'SAVE10',
            'type' => 'percentage',
            'value' => 1000,
            'is_active' => true,
        ]);

        $auditCount = \App\Models\AuditLog::query()->count();

        $order = $this->reserve(
            $f,
            (string) Str::uuid(),
            2,
            'save10',
        );

        $item = $order->items()->sole();

        $this->assertSame('pending', $order->status);
        $this->assertSame('pending', $order->payment_status);
        $this->assertNull($order->confirmed_at);
        $this->assertNotNull($order->expires_at);
        $this->assertTrue($order->expires_at->isFuture());

        $this->assertSame(2500, $item->original_unit_price);
        $this->assertSame(2250, $item->unit_price);
        $this->assertSame(500, $item->discount_total);
        $this->assertSame('SAVE10', $item->discount_code);
        $this->assertSame('21.00', $item->tax_rate);
        $this->assertSame(4500, $item->net_total);
        $this->assertSame(945, $item->tax_total);
        $this->assertSame(5445, $item->total);
        $this->assertSame(5445, $order->total);

        $this->assertSame(0, $order->tickets()->count());

        $this->assertSame(
            2,
            app(InventoryService::class)->typeReserved($f['type']),
        );

        $this->assertSame(
            $auditCount + 1,
            \App\Models\AuditLog::query()->count(),
        );
    }

    public function test_reservation_retry_preserves_price_and_expiry(): void
    {
        $f = $this->fixture();
        $key = (string) Str::uuid();

        $order = $this->reserve($f, $key);
        $originalExpiry = $order->expires_at->timestamp;
        $auditCount = \App\Models\AuditLog::query()->count();

        $f['type']->update([
            'price' => 3500,
            'tax_rate' => '21.00',
        ]);

        $this->travel(2)->minutes();

        try {
            $retry = $this->reserve($f, $key);

            $this->assertSame($order->id, $retry->id);
            $this->assertSame(5000, $retry->total);
            $this->assertSame(
                $originalExpiry,
                $retry->expires_at->timestamp,
            );
            $this->assertDatabaseCount('orders', 1);

            $this->assertSame(
                $auditCount,
                \App\Models\AuditLog::query()->count(),
            );
        } finally {
            $this->travelBack();
        }
    }

    public function test_conflicting_reservation_key_is_rejected(): void
    {
        $f = $this->fixture();
        $key = (string) Str::uuid();

        $this->reserve($f, $key, 2);

        try {
            $this->reserve($f, $key, 3);

            $this->fail('Conflicting reservation was accepted.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(409, $e->getStatusCode());
        }

        $this->assertDatabaseCount('orders', 1);
    }

    public function test_second_reservation_cannot_oversell_inventory(): void
    {
        $f = $this->fixture();

        $this->reserve($f, (string) Str::uuid(), 8);

        try {
            $this->reserve($f, (string) Str::uuid(), 3);

            $this->fail('Reservation exceeded available inventory.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('quantity', $e->errors());
        }

        $this->assertDatabaseCount('orders', 1);

        $this->assertSame(
            8,
            app(InventoryService::class)->typeReserved($f['type']),
        );
    }

    public function test_expired_reservation_retry_does_not_create_new_hold(): void
    {
        $f = $this->fixture();
        $key = (string) Str::uuid();

        $order = $this->reserve($f, $key);

        $this->travel(11)->minutes();

        try {
            $retry = $this->reserve($f, $key);

            $this->assertSame($order->id, $retry->id);
            $this->assertTrue($retry->expires_at->isPast());

            $this->assertSame(
                0,
                app(InventoryService::class)->typeReserved($f['type']),
            );

            $this->assertDatabaseCount('orders', 1);
        } finally {
            $this->travelBack();
        }
    }

    public function test_pending_order_key_cannot_be_reused_for_free_registration(): void
    {
        $f = $this->fixture();
        $key = (string) Str::uuid();

        $this->reserve($f, $key);

        $f['type']->update(['price' => 0]);

        try {
            app(\App\Services\Ticketing\OrderService::class)
                ->createFreeAppOrder(
                    $f['customer'],
                    $f['event']->id,
                    $f['type']->id,
                    2,
                    $f['customer']->name,
                    $f['customer']->email,
                    $key,
                );

            $this->fail('Pending order was accepted as free registration.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(409, $e->getStatusCode());
        }

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_free_order_key_cannot_be_reused_for_reservation(): void
    {
        $f = $this->fixture();
        $key = (string) Str::uuid();

        $f['type']->update(['price' => 0]);

        app(\App\Services\Ticketing\OrderService::class)
            ->createFreeAppOrder(
                $f['customer'],
                $f['event']->id,
                $f['type']->id,
                2,
                $f['customer']->name,
                $f['customer']->email,
                $key,
            );

        $f['type']->update(['price' => 2500]);

        try {
            $this->reserve($f, $key);

            $this->fail('Free order was accepted as a paid reservation.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(409, $e->getStatusCode());
        }

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('tickets', 2);
    }

    public function test_fully_discounted_paid_order_is_not_reserved(): void
    {
        $f = $this->fixture();

        $f['type']->discountCodes()->create([
            'code' => 'FREE100',
            'type' => 'percentage',
            'value' => 10000,
            'is_active' => true,
        ]);

        try {
            $this->reserve($f, (string) Str::uuid(), 2, 'FREE100');

            $this->fail('Zero-value reservation was created.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('discount_code', $e->errors());
        }

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('tickets', 0);
    }



    public function test_expiry_command_expires_overdue_orders_only(): void
    {
        $f = $this->fixture();

        $overdue = $this->hold($f, 2);
        $future = $this->hold($f, 2);
        $confirmed = $this->hold($f, 2);

        $overdue->update([
            'expires_at' => now()->subMinute(),
        ]);

        $confirmed->update([
            'status' => 'confirmed',
            'payment_status' => 'simulated',
            'confirmed_at' => now(),
            'expires_at' => now()->subMinute(),
        ]);

        $item = $overdue->items()->sole();
        $originalTotal = $overdue->total;

        $this->assertSame(
            0,
            Artisan::call('app:expire-pending-orders'),
        );

        $this->assertSame('expired', $overdue->fresh()->status);
        $this->assertSame('expired', $overdue->fresh()->payment_status);

        $this->assertSame('pending', $future->fresh()->status);
        $this->assertSame('confirmed', $confirmed->fresh()->status);

        $this->assertSame($originalTotal, $overdue->fresh()->total);
        $this->assertSame(5000, $item->fresh()->total);

        $this->assertDatabaseCount('orders', 3);
        $this->assertDatabaseCount('order_items', 3);
    }

    public function test_order_expiry_creates_system_audit_entry_once(): void
    {
        $f = $this->fixture();
        $order = $this->hold($f, 2);

        $order->update([
            'expires_at' => now()->subMinute(),
        ]);

        $orders = app(\App\Services\Ticketing\OrderService::class);

        $this->assertTrue($orders->expirePendingOrder($order->id));
        $this->assertFalse($orders->expirePendingOrder($order->id));

        $entry = \App\Models\AuditLog::query()
            ->where('action', 'order.expired')
            ->sole();

        $this->assertSame('system', $entry->actor_type);
        $this->assertSame((string) $order->id, $entry->subject_id);
        $this->assertSame('expired', $order->fresh()->status);
    }

    public function test_pending_order_without_expiry_is_not_expired(): void
    {
        $f = $this->fixture();
        $order = $this->hold($f, 2);

        $order->update(['expires_at' => null]);

        $this->assertFalse(
            app(\App\Services\Ticketing\OrderService::class)
                ->expirePendingOrder($order->id),
        );

        $this->assertSame('pending', $order->fresh()->status);
    }

    public function test_payment_record_prevents_unsafe_expiry(): void
    {
        $f = $this->fixture();
        $order = $this->hold($f, 2);

        $order->update([
            'expires_at' => now()->subMinute(),
        ]);

        // Payments are not yet associated with individual orders.
        DB::table('payments')->insert([
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertFalse(
            app(\App\Services\Ticketing\OrderService::class)
                ->expirePendingOrder($order->id),
        );

        $this->assertSame('pending', $order->fresh()->status);
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_order_with_issued_ticket_cannot_be_expired(): void
    {
        $f = $this->fixture();
        $order = $this->hold($f, 1);

        $order->update([
            'expires_at' => now()->subMinute(),
        ]);

        $item = $order->items()->sole();

        Ticket::factory()->create([
            'order_item_id' => $item->id,
            'reference' => 'TKT-' . Str::ulid(),
            'qr_token' => bin2hex(random_bytes(32)),
            'attendee_name' => 'Test attendee',
            'status' => 'valid',
            'issued_at' => now(),
        ]);

        $this->assertFalse(
            app(\App\Services\Ticketing\OrderService::class)
                ->expirePendingOrder($order->id),
        );

        $this->assertSame('pending', $order->fresh()->status);
        $this->assertDatabaseCount('tickets', 1);
    }

    public function test_audit_failure_rolls_back_order_expiry(): void
    {
        $f = $this->fixture();
        $order = $this->hold($f, 2);

        $order->update([
            'expires_at' => now()->subMinute(),
        ]);

        // Deliberately fail audit inserts in isolated SQLite.
        DB::unprepared("
            CREATE TRIGGER reject_expiry_audit
            BEFORE INSERT ON audit_logs
            WHEN NEW.action = 'order.expired'
            BEGIN
                SELECT RAISE(ABORT, 'Test audit failure');
            END
        ");

        try {
            app(\App\Services\Ticketing\OrderService::class)
                ->expirePendingOrder($order->id);

            $this->fail('Expiry succeeded despite audit failure.');
        } catch (\Illuminate\Database\QueryException $e) {
            $this->assertStringContainsString(
                'Test audit failure',
                $e->getMessage(),
            );
        }

        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame('pending', $order->fresh()->payment_status);
    }

}
