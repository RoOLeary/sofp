<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER ple_audit_prevent_update
                BEFORE UPDATE ON audit_logs
                FOR EACH ROW
                SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Audit log is append-only.'
            SQL);

            try {
                DB::unprepared(<<<'SQL'
                    CREATE TRIGGER ple_audit_prevent_delete
                    BEFORE DELETE ON audit_logs
                    FOR EACH ROW
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Audit log is append-only.'
                SQL);
            } catch (\Throwable $exception) {
                DB::unprepared(
                    'DROP TRIGGER IF EXISTS ple_audit_prevent_update'
                );

                throw $exception;
            }

            return;
        }

        if ($driver === 'pgsql') {
            DB::unprepared(<<<'SQL'
                CREATE FUNCTION ple_prevent_audit_mutation()
                RETURNS trigger
                LANGUAGE plpgsql
                AS $$
                BEGIN
                    RAISE EXCEPTION
                        'Audit log is append-only.';
                    RETURN NULL;
                END;
                $$;
            SQL);

            DB::unprepared(<<<'SQL'
                CREATE TRIGGER ple_audit_append_only
                BEFORE UPDATE OR DELETE OR TRUNCATE
                ON audit_logs
                FOR EACH STATEMENT
                EXECUTE FUNCTION ple_prevent_audit_mutation();
            SQL);

            return;
        }

        if ($driver === 'sqlite') {
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER ple_audit_prevent_update
                BEFORE UPDATE ON audit_logs
                FOR EACH ROW
                BEGIN
                    SELECT RAISE(
                        ABORT,
                        'Audit log is append-only.'
                    );
                END;
            SQL);

            DB::unprepared(<<<'SQL'
                CREATE TRIGGER ple_audit_prevent_delete
                BEFORE DELETE ON audit_logs
                FOR EACH ROW
                BEGIN
                    SELECT RAISE(
                        ABORT,
                        'Audit log is append-only.'
                    );
                END;
            SQL);

            return;
        }

        throw new RuntimeException(
            'Unsupported database driver for audit protection: '
            . $driver
        );
    }

    public function down(): void
    {
        $driver = DB::connection()->getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::unprepared(
                'DROP TRIGGER IF EXISTS ple_audit_prevent_update'
            );

            DB::unprepared(
                'DROP TRIGGER IF EXISTS ple_audit_prevent_delete'
            );

            return;
        }

        if ($driver === 'pgsql') {
            DB::unprepared(
                'DROP TRIGGER IF EXISTS ple_audit_append_only
                 ON audit_logs'
            );

            DB::unprepared(
                'DROP FUNCTION IF EXISTS
                 ple_prevent_audit_mutation()'
            );

            return;
        }

        if ($driver === 'sqlite') {
            DB::unprepared(
                'DROP TRIGGER IF EXISTS ple_audit_prevent_update'
            );

            DB::unprepared(
                'DROP TRIGGER IF EXISTS ple_audit_prevent_delete'
            );

            return;
        }

        throw new RuntimeException(
            'Unsupported database driver.'
        );
    }
};
