<?php

use Illuminate\Database\Migrations\Migration;
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Kept as a no-op because remember_token now belongs to the canonical admins schema.
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op: the canonical create migration owns this column.
    }
};
