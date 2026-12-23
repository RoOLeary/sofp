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
use App\Services\Ticketing\RedemptionService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class TicketCancellationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertTrue(app()->environment('testing'));

        config([
            'database.default' => 'ticket_cancellation_test',
            'database.connections.ticket_cancellation_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'supabase.url' => 'https://supabase.test',
            'supabase.publishable_key' => 'test-key',
        ]);

        DB::purge('ticket_cancellation_test');

        $exitCode = Artisan::call('migrate', [
            '--database' => 'ticket_cancellation_test',
            '--force' => true,
        ]);

        $this->assertSame(
            0,
            $exitCode,
            Artisan::output()
        );

        Http::preventStrayRequests();
    }

    private function authenticate(string $userId): void
    {
        Http::fake([
            'https://supabase.test/auth/v1/user' =>
                Http::response([
                    'id' => $userId,
                    'email' => 'attendee@example.test',
                    'email_confirmed_at' => now()->toISOString(),
                    'aud' => 'authenticated',
                    'role' => 'authenticated',
                    'is_anonymous' => false,
                ], 200),
        ]);

        $this->withToken('test-access-token');
    }

    private function fixture(int $quantity = 1): array
    {
        $userId = (string) Str::uuid();

        $category = EventCategory::factory()->create([
            'name' => 'Test category',
            'slug' => 'test-' . Str::lower((string) Str::ulid()),
        ]);

        $event = Event::factory()->create([
            'event_category_id' => $category->id,
            'title' => 'Cancellation Test Event',
            'slug' => 'test-' . Str::lower((string) Str::ulid()),
            'description' => 'Test event',
            'venue' => 'Test venue',
            'location' => 'Amsterdam',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDays(2),
            'capacity' => $quantity,
            'status' => 'published',
        ]);

        $type = TicketType::factory()->create([
            'event_id' => $event->id,
            'name' => 'General admission',
            'price' => 0,
            'currency' => 'EUR',
            'capacity' => $quantity,
            'max_per_order' => $quantity,
            'is_active' => true,
        ]);

        $customer = Customer::factory()->create([
            'supabase_user_id' => $userId,
            'name' => 'Test Attendee',
            'email' => 'attendee@example.test',
        ]);

        $order = Order::factory()->create([
            'customer_id' => $customer->id,
            'event_id' => $event->id,
            'reference' => 'ORD-' . Str::ulid(),
            'request_key' => (string) Str::uuid(),
            'buyer_name' => $customer->name,
            'buyer_email' => $customer->email,
            'status' => 'confirmed',
            'payment_status' => 'not_required',
            'source' => 'mobile',
            'total' => 0,
            'currency' => 'EUR',
            'confirmed_at' => now(),
        ]);

        $item = OrderItem::factory()->create([
            'order_id' => $order->id,
            'ticket_type_id' => $type->id,
            'ticket_name' => $type->name,
            'quantity' => $quantity,
            'unit_price' => 0,
            'total' => 0,
        ]);

        $tickets = collect();

        for ($i = 0; $i < $quantity; $i++) {
            $tickets->push(
                Ticket::factory()->create([
                    'order_item_id' => $item->id,
                    'reference' => 'TKT-' . Str::ulid(),
                    'qr_token' => bin2hex(random_bytes(32)),
                    'attendee_name' => $customer->name,
                    'status' => 'valid',
                    'issued_at' => now(),
                ])
            );
        }

        return compact(
            'userId',
            'event',
            'type',
            'customer',
            'order',
            'item',
            'tickets'
        );
    }

    private function cancel(Ticket $ticket)
    {
        return $this->postJson(
            '/api/v1/me/tickets/' . $ticket->id . '/cancel'
        );
    }

    public function test_valid_ticket_can_be_cancelled(): void
    {
        $f = $this->fixture();

        $this->authenticate($f['userId']);

        $ticket = $f['tickets']->first();

        $this->cancel($ticket)
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.already_cancelled', false)
            ->assertJsonPath('data.qr_token', null);

        $ticket->refresh();

        $this->assertSame('cancelled', $ticket->status);
        $this->assertNotNull($ticket->cancelled_at);

        $this->assertSame(
            $f['userId'],
            $ticket->cancelled_by_supabase_user_id
        );

        $this->assertSame(1, Ticket::count());
        $this->assertSame(1, Order::count());
    }

    public function test_partial_cancellation_preserves_order(): void
    {
        $f = $this->fixture(2);

        $this->authenticate($f['userId']);

        $this->cancel($f['tickets'][0])
            ->assertOk()
            ->assertJsonPath('data.order_status', 'confirmed');

        $this->assertSame(
            'valid',
            $f['tickets'][1]->fresh()->status
        );

        $this->assertNull(
            $f['order']->fresh()->cancelled_at
        );
    }

    public function test_final_cancellation_cancels_order(): void
    {
        $f = $this->fixture(2);

        $this->authenticate($f['userId']);

        $this->cancel($f['tickets'][0])->assertOk();

        $this->cancel($f['tickets'][1])
            ->assertOk()
            ->assertJsonPath('data.order_status', 'cancelled');

        $order = $f['order']->fresh();

        $this->assertSame('cancelled', $order->status);
        $this->assertNotNull($order->cancelled_at);

        $this->assertSame(
            'not_required',
            $order->payment_status
        );
    }

    public function test_cancelled_ticket_releases_inventory(): void
    {
        $f = $this->fixture(2);

        $this->authenticate($f['userId']);

        $inventory = app(InventoryService::class);

        $this->assertSame(
            'sold_out',
            $inventory->availability($f['type']->fresh())[
                'availability_status'
            ]
        );

        $this->cancel($f['tickets'][0])->assertOk();

        $availability = $inventory->availability(
            $f['type']->fresh()
        );

        $this->assertSame(1, $availability['remaining_capacity']);
        $this->assertSame('available', $availability['availability_status']);

        $this->assertSame(
            1,
            $inventory->eventUsed($f['event'])
        );

        $this->assertSame(
            1,
            $inventory->typeUsed($f['type'])
        );
    }

    public function test_redeemed_ticket_cannot_be_cancelled(): void
    {
        $f = $this->fixture();

        $this->authenticate($f['userId']);

        $ticket = $f['tickets']->first();

        $result = app(RedemptionService::class)->redeemForMobile(
            $f['event']->id,
            $ticket->qr_token,
            (string) Str::uuid(),
            'camera'
        );

        $this->assertTrue($result['ok']);

        $this->cancel($ticket)->assertStatus(409);

        $this->assertSame(
            'redeemed',
            $ticket->fresh()->status
        );
    }

    public function test_cancelled_ticket_cannot_be_redeemed(): void
    {
        $f = $this->fixture();

        $this->authenticate($f['userId']);

        $ticket = $f['tickets']->first();

        $this->cancel($ticket)->assertOk();

        $result = app(RedemptionService::class)->redeemForMobile(
            $f['event']->id,
            $ticket->qr_token,
            (string) Str::uuid(),
            'camera'
        );

        $this->assertFalse($result['ok']);
        $this->assertSame('invalid', $result['code']);

        $this->assertDatabaseCount('check_ins', 0);
    }

    public function test_cancellation_is_idempotent(): void
    {
        $f = $this->fixture();

        $this->authenticate($f['userId']);

        $ticket = $f['tickets']->first();

        $this->cancel($ticket)->assertOk();

        $original = $ticket->fresh()->cancelled_at;

        $this->travel(5)->minutes();

        $this->cancel($ticket)
            ->assertOk()
            ->assertJsonPath('data.already_cancelled', true);

        $this->assertEquals(
            $original,
            $ticket->fresh()->cancelled_at
        );

        $this->assertSame(
            1,
            app(InventoryService::class)
                ->availability($f['type']->fresh())[
                    'remaining_capacity'
                ]
        );

        $this->travelBack();
    }

    public function test_another_users_ticket_cannot_be_cancelled(): void
    {
        $f = $this->fixture();

        $this->authenticate((string) Str::uuid());

        $ticket = $f['tickets']->first();

        $this->cancel($ticket)->assertNotFound();

        $this->assertSame(
            'valid',
            $ticket->fresh()->status
        );
    }

    public function test_paid_orders_cannot_be_cancelled_here(): void
    {
        $f = $this->fixture();

        $this->authenticate($f['userId']);

        $f['order']->update([
            'total' => 1000,
            'payment_status' => 'paid',
        ]);

        $f['item']->update([
            'unit_price' => 1000,
            'total' => 1000,
        ]);

        $this->cancel($f['tickets']->first())
            ->assertStatus(409);

        $this->assertSame(
            'valid',
            $f['tickets']->first()->fresh()->status
        );

        $this->assertSame(
            'paid',
            $f['order']->fresh()->payment_status
        );
    }

    public function test_cancelled_ticket_api_hides_qr_token(): void
    {
        $f = $this->fixture();

        $this->authenticate($f['userId']);

        $ticket = $f['tickets']->first();

        $this->getJson('/api/v1/me/tickets')
            ->assertOk()
            ->assertJsonPath('data.0.can_cancel', true)
            ->assertJsonPath('data.0.qr_token', $ticket->qr_token);

        $this->cancel($ticket)->assertOk();

        $this->getJson('/api/v1/me/tickets')
            ->assertOk()
            ->assertJsonPath('data.0.status', 'cancelled')
            ->assertJsonPath('data.0.qr_token', null)
            ->assertJsonPath('data.0.can_cancel', false)
            ->assertJsonPath('data.0.order_status', 'cancelled');
    }

    public function test_guest_cannot_cancel_ticket(): void
    {
        $f = $this->fixture();

        $this->cancel($f['tickets']->first())
            ->assertUnauthorized();

        $this->assertSame(
            'valid',
            $f['tickets']->first()->fresh()->status
        );
    }
}
