<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RemoveProductionAndLogistics extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('logistic_order_departments');
        Schema::dropIfExists('logistic_order_items');
        Schema::dropIfExists('logistic_orders');
        Schema::dropIfExists('logistic_rules');
        Schema::dropIfExists('carriers');

        foreach (['mod_prod', 'mod_logistics'] as $column) {
            if (!Schema::hasColumn('main_companies', $column)) {
                continue;
            }

            if (DB::getDriverName() === 'sqlite') {
                // O SQLite atual suporta DROP COLUMN sem a dependência Doctrine DBAL.
                DB::statement("ALTER TABLE main_companies DROP COLUMN {$column}");
            } else {
                Schema::table('main_companies', function (Blueprint $table) use ($column) {
                    $table->dropColumn($column);
                });
            }
        }

        $removedPermissions = array_flip(['production_view', 'production_full', 'logistics_view', 'logistics_full']);
        DB::table('profiles')->whereNotNull('permissions')->select('id', 'permissions')->chunkById(
            200,
            function ($profiles) use ($removedPermissions) {
                foreach ($profiles as $profile) {
                    $permissions = json_decode($profile->permissions, true, 512, JSON_THROW_ON_ERROR);
                    if (!is_array($permissions) || !array_intersect_key($permissions, $removedPermissions)) {
                        continue;
                    }

                    DB::table('profiles')->where('id', $profile->id)->update([
                        'permissions' => json_encode((object) array_diff_key($permissions, $removedPermissions), JSON_THROW_ON_ERROR),
                    ]);
                }
            }
        );
    }

    public function down(): void
    {
        // A remoção é definitiva, inclusive em bancos com o esquema antigo.
    }
}
