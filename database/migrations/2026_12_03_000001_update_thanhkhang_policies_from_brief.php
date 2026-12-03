<?php

use App\Models\Policy\Policy;
use Database\Seeders\ThanhKhangPolicySeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Overwrite the 6 Thành Khang policies (VI & EN) from the official Google Doc brief
     * and reorder policies.position to match the brief (Warranty at #2).
     * Idempotent across MySQL and SQLite; preserves existing policy IDs and slugs.
     */
    public function up(): void
    {
        if (!Schema::hasTable('policies') || !Schema::hasTable('policy_translations')) {
            return;
        }

        if (class_exists(ThanhKhangPolicySeeder::class)) {
            (new ThanhKhangPolicySeeder())->run();
        }

        if (class_exists(Policy::class)) {
            Policy::clearPolicyCaches();
        }

        foreach (config('app.locales', ['vi', 'en']) as $locale) {
            Cache::forget('inertia_layout_shared_data_' . $locale);
            Cache::forget('policies_index_' . $locale);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Non-destructive: preserve CMS-managed policies data.
    }
};
