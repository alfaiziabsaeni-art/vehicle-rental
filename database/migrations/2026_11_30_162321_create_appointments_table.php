<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->string('booking_code', 30)->unique();
            $table->foreignId('tenant_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->timestamp('pickup_at');
            $table->timestamp('return_at');
            $table->decimal('total_price', 12, 2);
            $table->string('status', 25)->default('pending_payment');
            $table->uuid('qr_token')->nullable()->unique();
            $table->timestamp('qr_issued_at')->nullable();
            $table->timestamps();

            $table->index(['vehicle_id', 'pickup_at', 'return_at']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};