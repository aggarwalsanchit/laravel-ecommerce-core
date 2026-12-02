<?php

use Illuminate\Database\Migrations\Migration;
return new class extends Migration
{
    public function up(): void
    {
        // No-op: shop_id now belongs to the canonical products schema.
    }

    public function down(): void
    {
        // No-op: the canonical products migration owns this column.
    }
};
