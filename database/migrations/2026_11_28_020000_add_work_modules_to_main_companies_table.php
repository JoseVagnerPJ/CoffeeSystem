<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('main_companies', function (Blueprint $table) {
            // Preserve workspace visibility for companies already using the application.
            $table->boolean('mod_roasting')->default(true);
            $table->boolean('mod_farms')->default(true);
            $table->boolean('mod_warehouse')->default(true);
            $table->boolean('mod_emporium')->default(true);
            $table->boolean('mod_ecommerce')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('main_companies', function (Blueprint $table) {
            $table->dropColumn(['mod_roasting', 'mod_farms', 'mod_warehouse', 'mod_emporium', 'mod_ecommerce']);
        });
    }
};
