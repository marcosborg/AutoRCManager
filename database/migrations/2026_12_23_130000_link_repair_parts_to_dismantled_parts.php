<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('repair_parts', function (Blueprint $table) {
            $table->foreignId('dismantled_part_id')->nullable()->constrained('dismantled_parts')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::table('repair_parts')->whereNotNull('dismantled_part_id')->exists()) {
            throw new RuntimeException('Existem peças recuperadas com histórico. Mantenha a coluna de origem.');
        }
        Schema::table('repair_parts', fn (Blueprint $table) => $table->dropConstrainedForeignId('dismantled_part_id'));
    }
};
