<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cups', fn (Blueprint $table) => $table->boolean('all_cups_affected')->nullable());
    }

    public function down(): void
    {
        Schema::table('cups', fn (Blueprint $table) => $table->dropColumn('all_cups_affected'));
    }
};
