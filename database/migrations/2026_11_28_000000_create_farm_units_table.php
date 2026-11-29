<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('farm_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('main_company_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->decimal('total_area_ha', 10, 2)->nullable();
            $table->decimal('coffee_area_ha', 10, 2)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('state', 80)->nullable();
            $table->string('country', 80)->nullable();
            $table->string('region', 100)->nullable();
            $table->unsignedSmallInteger('altitude')->nullable();
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->string('varieties', 255)->nullable();
            $table->string('responsible', 150)->nullable();
            $table->string('contact', 150)->nullable();
            $table->boolean('has_processing')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['main_company_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('farm_units');
    }
};
