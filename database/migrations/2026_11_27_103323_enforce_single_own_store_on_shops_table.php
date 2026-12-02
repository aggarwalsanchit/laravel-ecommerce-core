<?php

use Illuminate\Database\Migrations\Migration;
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
    }

    public function down(): void
    {
        // No-op: the canonical shops migration owns the uniqueness constraint.
    }
};
