<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('cups', function (Blueprint $table) {
            $table->json('captured_sca_fields')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('cups', function (Blueprint $table) {
            $table->dropColumn('captured_sca_fields');
        });
    }
};
