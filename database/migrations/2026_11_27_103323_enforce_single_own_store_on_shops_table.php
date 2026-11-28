<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (
            DB::table('shops')
                ->where('vendor_type', 'own_store')
                ->count() > 1
        ) {
            throw new \RuntimeException(
                'Multiple own stores exist. Resolve them before migrating.'
            );
        }

        Schema::table('shops', function (Blueprint $table) {
            $table->unsignedTinyInteger('own_store_unique')
                ->nullable()
                ->storedAs(
                    "CASE WHEN vendor_type = 'own_store' THEN 1 ELSE NULL END"
                );

            $table->unique(
                'own_store_unique',
                'shops_single_own_store_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('shops', function (Blueprint $table) {
            $table->dropUnique('shops_single_own_store_unique');
            $table->dropColumn('own_store_unique');
        });
    }
};
