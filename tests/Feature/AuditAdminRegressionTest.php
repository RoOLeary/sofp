<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\CheckIn;
use App\Models\Customer;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Ticket;
use App\Models\TicketType;
use Illuminate\Support\Str;
use App\Models\User;
use App\Services\Audit\AuditActor;
use App\Services\Audit\AuditService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AuditAdminRegressionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertTrue(app()->environment('testing'));

        config([
            'database.default' => 'audit_admin_test',
            'database.connections.audit_admin_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'session.driver' => 'array',
            'cache.default' => 'array',
        ]);

        DB::purge('audit_admin_test');

        $exitCode = Artisan::call('migrate', [
            '--database' => 'audit_admin_test',
            '--force' => true,
        ]);

        $this->assertSame(
            0,
            $exitCode,
            Artisan::output()
        );

        app(PermissionRegistrar::class)
            ->forgetCachedPermissions();

        $this->withoutVite();
    }

    protected function tearDown(): void
    {
        DB::purge('audit_admin_test');

        parent::tearDown();
    }

    private function staff(
        bool $superAdmin = true,
        bool $verified = true,
        string $name = 'Export Operator',
    ): User {
        $user = User::factory()->create([
            'name' => $name,
            'email_verified_at' => $verified ? now() : null,
        ]);

        $user->givePermissionTo(
            Permission::findOrCreate('access-admin', 'web')
        );

        if ($superAdmin) {
            $user->assignRole(
                Role::findOrCreate('super-admin', 'web')
            );

            $user->givePermissionTo(
                Permission::findOrCreate('manage-users', 'web')
            );
        }

        return $user;
    }

    private function export(array $filters = []): TestResponse
    {
        return $this->post(
            route('admin.audit-logs.export'),
            $filters
        );
    }

    private function csvRows(TestResponse $response): array
    {
        $response->assertOk();
        $response->assertDownload();

        $response->assertHeaderContains(
            'Content-Type',
            'text/csv'
        );

        $content = $response->streamedContent();

        // Remove the UTF-8 BOM before parsing.
        if (str_starts_with($content, "\xEF\xBB\xBF")) {
            $content = substr($content, 3);
        }

        $stream = fopen('php://temp', 'w+');

        fwrite($stream, $content);
        rewind($stream);

        $headers = fgetcsv($stream, 0, ',', '"', '');

        $this->assertIsArray($headers);

        $rows = [];

        while (
            ($row = fgetcsv($stream, 0, ',', '"', '')) !== false
        ) {
            $this->assertCount(count($headers), $row);

            $rows[] = array_combine($headers, $row);
        }

        fclose($stream);

        return $rows;
    }

    public function test_super_admin_can_export_filtered_audit_history(): void
    {
        $user = $this->staff();

        $this->actingAs($user);

        $audit = app(AuditService::class);
        $actor = AuditActor::staff($user);

        $expectedIds = [];

        // More than one dashboard page of matching entries.
        for ($i = 1; $i <= 30; $i++) {
            $entry = $audit->recordTicket(
                $actor,
                'ticket.cancelled',
                $i,
                10,
            );

            $expectedIds[] = (string) $entry->id;
        }

        // Entries that should not match.
        $audit->recordTicket(
            $actor,
            'ticket.redeemed',
            100,
            10,
            'camera',
        );

        $audit->recordTicket(
            AuditActor::system(),
            'ticket.cancelled',
            101,
            10,
        );

        $rows = $this->csvRows($this->export([
            'category' => 'ticketing',
            'action' => 'ticket.cancelled',
            'search' => 'Export Operator',
            'source' => 'back_office',
            'outcome' => 'success',
            'dateFrom' => now('UTC')->format('Y-m-d'),
            'dateTo' => now('UTC')->format('Y-m-d'),
        ]));

        $this->assertCount(30, $rows);

        $this->assertSame(
            array_reverse($expectedIds),
            array_column($rows, 'ID')
        );

        foreach ($rows as $row) {
            $this->assertSame(
                'ticket.cancelled',
                $row['Action']
            );

            $this->assertSame(
                'Export Operator',
                $row['Actor name']
            );
        }
    }

    public function test_export_request_is_audited(): void
    {
        $user = $this->staff();

        $this->actingAs($user);

        $response = $this->export([
            'search' => 'private-search-string',
        ]);

        $response->assertOk();

        $entry = AuditLog::query()
            ->where('action', 'audit.export_requested')
            ->sole();

        $this->assertSame(
            (string) $user->id,
            $entry->actor_id
        );

        $this->assertSame('success', $entry->outcome);

        $this->assertSame(
            [
                'matched_rows' => 0,
                'filter_names' => ['search'],
            ],
            $entry->metadata
        );

        $this->assertStringNotContainsString(
            'private-search-string',
            $entry->toJson()
        );

        $this->assertSame(
            [],
            $this->csvRows($response)
        );
    }

    public function test_export_does_not_include_its_own_audit_entry(): void
    {
        $this->actingAs($this->staff());

        app(AuditService::class)
            ->recordAuthentication('auth.login_failed');

        $before = AuditLog::count();

        $rows = $this->csvRows($this->export());

        $this->assertCount($before, $rows);

        $this->assertNotContains(
            'audit.export_requested',
            array_column($rows, 'Action')
        );

        $this->assertSame(
            $before + 1,
            AuditLog::count()
        );
    }

    public function test_regular_admin_cannot_export_audit_logs(): void
    {
        $this->actingAs(
            $this->staff(superAdmin: false)
        );

        $this->export()->assertForbidden();

        $this->assertFalse(
            AuditLog::where(
                'action',
                'audit.export_requested'
            )->exists()
        );
    }

    public function test_unverified_super_admin_cannot_export(): void
    {
        $this->actingAs(
            $this->staff(verified: false)
        );

        $this->postJson(
            route('admin.audit-logs.export'),
            []
        )->assertForbidden();
    }

    public function test_guest_cannot_export_audit_logs(): void
    {
        $this->export()->assertRedirect(route('login'));
    }

    public function test_invalid_export_filters_are_rejected(): void
    {
        $this->actingAs($this->staff());

        $this->postJson(
            route('admin.audit-logs.export'),
            ['dateFrom' => 'invalid-date']
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('dateFrom');

        $this->assertFalse(
            AuditLog::where(
                'action',
                'audit.export_requested'
            )->exists()
        );
    }

    public function test_csv_formula_mitigation_and_metadata_allowlist(): void
    {
        $user = $this->staff(
            name: ' =1+1, "test"'
        );

        $this->actingAs($user);

        // Deliberately insert synthetic sensitive metadata
        // to verify the export boundary.
        $entry = new AuditLog();

        $entry->forceFill([
            'category' => 'ticketing',
            'action' => 'ticket.redeemed',
            'actor_type' => 'laravel_staff',
            'actor_id' => (string) $user->id,
            'actor_name' => $user->name,
            'subject_type' => 'ticket',
            'subject_id' => '100',
            'event_id' => 10,
            'source' => 'back_office',
            'outcome' => 'success',

            'old_values' => [
                'status' => 'valid',
                'password' => 'synthetic-password',
            ],

            'new_values' => [
                'status' => 'redeemed',
                'api_key' => 'synthetic-api-key',
            ],

            'metadata' => [
                'method' => 'camera',
                'qr_token' => 'synthetic-qr-secret',
                'access_token' => 'synthetic-access-secret',
            ],

            'created_at' => now('UTC'),
        ]);

        $entry->saveOrFail();

        $rows = $this->csvRows($this->export([
            'action' => 'ticket.redeemed',
        ]));

        $this->assertCount(1, $rows);

        $row = $rows[0];

        $this->assertSame(
            "'" . $user->name,
            $row['Actor name']
        );

        $this->assertSame(
            ['status' => 'valid'],
            json_decode($row['Before'], true)
        );

        $this->assertSame(
            ['status' => 'redeemed'],
            json_decode($row['After'], true)
        );

        $this->assertSame(
            ['method' => 'camera'],
            json_decode($row['Metadata'], true)
        );

        foreach ([
            'synthetic-password',
            'synthetic-api-key',
            'synthetic-qr-secret',
            'synthetic-access-secret',
        ] as $secret) {
            $this->assertStringNotContainsString(
                $secret,
                json_encode($row)
            );
        }
    }

    public function test_export_fails_when_audit_write_fails(): void
    {
        $this->actingAs($this->staff());

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER reject_test_export_audit
            BEFORE INSERT ON audit_logs
            WHEN NEW.action = 'audit.export_requested'
            BEGIN
                SELECT RAISE(
                    ABORT,
                    'Forced export audit failure'
                );
            END;
        SQL);

        $this->withoutExceptionHandling();

        try {
            $this->export();

            $this->fail(
                'Export was allowed without an audit entry.'
            );
        } catch (QueryException $exception) {
            $this->assertStringContainsString(
                'Forced export audit failure',
                $exception->getMessage()
            );
        }

        $this->assertFalse(
            AuditLog::where(
                'action',
                'audit.export_requested'
            )->exists()
        );
    }

    public function test_super_admin_can_render_audit_dashboard(): void
    {
        $this->actingAs($this->staff());

        $this->get(route('admin.audit-logs.index'))
            ->assertOk()
            ->assertSee('Activity history')
            ->assertSee('Download CSV');
    }

    public function test_super_admin_can_render_users_list(): void
    {
        $this->actingAs($this->staff());

        $this->get(route('admin.users.index'))
            ->assertOk();
    }

    public function test_super_admin_can_render_staff_create_page(): void
    {
        $this->actingAs($this->staff());

        $this->get(route('admin.users.create'))
            ->assertOk();
    }

    public function test_super_admin_can_render_staff_edit_page(): void
    {
        $this->actingAs($this->staff());

        $target = $this->staff(superAdmin: false);

        $this->get(route('admin.users.edit', $target))
            ->assertOk();
    }

    public function test_regular_admin_cannot_render_audit_dashboard(): void
    {
        $this->actingAs(
            $this->staff(superAdmin: false)
        );

        $this->get(route('admin.audit-logs.index'))
            ->assertForbidden();
    }

    public function test_regular_admin_cannot_render_users_list(): void
    {
        $this->actingAs(
            $this->staff(superAdmin: false)
        );

        $this->get(route('admin.users.index'))
            ->assertForbidden();
    }

    private function eventFixture(): Event
    {
        $category = EventCategory::factory()->create([
            'name' => 'Regression Test Category',
            'slug' => 'test-' . Str::lower((string) Str::ulid()),
        ]);

        return Event::factory()->create([
            'event_category_id' => $category->id,
            'title' => 'Regression Test Event',
            'slug' => 'test-' . Str::lower((string) Str::ulid()),
            'description' => 'Event management regression test.',
            'venue' => 'Test venue',
            'location' => 'Amsterdam',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDays(2),
            'capacity' => 10,
            'status' => 'published',
        ]);
    }

    public function test_admin_can_render_event_index(): void
    {
        $this->actingAs(
            $this->staff(superAdmin: false)
        );

        $event = $this->eventFixture();

        $this->get(route('admin.events.index'))
            ->assertOk()
            ->assertSee($event->title);
    }

    public function test_admin_can_render_event_create_page(): void
    {
        $this->actingAs(
            $this->staff(superAdmin: false)
        );

        $this->get(route('admin.events.create'))
            ->assertOk();
    }

    public function test_admin_can_render_event_edit_page(): void
    {
        $this->actingAs(
            $this->staff(superAdmin: false)
        );

        $event = $this->eventFixture();

        $this->get(route('admin.events.edit', $event))
            ->assertOk()
            ->assertSee($event->title);
    }

    public function test_empty_event_overview_renders_correctly(): void
    {
        $this->actingAs(
            $this->staff(superAdmin: false)
        );

        $event = $this->eventFixture();

        $this->get(route('admin.events.show', $event))
            ->assertOk()
            ->assertSee($event->title)
            ->assertSee('Registration & attendance', false)
            ->assertSee('No ticket types assigned.');
    }

    public function test_event_overview_displays_actual_attendance(): void
    {
        $operator = $this->staff();

        $this->actingAs($operator);

        $event = $this->eventFixture();

        $type = TicketType::factory()->create([
            'event_id' => $event->id,
            'name' => 'General admission',
            'price' => 0,
            'currency' => 'EUR',
            'capacity' => 10,
            'max_per_order' => 4,
            'is_active' => true,
        ]);

        $customer = Customer::factory()->create([
            'supabase_user_id' => (string) Str::uuid(),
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
            'quantity' => 2,
            'unit_price' => 0,
            'total' => 0,
        ]);

        foreach (['valid', 'redeemed'] as $status) {
            $ticket = Ticket::factory()->create([
                'order_item_id' => $item->id,
                'reference' => 'TKT-' . Str::ulid(),
                'qr_token' => bin2hex(random_bytes(32)),
                'attendee_name' => $customer->name,
                'status' => $status,
                'issued_at' => now(),
                'redeemed_at' => $status === 'redeemed'
                    ? now()
                    : null,
            ]);

            if ($status === 'redeemed') {
                CheckIn::create([
                    'ticket_id' => $ticket->id,
                    'event_id' => $event->id,
                    'user_id' => $operator->id,
                    'method' => 'manual',
                    'checked_in_at' => now(),
                ]);
            }
        }

        $response = $this->get(
            route('admin.events.show', $event)
        );

        $response
            ->assertOk()
            ->assertSee($event->title)
            ->assertSee('General admission')
            ->assertSee('50%')
            ->assertSee('20%');

        $stats = app(
            \App\Services\Reporting\ReportingService::class
        )->overview($event->id);

        $this->assertSame(2, $stats['issued']);
        $this->assertSame(1, $stats['valid']);
        $this->assertSame(1, $stats['redeemed']);
        $this->assertSame(1, $stats['check_ins']);
        $this->assertEquals(50, $stats['attendance_percent']);
    }

    public function test_user_without_admin_access_cannot_view_event(): void
    {
        $this->actingAs(User::factory()->create());

        $event = $this->eventFixture();

        $this->get(route('admin.events.show', $event))
            ->assertForbidden();
    }

}
