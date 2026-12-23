<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_types', function (Blueprint $table) {
            $table->decimal('tax_rate', 5, 2)->default(0);
        });

        Schema::create('ticket_type_discounts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('ticket_type_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('code', 64);
            $table->string('type', 16);
            $table->unsignedInteger('value');
            $table->boolean('is_active')->default(true);
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->unique(['ticket_type_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_type_discounts');

        Schema::table('ticket_types', function (Blueprint $table) {
            $table->dropColumn('tax_rate');
        });
    }
};
