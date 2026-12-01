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
            $table->string('type', 50);
            $table->string('plate_number', 20)->unique();
            $table->string('transmission', 20)->default('automatic');
            $table->unsignedTinyInteger('seats')->default(4);
            $table->decimal('price_per_day', 12, 2);
            $table->string('status', 20)->default('available'); // available atau rented
            $table->string('image_url')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};