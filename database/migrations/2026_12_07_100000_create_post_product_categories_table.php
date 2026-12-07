<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('post_product_categories')) {
            Schema::create('post_product_categories', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('post_id')->index();
                $table->unsignedBigInteger('product_category_id')->index();
                $table->unique(['post_id', 'product_category_id'], 'post_product_categories_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('post_product_categories');
    }
};
