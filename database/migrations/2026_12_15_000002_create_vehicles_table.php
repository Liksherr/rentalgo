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
            $table->foreignId('vehicle_category_id')->constrained()->restrictOnDelete();
            $table->string('plate_number', 20)->unique();
            $table->string('brand');
            $table->string('model');
            $table->unsignedSmallInteger('year')->nullable();
            $table->unsignedTinyInteger('seats')->nullable();
            $table->decimal('daily_rate', 12, 2);
            $table->string('status')->default('available')->index();
            $table->string('photo_path')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['vehicle_category_id', 'status']);
            $table->index(['brand', 'model']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
