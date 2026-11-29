<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('farm_plots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farm_unit_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->decimal('productive_area_ha', 10, 2);
            $table->boolean('has_unproductive_area')->default(false);
            $table->decimal('unproductive_area_ha', 10, 2)->nullable();
            $table->string('variety', 150)->nullable();
            $table->unsignedSmallInteger('planting_year')->nullable();
            $table->timestamps();
            $table->unique(['farm_unit_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('farm_plots');
    }
};
