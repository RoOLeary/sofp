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
    Schema::create('ticket_types', function (Blueprint $table) {
        $table->id();

        $table->foreignId('event_id')
            ->constrained()
            ->restrictOnDelete();

        $table->string('name');
        $table->text('description')->nullable();

        $table->unsignedInteger('price')->default(0);
        $table->string('currency', 3)->default('EUR');

        $table->unsignedInteger('capacity');
        $table->unsignedInteger('max_per_order')->default(6);

        $table->dateTime('sales_start_at')->nullable();
        $table->dateTime('sales_end_at')->nullable();

        $table->boolean('is_active')->default(true);

        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ticket_types');
    }
};
