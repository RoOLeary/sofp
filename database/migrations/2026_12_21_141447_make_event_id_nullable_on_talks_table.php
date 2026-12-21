<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('talks', function (Blueprint $table) {
            $table->dropForeign(['event_id']);

            $table->foreignId('event_id')
                ->nullable()
                ->change();

            $table->foreign('event_id')
                ->references('id')
                ->on('events')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::table('talks')->whereNull('event_id')->exists()) {
            throw new \RuntimeException(
                'Cannot roll back while unassigned talks exist.'
            );
        }

        Schema::table('talks', function (Blueprint $table) {
            $table->dropForeign(['event_id']);

            $table->foreignId('event_id')
                ->nullable(false)
                ->change();

            $table->foreign('event_id')
                ->references('id')
                ->on('events')
                ->cascadeOnDelete();
        });
    }
};