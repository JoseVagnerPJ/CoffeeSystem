<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('main_company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name');
            $table->string('supplier_type', 16);
            $table->unsignedBigInteger('supplier_id');
            $table->string('action', 16);
            $table->string('related_type', 16)->nullable();
            $table->unsignedBigInteger('related_id')->nullable();
            $table->json('fields')->nullable();
            $table->timestamp('created_at');
            $table->index(['main_company_id', 'supplier_type', 'supplier_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_changes');
    }
};
