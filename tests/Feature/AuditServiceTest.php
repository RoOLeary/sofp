<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\Audit\AuditActor;
use App\Services\Audit\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;
use RuntimeException;
use Tests\TestCase;

class AuditServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'audit_test',
            'database.connections.audit_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);

        DB::purge('audit_test');

        $files = glob(database_path(
            'migrations/*_create_audit_logs_table.php'
        ));

        $this->assertCount(1, $files);

        $migration = require $files[0];
        $migration->up();
    }

    protected function tearDown(): void
    {
        DB::purge('audit_test');

        parent::tearDown();
    }

    private function record(): AuditLog
    {
        return app(AuditService::class)->recordTicket(
            AuditActor::system(),
            'ticket.cancelled',
            100,
            10,
        );
    }

    public function test_records_laravel_staff_activity(): void
    {
        $user = new User();

        $user->forceFill([
            'id' => 42,
            'name' => 'Test Operator',
        ]);

        $entry = app(AuditService::class)->recordTicket(
            AuditActor::staff($user),
            'ticket.redeemed',
            100,
            10,
            'camera',
        )->fresh();

        $this->assertSame('laravel_staff', $entry->actor_type);
        $this->assertSame('42', $entry->actor_id);
        $this->assertSame('Test Operator', $entry->actor_name);
        $this->assertSame('back_office', $entry->source);
        $this->assertSame('ticket.redeemed', $entry->action);
        $this->assertSame(['method' => 'camera'], $entry->metadata);
    }

    public function test_records_supabase_activity(): void
    {
        $userId = (string) Str::uuid();

        $entry = app(AuditService::class)->recordTicket(
            AuditActor::supabase($userId),
            'ticket.redeemed',
            100,
            10,
            'manual',
        )->fresh();

        $this->assertSame('supabase_user', $entry->actor_type);
        $this->assertSame($userId, $entry->actor_id);
        $this->assertSame('mobile_api', $entry->source);
        $this->assertNull($entry->actor_name);
    }

    public function test_records_system_activity(): void
    {
        $entry = $this->record()->fresh();

        $this->assertSame('system', $entry->actor_type);
        $this->assertNull($entry->actor_id);
        $this->assertSame('system', $entry->source);
        $this->assertSame('ticket.cancelled', $entry->action);
    }

    public function test_records_status_changes(): void
    {
        $entry = $this->record()->fresh();

        $this->assertSame(
            ['status' => 'valid'],
            $entry->old_values,
        );

        $this->assertSame(
            ['status' => 'cancelled'],
            $entry->new_values,
        );

        $this->assertSame('100', $entry->subject_id);
        $this->assertEquals(10, $entry->event_id);
    }

    public function test_audit_entry_rolls_back_with_transaction(): void
    {
        try {
            DB::transaction(function () {
                $this->record();

                throw new RuntimeException('Force rollback');
            });

            $this->fail('Expected transaction failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Force rollback',
                $exception->getMessage(),
            );
        }

        $this->assertSame(0, AuditLog::count());
    }

    public function test_audit_entry_cannot_be_updated(): void
    {
        $entry = $this->record();

        $this->expectException(LogicException::class);

        $entry->forceFill([
            'action' => 'modified',
        ])->save();
    }

    public function test_audit_entry_cannot_be_deleted(): void
    {
        $entry = $this->record();

        $this->expectException(LogicException::class);

        $entry->delete();
    }

    public function test_rejects_malformed_supabase_identity(): void
    {
        $this->expectException(InvalidArgumentException::class);

        AuditActor::supabase('invalid-user-id');
    }

    public function test_rejects_unsupported_audit_action(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(AuditService::class)->recordTicket(
            AuditActor::system(),
            'unsupported.action',
            100,
            10,
        );
    }

    public function test_rejects_invalid_redemption_method(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(AuditService::class)->recordTicket(
            AuditActor::system(),
            'ticket.redeemed',
            100,
            10,
            'invalid',
        );
    }

    public function test_records_request_correlation_id(): void
    {
        $requestId = (string) Str::uuid();

        $entry = app(AuditService::class)->recordTicket(
            AuditActor::system(),
            'ticket.cancelled',
            100,
            10,
            requestId: $requestId,
        )->fresh();

        $this->assertSame($requestId, $entry->request_id);
    }

    public function test_records_authentication_events(): void
    {
        config(['fortify.guard' => 'web']);

        $user = new User();

        $user->forceFill([
            'id' => 42,
            'name' => 'Test Staff Member',
        ]);

        event(new \Illuminate\Auth\Events\Login(
            'web', $user, false
        ));

        event(new \Illuminate\Auth\Events\Logout(
            'web', $user
        ));

        $this->assertSame(
            ['auth.login', 'auth.logout'],
            AuditLog::orderBy('id')->pluck('action')->all()
        );

        $this->assertSame(
            '42',
            AuditLog::first()->actor_id
        );
    }

    public function test_failed_login_does_not_store_credentials(): void
    {
        config(['fortify.guard' => 'web']);

        event(new \Illuminate\Auth\Events\Failed(
            'web',
            null,
            [
                'email' => 'test@example.test',
                'password' => 'synthetic-test-password',
            ]
        ));

        $entry = AuditLog::firstOrFail();

        $this->assertSame('auth.login_failed', $entry->action);
        $this->assertSame('failure', $entry->outcome);
        $this->assertSame('anonymous', $entry->actor_type);
        $this->assertNull($entry->actor_id);
        $this->assertNull($entry->metadata);

        $this->assertStringNotContainsString(
            'synthetic-test-password',
            $entry->toJson()
        );

        $this->assertStringNotContainsString(
            'test@example.test',
            $entry->toJson()
        );
    }

    public function test_ignores_other_authentication_guards(): void
    {
        config(['fortify.guard' => 'web']);

        event(new \Illuminate\Auth\Events\Failed(
            'other-guard', null, []
        ));

        $this->assertSame(0, AuditLog::count());
    }

}
