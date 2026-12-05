<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Products hidden with the old visibility toggle become unavailable
     * products so they stay visible in the catalogue with a badge.
     */
    public function up(): void
    {
        DB::table('products')
            ->where('is_active', false)
            ->update([
                'is_active' => true,
                'is_available' => false,
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('products')
            ->where('is_available', false)
            ->update([
                'is_active' => false,
                'is_available' => true,
            ]);
    }
};
