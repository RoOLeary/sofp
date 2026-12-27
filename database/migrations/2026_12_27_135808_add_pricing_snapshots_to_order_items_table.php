<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->unsignedBigInteger('original_unit_price')->nullable();
            $table->unsignedBigInteger('discount_total')->nullable();
            $table->string('discount_code', 64)->nullable();
            $table->decimal('tax_rate', 5, 2)->nullable();
            $table->unsignedBigInteger('tax_total')->nullable();
            $table->unsignedBigInteger('net_total')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn([
                'original_unit_price',
                'discount_total',
                'discount_code',
                'tax_rate',
                'tax_total',
                'net_total',
            ]);
        });
    }
};
