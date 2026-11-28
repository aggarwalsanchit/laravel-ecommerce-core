<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {

            $table->foreignId('shop_id')
                ->nullable()
                ->after('vendor_id')
                ->constrained('shops')
                ->restrictOnDelete();
        });

        DB::statement("
            UPDATE products
            INNER JOIN vendors
                ON products.vendor_id = vendors.id
            SET products.shop_id = vendors.shop_id
            WHERE products.shop_id IS NULL
        ");
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('shop_id');
        });
    }
};
