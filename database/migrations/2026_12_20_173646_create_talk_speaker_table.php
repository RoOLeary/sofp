<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('talk_speaker', function (Blueprint $table) {
            $table->foreignId('talk_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('speaker_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->timestamps();

            $table->primary(['talk_id', 'speaker_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('talk_speaker');
    }
};