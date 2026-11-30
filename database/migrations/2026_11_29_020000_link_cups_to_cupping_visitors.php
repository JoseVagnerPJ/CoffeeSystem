<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('cups', function (Blueprint $table) {
            $table->unsignedBigInteger('cupping_visitor_id')->nullable();
            $table->unique(['cupping_item_id', 'cupping_visitor_id'], 'cups_item_visitor_unique');
        });
    }

    public function down(): void
    {
        Schema::table('cups', fn (Blueprint $table) => $table->dropUnique('cups_item_visitor_unique'));
        Schema::table('cups', fn (Blueprint $table) => $table->dropColumn('cupping_visitor_id'));
    }
};
