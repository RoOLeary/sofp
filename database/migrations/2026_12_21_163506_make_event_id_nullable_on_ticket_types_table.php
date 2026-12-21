<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_types', function (Blueprint $table) {
            $table->foreignId('event_id')
                ->nullable()
                ->change();
        });
    }

    public function down(): void
    {
        if (DB::table('ticket_types')->whereNull('event_id')->exists()) {
            throw new \RuntimeException(
                'Assign all ticket types to events before rolling back.'
            );
        }

        Schema::table('ticket_types', function (Blueprint $table) {
            $table->foreignId('event_id')
                ->nullable(false)
                ->change();
        });
    }
};