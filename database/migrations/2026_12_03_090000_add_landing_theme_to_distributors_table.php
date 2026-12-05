<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('distributors', function (Blueprint $table) {
            $table->string('name_en', 120)->nullable()->after('intro');
            $table->string('accent', 7)->nullable()->after('name_en');
            $table->string('theme', 20)->default('logo')->after('accent');
            $table->string('cover_image_id', 80)->nullable()->after('theme')->index();

            $table->foreign('cover_image_id')->references('id')->on('images')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('distributors', function (Blueprint $table) {
            $table->dropForeign(['cover_image_id']);
            $table->dropColumn(['name_en', 'accent', 'theme', 'cover_image_id']);
        });
    }
};
