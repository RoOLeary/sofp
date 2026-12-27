<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Order;
use App\Models\TicketType;
use App\Models\User;
use App\Services\Ticketing\OrderService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrderPricingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertTrue(app()->environment('testing'));

        config([
            'database.default' => 'order_pricing_test',
            'database.connections.order_pricing_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'supabase.url' => 'https://supabase.test',
            'supabase.publishable_key' => 'test-key',
        ]);

        DB::purge('order_pricing_test');

        $this->assertSame(
            0,
            Artisan::call('migrate', [
                '--database' => 'order_pricing_test',
                '--force' => true,
            ]),
            Artisan::output(),
        );

        Http::preventStrayRequests();
        Mail::fake();
    }

    private function fixture(int $price = 0): array
    {
        $category = EventCategory::factory()->create([
            'name' => 'Pricing test category',
            'slug' => 'test-' . Str::lower((string) Str::ulid()),
        ]);

        $event = Event::factory()->create([
            'event_category_id' => $category->id,
            'title' => 'Pricing test event',
            'slug' => 'test-' . Str::lower((string) Str::ulid()),
            'description' => 'Test event',
            'venue' => 'Test venue',
            'location' => 'Amsterdam',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDays(2),
            'capacity' => 100,
            'status' => 'published',
        ]);

        $type = TicketType::factory()->create([
            'event_id' => $event->id,
            'name' => 'General admission',
            'price' => $price,
            'tax_rate' => '21.00',
            'currency' => 'EUR',
            'capacity' => 100,
            'max_per_order' => 10,
            'sales_start_at' => null,
            'sales_end_at' => null,
            'is_active' => true,
        ]);

        $customer = Customer::factory()->create([
            'supabase_user_id' => (string) Str::uuid(),
            'name' => 'Test Attendee',
            'email' => 'attendee@example.test',
        ]);

        return compact('event', 'type', 'customer');
    }

    private function authenticate(Customer $customer): void
    {
        Http::fake([
            'https://supabase.test/auth/v1/user' =>
                Http::response([
                    'id' => $customer->supabase_user_id,
                    'email' => $customer->email,
                    'email_confirmed_at' => now()->toISOString(),
                    'aud' => 'authenticated',
                    'role' => 'authenticated',
                    'is_anonymous' => false,
                ], 200),
        ]);

        $this->withToken('test-access-token');
    }

    private function payload(array $fixture): array
    {
        return [
            'event_id' => $fixture['event']->id,
            'ticket_type_id' => $fixture['type']->id,
            'quantity' => 2,
            'buyer_name' => $fixture['customer']->name,
            'buyer_email' => $fixture['customer']->email,
            'request_key' => (string) Str::uuid(),
        ];
    }

    private function postOrder(array $payload)
    {
        $key = $payload['request_key'];

        unset($payload['request_key']);

        return $this->postJson('/api/v1/orders', $payload, [
            'Idempotency-Key' => $key,
        ]);
    }

    public function test_free_order_stores_pricing_snapshot(): void
    {
        $f = $this->fixture();

        $this->authenticate($f['customer']);

        $this->postOrder($this->payload($f))
            ->assertCreated();

        $order = Order::query()->sole();
        $item = $order->items()->sole();

        $this->assertSame(0, $order->total);
        $this->assertSame(0, $item->original_unit_price);
        $this->assertSame(0, $item->unit_price);
        $this->assertSame(0, $item->discount_total);
        $this->assertSame('21.00', $item->tax_rate);
        $this->assertSame(0, $item->tax_total);
        $this->assertSame(0, $item->net_total);
        $this->assertSame(0, $item->total);
        $this->assertNull($item->discount_code);
        $this->assertSame('not_required', $order->payment_status);
        $this->assertSame(2, $order->tickets()->count());
    }

    public function test_retry_preserves_original_pricing(): void
    {
        $f = $this->fixture();

        $this->authenticate($f['customer']);

        $payload = $this->payload($f);

        $this->postOrder($payload)
            ->assertCreated();

        $order = Order::query()->sole();
        $item = $order->items()->sole();

        $f['type']->update([
            'price' => 3500,
            'tax_rate' => '9.00',
        ]);

        $this->postOrder($payload)
            ->assertOk();

        $this->assertDatabaseCount('orders', 1);

        $item->refresh();

        $this->assertSame(0, $item->original_unit_price);
        $this->assertSame('21.00', $item->tax_rate);
        $this->assertSame(0, $item->total);
        $this->assertSame(2, $order->tickets()->count());
    }

    public function test_paid_mobile_registration_remains_disabled(): void
    {
        $f = $this->fixture(2500);

        $this->authenticate($f['customer']);

        $this->postOrder($this->payload($f))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('ticket_type_id');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_simulated_paid_order_preserves_pricing(): void
    {
        $f = $this->fixture(2500);

        $this->actingAs(User::factory()->create());

        // Permit the demo path in this isolated test only.
        Gate::define(
            'access-ticketing-demo',
            fn (User $user): bool => true,
        );

        $order = app(OrderService::class)->createManualOrder(
            customerId: $f['customer']->id,
            ticketTypeId: $f['type']->id,
            quantity: 2,
            simulatePayment: true,
            requestKey: (string) Str::uuid(),
        );

        $item = $order->items()->sole();

        $this->assertSame(6050, $order->total);
        $this->assertSame('simulated', $order->payment_status);

        $f['type']->update([
            'price' => 3500,
            'tax_rate' => '9.00',
        ]);

        $item->refresh();

        $this->assertSame(2500, $item->original_unit_price);
        $this->assertSame(2500, $item->unit_price);
        $this->assertSame('21.00', $item->tax_rate);
        $this->assertSame(1050, $item->tax_total);
        $this->assertSame(5000, $item->net_total);
        $this->assertSame(6050, $item->total);
    }


    private function quotePayload(array $f): array
    {
        return [
            'event_id' => $f['event']->id,
            'ticket_type_id' => $f['type']->id,
            'quantity' => 2,
        ];
    }

    public function test_checkout_quote_applies_percentage_discount(): void
    {
        $f = $this->fixture(2500);

        $f['type']->discountCodes()->create([
            'code' => 'SAVE10',
            'type' => 'percentage',
            'value' => 1000,
            'is_active' => true,
        ]);

        $this->authenticate($f['customer']);

        $this->postJson('/api/v1/checkout/quote', [
            ...$this->quotePayload($f),
            'discount_code' => 'save10',
        ])
            ->assertOk()
            ->assertJsonPath('data.subtotal', 5000)
            ->assertJsonPath('data.discount_total', 500)
            ->assertJsonPath('data.tax_total', 945)
            ->assertJsonPath('data.net_total', 4500)
            ->assertJsonPath('data.total', 5445)
            ->assertJsonPath('data.discount_applied', true)
            ->assertJsonPath('data.can_register', false);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('tickets', 0);
        $this->assertDatabaseCount('discount_redemptions', 0);
        $this->assertDatabaseCount('customers', 1);
    }

    public function test_free_checkout_quote_allows_registration(): void
    {
        $f = $this->fixture();

        $this->authenticate($f['customer']);

        $this->postJson(
            '/api/v1/checkout/quote',
            $this->quotePayload($f),
        )
            ->assertOk()
            ->assertJsonPath('data.total', 0)
            ->assertJsonPath('data.tax_total', 0)
            ->assertJsonPath('data.discount_applied', false)
            ->assertJsonPath('data.can_register', true);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_unavailable_discount_codes_are_rejected(): void
    {
        $f = $this->fixture(2500);

        $f['type']->discountCodes()->create([
            'code' => 'INACTIVE',
            'type' => 'percentage',
            'value' => 1000,
            'is_active' => false,
        ]);

        $f['type']->discountCodes()->create([
            'code' => 'EXPIRED',
            'type' => 'percentage',
            'value' => 1000,
            'is_active' => true,
            'expires_at' => now()->subDay(),
        ]);

        $this->authenticate($f['customer']);

        foreach (['UNKNOWN', 'INACTIVE', 'EXPIRED'] as $code) {
            $this->postJson('/api/v1/checkout/quote', [
                ...$this->quotePayload($f),
                'discount_code' => $code,
            ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('discount_code');
        }
    }

    public function test_fixed_discount_cannot_exceed_ticket_price(): void
    {
        $f = $this->fixture(2500);

        $f['type']->discountCodes()->create([
            'code' => 'FIXED',
            'type' => 'fixed',
            'value' => 5000,
            'is_active' => true,
        ]);

        $this->authenticate($f['customer']);

        $this->postJson('/api/v1/checkout/quote', [
            ...$this->quotePayload($f),
            'discount_code' => 'FIXED',
        ])
            ->assertOk()
            ->assertJsonPath('data.discount_amount', 2500)
            ->assertJsonPath('data.discount_total', 5000)
            ->assertJsonPath('data.total', 0)
            ->assertJsonPath('data.tax_total', 0)
            ->assertJsonPath('data.can_register', false);
    }

    public function test_quote_respects_sales_window(): void
    {
        $f = $this->fixture(2500);

        $this->authenticate($f['customer']);

        $f['type']->update([
            'sales_start_at' => now()->addHour(),
        ]);

        $this->postJson(
            '/api/v1/checkout/quote',
            $this->quotePayload($f),
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantity');

        $f['type']->update([
            'sales_start_at' => null,
            'sales_end_at' => now()->subHour(),
        ]);

        $this->postJson(
            '/api/v1/checkout/quote',
            $this->quotePayload($f),
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantity');
    }

    public function test_quote_respects_capacity_and_order_limit(): void
    {
        $f = $this->fixture(2500);

        $this->authenticate($f['customer']);

        $f['type']->update(['capacity' => 1]);

        $this->postJson(
            '/api/v1/checkout/quote',
            $this->quotePayload($f),
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantity');

        $f['type']->update([
            'capacity' => 100,
            'max_per_order' => 1,
        ]);

        $this->postJson(
            '/api/v1/checkout/quote',
            $this->quotePayload($f),
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantity');
    }

    public function test_quote_rejects_mismatched_event(): void
    {
        $f = $this->fixture(2500);
        $other = $this->fixture(2500);

        $this->authenticate($f['customer']);

        $this->postJson('/api/v1/checkout/quote', [
            ...$this->quotePayload($f),
            'event_id' => $other['event']->id,
        ])->assertNotFound();
    }

    public function test_guest_cannot_request_checkout_quote(): void
    {
        $f = $this->fixture();

        $this->postJson(
            '/api/v1/checkout/quote',
            $this->quotePayload($f),
        )->assertUnauthorized();
    }

    public function test_client_cannot_override_quote_total(): void
    {
        $f = $this->fixture(2500);

        $this->authenticate($f['customer']);

        $this->postJson('/api/v1/checkout/quote', [
            ...$this->quotePayload($f),
            'total' => 1,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('total');
    }

}
