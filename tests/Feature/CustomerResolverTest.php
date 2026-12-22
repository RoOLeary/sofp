<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Services\Ticketing\CustomerResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CustomerResolverTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Isolated, temporary database for these tests.
        config([
            'database.default' => 'customer_resolver_test',
            'database.connections.customer_resolver_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);

        DB::purge('customer_resolver_test');

        $migration = require database_path(
            'migrations/2026_12_19_151404_create_customers_table.php'
        );

        $migration->up();
    }

    private function identity(): array
    {
        return [
            'id' => (string) Str::uuid(),
            'email' => 'attendee@example.com',
            'email_confirmed_at' => now()->toISOString(),
            'user_metadata' => [
                'first_name' => 'Test',
                'last_name' => 'Attendee',
            ],
        ];
    }

    public function test_creates_customer_from_identity(): void
    {
        $identity = $this->identity();

        $customer = app(CustomerResolver::class)
            ->resolve($identity);

        $this->assertEquals(
            $identity['id'],
            $customer->supabase_user_id
        );

        $this->assertEquals('Test Attendee', $customer->name);
        $this->assertEquals($identity['email'], $customer->email);
        $this->assertEquals(1, Customer::count());
    }

    public function test_reuses_existing_customer(): void
    {
        $identity = $this->identity();
        $resolver = app(CustomerResolver::class);

        $first = $resolver->resolve($identity);
        $second = $resolver->resolve($identity);

        $this->assertEquals($first->id, $second->id);
        $this->assertEquals(1, Customer::count());
    }

    public function test_does_not_link_customers_by_email(): void
    {
        $identity = $this->identity();

        $existing = Customer::create([
            'name' => 'Existing Customer',
            'email' => $identity['email'],
        ]);

        $customer = app(CustomerResolver::class)
            ->resolve($identity);

        $this->assertNotEquals($existing->id, $customer->id);
        $this->assertNull($existing->fresh()->supabase_user_id);
        $this->assertEquals(2, Customer::count());
    }

    public function test_rejects_unverified_email(): void
    {
        $identity = $this->identity();
        $identity['email_confirmed_at'] = null;

        $this->expectException(ValidationException::class);

        app(CustomerResolver::class)->resolve($identity);
    }
}
