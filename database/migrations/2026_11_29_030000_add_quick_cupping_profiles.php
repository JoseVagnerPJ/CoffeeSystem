<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cupping_profiles', function (Blueprint $table) {
            $table->string('preset', 16)->nullable();
            $table->unique(['main_company_id', 'preset'], 'cupping_profiles_company_preset_unique');
        });
        Schema::table('cups', function (Blueprint $table) {
            $table->decimal('quick_score', 5, 2)->nullable();
            $table->string('beverage_classification', 80)->nullable();
            $table->unsignedSmallInteger('affected_cups')->nullable();
            $table->unsignedSmallInteger('prepared_cups')->nullable();
        });

        $flags = [
            'eval_fragrance', 'eval_flavor', 'eval_aftertaste', 'eval_acidity', 'eval_body', 'eval_balance',
            'eval_uniformity', 'eval_clean_cup', 'eval_sweetness', 'eval_overall', 'eval_defects',
            'show_roast_level', 'show_fragrance_scales', 'show_intensity_scales', 'show_defect_details',
        ];
        $now = now();
        DB::table('main_companies')->select('id')->chunkById(200, function ($companies) use ($flags, $now) {
            foreach ($companies as $company) {
                foreach (['sca' => 'Protocolo SCA Completo', 'quick' => 'Avaliação Rápida'] as $preset => $name) {
                    $settings = array_fill_keys($flags, $preset === 'sca');
                    $profiles = DB::table('cupping_profiles')->where('main_company_id', $company->id);
                    $existing = (clone $profiles)->whereNull('preset')->where('name', $name)
                        ->where($settings)->orderBy('id')->value('id');
                    if ($existing && $preset === 'sca') {
                        $profiles->where('id', $existing)->update(['preset' => $preset, 'updated_at' => $now]);
                        continue;
                    }
                    $profiles->insert($settings + [
                        'main_company_id' => $company->id, 'name' => $name,
                        'preset' => $preset, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('cups', function (Blueprint $table) {
            $table->dropColumn(['quick_score', 'beverage_classification', 'affected_cups', 'prepared_cups']);
        });
        Schema::table('cupping_profiles', function (Blueprint $table) {
            $table->dropUnique('cupping_profiles_company_preset_unique');
            $table->dropColumn('preset');
        });
    }
};
