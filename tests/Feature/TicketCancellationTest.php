<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\Customer;
use App\Services\Audit\AuditActor;
use App\Services\Audit\AuditService;
use App\Services\Ticketing\RecordDeletionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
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

    private function auditStaff(
        bool $superAdmin = true,
        bool $verified = true,
    ): User {
        $user = User::factory()->create([
            'email_verified_at' => $verified ? now() : null,
        ]);

        $role = Role::findOrCreate(
            $superAdmin ? 'super-admin' : 'admin',
            'web'
        );

        $permission = Permission::findOrCreate(
            'access-admin',
            'web'
        );

        $user->assignRole($role);
        $user->givePermissionTo($permission);

        return $user;
    }

    private function auditCount(string $action): int
    {
        return AuditLog::query()
            ->where('action', $action)
            ->count();
    }

    private function rejectAuditWrites(string $action): void
    {
        // Test database only. Never install this in production.
        $this->assertTrue(app()->environment('testing'));

        $this->assertSame(
            'ticket_cancellation_test',
            DB::getDefaultConnection()
        );

        $this->assertSame(
            ':memory:',
            DB::connection()->getDatabaseName()
        );

        $this->assertContains($action, [
            'ticket.redeemed',
            'order.cancelled',
            'order.deleted',
        ]);

        DB::unprepared("
            CREATE TRIGGER reject_test_audit_write
            BEFORE INSERT ON audit_logs
            WHEN NEW.action = '{$action}'
            BEGIN
                SELECT RAISE(ABORT, 'Forced audit write failure');
            END;
        ");
    }

    public function test_cancellation_audit_is_idempotent(): void
    {
        $f = $this->fixture();

        $this->authenticate($f['userId']);

        $ticket = $f['tickets']->first();

        $this->cancel($ticket)->assertOk();

        $this->cancel($ticket)
            ->assertOk()
            ->assertJsonPath('data.already_cancelled', true);

        $this->assertSame(
            1,
            $this->auditCount('ticket.cancelled')
        );

        $this->assertSame(
            1,
            $this->auditCount('order.cancelled')
        );

        $entry = AuditLog::where(
            'action', 'ticket.cancelled'
        )->firstOrFail();

        $this->assertSame(
            $f['userId'],
            $entry->actor_id
        );

        $this->assertSame(
            (string) $ticket->id,
            $entry->subject_id
        );

        $this->assertStringNotContainsString(
            $ticket->qr_token,
            $entry->toJson()
        );

        $this->assertStringNotContainsString(
            $f['customer']->email,
            $entry->toJson()
        );
    }

    public function test_unauthorised_cancellation_creates_no_audit(): void
    {
        $f = $this->fixture();

        $this->authenticate((string) Str::uuid());

        $this->cancel($f['tickets']->first())
            ->assertNotFound();

        $this->assertSame(
            0,
            $this->auditCount('ticket.cancelled')
        );

        $this->assertSame(
            0,
            $this->auditCount('order.cancelled')
        );

        $this->assertSame(
            'valid',
            $f['tickets']->first()->fresh()->status
        );
    }

    public function test_redemption_audit_is_not_duplicated(): void
    {
        $f = $this->fixture();

        $ticket = $f['tickets']->first();
        $operator = (string) Str::uuid();

        $service = app(RedemptionService::class);

        $first = $service->redeemForMobile(
            $f['event']->id,
            $ticket->qr_token,
            $operator,
            'camera'
        );

        $second = $service->redeemForMobile(
            $f['event']->id,
            $ticket->qr_token,
            $operator,
            'camera'
        );

        $this->assertTrue($first['ok']);
        $this->assertFalse($second['ok']);
        $this->assertSame(
            'already_redeemed',
            $second['code']
        );

        $this->assertDatabaseCount('check_ins', 1);

        $this->assertSame(
            1,
            $this->auditCount('ticket.redeemed')
        );

        $entry = AuditLog::where(
            'action', 'ticket.redeemed'
        )->firstOrFail();

        $this->assertSame($operator, $entry->actor_id);

        $this->assertStringNotContainsString(
            $ticket->qr_token,
            $entry->toJson()
        );
    }

    public function test_audit_failure_rolls_back_redemption(): void
    {
        $f = $this->fixture();

        $ticket = $f['tickets']->first();

        $this->rejectAuditWrites('ticket.redeemed');

        try {
            app(RedemptionService::class)->redeemForMobile(
                $f['event']->id,
                $ticket->qr_token,
                (string) Str::uuid(),
                'camera'
            );

            $this->fail('Expected audit write failure.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString(
                'Forced audit write failure',
                $exception->getMessage()
            );
        }

        $ticket->refresh();

        $this->assertSame('valid', $ticket->status);
        $this->assertNull($ticket->redeemed_at);
        $this->assertDatabaseCount('check_ins', 0);

        $this->assertSame(
            0,
            $this->auditCount('ticket.redeemed')
        );
    }

    public function test_failed_order_audit_rolls_back_cancellation(): void
    {
        $f = $this->fixture();

        $this->authenticate($f['userId']);

        $this->rejectAuditWrites('order.cancelled');

        $this->withoutExceptionHandling();

        try {
            $this->cancel($f['tickets']->first());

            $this->fail('Expected audit write failure.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString(
                'Forced audit write failure',
                $exception->getMessage()
            );
        }

        $ticket = $f['tickets']->first()->fresh();
        $order = $f['order']->fresh();

        $this->assertSame('valid', $ticket->status);
        $this->assertNull($ticket->cancelled_at);

        $this->assertSame('confirmed', $order->status);
        $this->assertNull($order->cancelled_at);

        $this->assertSame(
            0,
            $this->auditCount('ticket.cancelled')
        );

        $this->assertSame(
            0,
            $this->auditCount('order.cancelled')
        );
    }

    public function test_audit_history_survives_record_deletion(): void
    {
        $f = $this->fixture();

        $ticket = $f['tickets']->first();

        $result = app(RedemptionService::class)->redeemForMobile(
            $f['event']->id,
            $ticket->qr_token,
            (string) Str::uuid(),
            'camera'
        );

        $this->assertTrue($result['ok']);

        $staff = $this->auditStaff();

        $this->actingAs($staff);

        $service = app(RecordDeletionService::class);

        $service->deleteOrder($f['order']->id);
        $service->deleteCustomer($f['customer']->id);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('tickets', 0);
        $this->assertDatabaseCount('check_ins', 0);
        $this->assertDatabaseCount('customers', 0);

        $this->assertSame(
            1,
            $this->auditCount('ticket.redeemed')
        );

        $this->assertSame(
            1,
            $this->auditCount('order.deleted')
        );

        $this->assertSame(
            1,
            $this->auditCount('customer.deleted')
        );

        $entry = AuditLog::where(
            'action', 'order.deleted'
        )->firstOrFail();

        $this->assertSame(
            (string) $staff->id,
            $entry->actor_id
        );

        $this->assertSame(
            1,
            $entry->metadata['deleted_tickets']
        );

        $this->assertSame(
            1,
            $entry->metadata['deleted_check_ins']
        );

        $this->assertStringNotContainsString(
            $ticket->qr_token,
            $entry->toJson()
        );
    }

    public function test_audit_failure_rolls_back_order_deletion(): void
    {
        $f = $this->fixture();

        $this->actingAs($this->auditStaff());

        $this->rejectAuditWrites('order.deleted');

        try {
            app(RecordDeletionService::class)
                ->deleteOrder($f['order']->id);

            $this->fail('Expected audit write failure.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString(
                'Forced audit write failure',
                $exception->getMessage()
            );
        }

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 1);
        $this->assertDatabaseCount('tickets', 1);
        $this->assertDatabaseCount('customers', 1);

        $this->assertSame(
            0,
            $this->auditCount('order.deleted')
        );
    }

    public function test_regular_admin_cannot_delete_order(): void
    {
        $f = $this->fixture();

        $this->actingAs($this->auditStaff(false));

        try {
            app(RecordDeletionService::class)
                ->deleteOrder($f['order']->id);

            $this->fail('Expected authorisation failure.');
        } catch (AuthorizationException $exception) {
            $this->assertDatabaseCount('orders', 1);
            $this->assertDatabaseCount('tickets', 1);

            $this->assertSame(
                0,
                $this->auditCount('order.deleted')
            );
        }
    }

    public function test_audit_dashboard_requires_verified_super_admin(): void
    {
        $normalAdmin = $this->auditStaff(false);
        $superAdmin = $this->auditStaff();
        $unverifiedAdmin = $this->auditStaff(true, false);

        $this->assertFalse(
            Gate::forUser($normalAdmin)
                ->allows('access-audit-log')
        );

        $this->assertFalse(
            Gate::forUser($unverifiedAdmin)
                ->allows('access-audit-log')
        );

        $this->assertTrue(
            Gate::forUser($superAdmin)
                ->allows('access-audit-log')
        );

        $this->actingAs($normalAdmin)
            ->get('/admin/audit-logs')
            ->assertForbidden();

        $this->withoutVite();

        $this->actingAs($superAdmin)
            ->get('/admin/audit-logs')
            ->assertOk();
    }

    public function test_staff_role_changes_are_audited(): void
    {
        $operator = $this->auditStaff();
        $staff = $this->auditStaff(false);

        $actor = AuditActor::staff($operator);

        $previousRoles = $staff->getRoleNames()->all();

        $role = Role::findOrCreate('check-in', 'web');

        $staff->syncRoles([$role]);

        app(AuditService::class)->recordStaffSaved(
            $actor,
            $staff,
            false,
            $previousRoles,
            true,
            ['password', 'email'],
            false,
        );

        $entry = AuditLog::where(
            'action', 'staff.role_changed'
        )->firstOrFail();

        $this->assertSame(
            'administration',
            $entry->category
        );

        $this->assertSame(
            ['admin'],
            $entry->old_values['roles']
        );

        $this->assertSame(
            ['check-in'],
            $entry->new_values['roles']
        );

        $updated = AuditLog::where(
            'action', 'staff.updated'
        )->firstOrFail();

        $this->assertSame(
            ['password', 'email'],
            $updated->metadata['changed_fields']
        );

        $this->assertStringNotContainsString(
            $staff->email,
            $updated->toJson()
        );

        $this->assertStringNotContainsString(
            $staff->password,
            $updated->toJson()
        );
    }

}
