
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
        Schema::create('categories', function (Blueprint $table) {
            $table->string('id', 80);

            $table->string('name', 120);

            $table->string('parent_id', 80)->nullable()->index();
            $table->string('brand_id', 80)->nullable()->index();
            $table->string('image_id', 80)->nullable()->index();

            $table->unsignedInteger('position')->default(0)->index();

            $table->timestamps();

            // Explicitly create the primary key before foreign keys.
            $table->primary('id');

            // Foreign keys
            $table->foreign('parent_id')
                ->references('id')
                ->on('categories')
                ->restrictOnDelete();

            $table->foreign('brand_id')
                ->references('id')
                ->on('brands')
                ->restrictOnDelete();

            $table->foreign('image_id')
                ->references('id')
                ->on('images')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
