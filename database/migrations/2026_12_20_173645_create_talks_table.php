<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('talks', function (Blueprint $table) {
            $table->id();

            $table->foreignId('event_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('title');
            $table->string('slug');

            $table->text('excerpt')->nullable();
            $table->longText('description')->nullable();

            $table->string('type')->default('talk');
            $table->string('stage')->nullable();

            $table->string('image_url')->nullable();
            $table->string('recording_url')->nullable();

            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();

            $table->string('status')->default('draft');

            $table->timestamps();

            $table->unique(['event_id', 'slug']);
            $table->index(['event_id', 'status']);
            $table->index(['event_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('talks');
    }
};