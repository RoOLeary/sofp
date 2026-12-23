<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('check_ins', function (Blueprint $table) {
            $table->uuid('supabase_operator_id')
                ->nullable()
                ->index();
        });
    }

    public function down(): void
    {
        Schema::table('check_ins', function (Blueprint $table) {
            $table->dropIndex(['supabase_operator_id']);
            $table->dropColumn('supabase_operator_id');
        });
    }
};
