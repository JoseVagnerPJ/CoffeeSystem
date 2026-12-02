<?php

use App\Models\CuppingProfile;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('cups', function (Blueprint $table) {
            $table->json('sensory_descriptors')->nullable();
        });

        DB::table('main_companies')->select('id')->chunkById(200, function ($companies) {
            foreach ($companies as $company) {
                CuppingProfile::provisionDefaults($company->id);
            }
        });
    }

    public function down(): void
    {
        DB::table('cupping_profiles')->where('preset', 'sensory')->update(['preset' => null]);
        Schema::table('cups', function (Blueprint $table) {
            $table->dropColumn('sensory_descriptors');
        });
    }
};
