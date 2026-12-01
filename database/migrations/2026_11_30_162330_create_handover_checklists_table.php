<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('handover_checklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->constrained('appointments')->cascadeOnDelete();
            $table->foreignId('field_worker_id')->constrained('users')->restrictOnDelete();
            $table->string('handover_type', 20)->default('pickup');
            $table->string('fuel_level', 20);
            $table->boolean('mirrors_ok')->default(true);
            $table->boolean('body_ok')->default(true);
            $table->text('notes')->nullable();
            $table->string('evidence_photo_url')->nullable();
            $table->timestamp('checked_at')->useCurrent();
            $table->timestamps();

            $table->unique(['appointment_id', 'handover_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('handover_checklists');
    }
};