<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::create('events', function (Blueprint $table) {
        $table->id();

        $table->foreignId('event_category_id')
            ->nullable()
            ->constrained()
            ->nullOnDelete();

        $table->string('title');
        $table->string('slug')->unique();
        $table->text('description')->nullable();

        $table->string('venue')->nullable();
        $table->string('location')->nullable();
        $table->string('image_url')->nullable();
        $table->string('link')->nullable();

        $table->dateTime('starts_at');
        $table->dateTime('ends_at')->nullable();

        $table->unsignedInteger('capacity')->nullable();
        $table->string('status')->default('draft')->index();

        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
