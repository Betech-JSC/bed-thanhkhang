<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('product_translations')) {
            return;
        }

        if (!Schema::hasColumn('product_translations', 'application_industry')) {
            Schema::table('product_translations', function (Blueprint $table) {
                $table->text('application_industry')->nullable()->after('description');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('product_translations')) {
            return;
        }

        if (Schema::hasColumn('product_translations', 'application_industry')) {
            Schema::table('product_translations', function (Blueprint $table) {
                $table->dropColumn('application_industry');
            });
        }
    }
};
