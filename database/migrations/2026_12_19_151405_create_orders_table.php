<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('event_id')->constrained()->restrictOnDelete();
            $table->string('reference')->unique();
            $table->string('request_key')->unique();
            $table->string('buyer_name');
            $table->string('buyer_email');
            $table->string('status')->default('pending')->index();
            $table->string('payment_status')->default('pending');
            $table->string('source');
            $table->unsignedBigInteger('total');
            $table->string('currency', 3)->default('EUR');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
