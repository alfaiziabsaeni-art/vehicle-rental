<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('brand', 100);
            $table->string('category', 50);
            $table->string('plate_number', 20)->unique();
            $table->string('transmission', 20)->default('automatic');
            $table->unsignedTinyInteger('seats')->default(4);
            $table->decimal('daily_rate', 12, 2);
            $table->string('status', 20)->default('available');
            $table->string('image_url')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['category', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};