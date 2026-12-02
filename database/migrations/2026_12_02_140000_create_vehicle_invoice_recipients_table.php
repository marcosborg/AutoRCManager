<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('vehicle_invoice_recipients')) return;
        Schema::create('vehicle_invoice_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->unique()->constrained('vehicles')->restrictOnDelete();
            $table->foreignId('client_id')->nullable()->constrained('clients')->restrictOnDelete();
            $table->json('history')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        // Preserve confirmed recipients and their history on a code rollback.
    }
};
