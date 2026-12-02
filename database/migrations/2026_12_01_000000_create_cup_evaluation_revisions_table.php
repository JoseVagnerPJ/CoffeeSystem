<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('cup_evaluation_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cup_id')->constrained()->cascadeOnDelete();
            $table->json('previous_scores');
            $table->json('current_scores');
            $table->timestamp('previous_at')->nullable();
            $table->timestamp('edited_at');
        });
    }

    public function down()
    {
        Schema::dropIfExists('cup_evaluation_revisions');
    }
};
