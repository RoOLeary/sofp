<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Services\Audit\AuditService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuditAppendOnlyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertTrue(app()->environment('testing'));

        config([
            'database.default' => 'audit_append_only_test',
            'database.connections.audit_append_only_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);

        DB::purge('audit_append_only_test');

        $exitCode = Artisan::call('migrate', [
            '--database' => 'audit_append_only_test',
            '--force' => true,
        ]);

        $this->assertSame(
            0,
            $exitCode,
            Artisan::output()
        );
    }

    private function entry(): AuditLog
    {
        return app(AuditService::class)
            ->recordAuthentication('auth.login_failed');
    }

    public function test_audit_entries_can_still_be_inserted(): void
    {
        $before = AuditLog::count();

        $this->entry();
        $this->entry();

        $this->assertSame(
            $before + 2,
            AuditLog::count()
        );
    }

    public function test_direct_database_update_is_blocked(): void
    {
        $entry = $this->entry();

        try {
            DB::table('audit_logs')
                ->where('id', $entry->id)
                ->update(['action' => 'tampered']);

            $this->fail('Audit mutation was not blocked.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString(
                'Audit log is append-only.',
                $exception->getMessage()
            );
        }

        $this->assertSame(
            'auth.login_failed',
            $entry->fresh()->action
        );
    }

    public function test_direct_database_delete_is_blocked(): void
    {
        $entry = $this->entry();

        try {
            DB::table('audit_logs')
                ->where('id', $entry->id)
                ->delete();

            $this->fail('Audit deletion was not blocked.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString(
                'Audit log is append-only.',
                $exception->getMessage()
            );
        }

        $this->assertNotNull($entry->fresh());
    }
}
