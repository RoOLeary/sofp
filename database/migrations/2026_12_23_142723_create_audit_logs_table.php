<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();

            $table->string('category', 50)->index();
            $table->string('action', 100)->index();

            $table->string('actor_type', 30);
            $table->string('actor_id', 100)->nullable();
            $table->string('actor_name')->nullable();

            $table->string('subject_type', 50)->nullable();
            $table->string('subject_id', 100)->nullable();

            $table->unsignedBigInteger('event_id')
                ->nullable()->index();

            $table->string('source', 30);
            $table->string('outcome', 30)->default('success');

            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->json('metadata')->nullable();

            $table->uuid('request_id')->nullable()->index();

            $table->timestamp('created_at')->index();

            $table->index(['actor_type', 'actor_id']);
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
