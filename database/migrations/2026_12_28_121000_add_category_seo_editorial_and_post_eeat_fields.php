<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('product_categories')) {
            Schema::table('product_categories', function (Blueprint $table) {
                if (!Schema::hasColumn('product_categories', 'specifications')) {
                    $table->json('specifications')->nullable();
                }
                if (!Schema::hasColumn('product_categories', 'documents')) {
                    $table->json('documents')->nullable();
                }
            });
        }

        if (Schema::hasTable('product_category_translations')) {
            Schema::table('product_category_translations', function (Blueprint $table) {
                if (!Schema::hasColumn('product_category_translations', 'faqs')) {
                    $table->json('faqs')->nullable();
                }
            });
        }

        if (Schema::hasTable('post_translations')) {
            Schema::table('post_translations', function (Blueprint $table) {
                if (!Schema::hasColumn('post_translations', 'reviewer_name')) {
                    $table->string('reviewer_name')->nullable();
                }
                if (!Schema::hasColumn('post_translations', 'reviewer_title')) {
                    $table->string('reviewer_title')->nullable();
                }
            });
        }

        if (Schema::hasTable('posts')) {
            Schema::table('posts', function (Blueprint $table) {
                if (!Schema::hasColumn('posts', 'content_updated_at')) {
                    $table->timestamp('content_updated_at')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        // Non-destructive rollback to protect CMS editorial data.
    }
};
