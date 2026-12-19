<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('speaker_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamps();
        });

        Schema::create('speakers', function (Blueprint $table) {
            $table->id();

            $table->foreignId('speaker_category_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->string('name');
            $table->string('role')->nullable();
            $table->text('bio')->nullable();
            $table->string('image_url', 2048)->nullable();

            $table->timestamps();
        });

        Schema::create('event_speaker', function (Blueprint $table) {

            $table->foreignId('event_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('speaker_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('talk_title')->nullable();

            $table->timestamps();

            $table->unique(['event_id', 'speaker_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_speaker');
        Schema::dropIfExists('speakers');
        Schema::dropIfExists('speaker_categories');
    }
};