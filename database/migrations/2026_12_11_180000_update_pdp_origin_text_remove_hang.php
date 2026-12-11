<?php

use App\Models\Config;
use App\Models\Product\Product;
use App\Services\ProductSearchService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const OLD_ORIGIN = 'Hàng nhập khẩu chính hãng';
    private const NEW_ORIGIN = 'Nhập khẩu chính hãng';

    /**
     * Idempotently shorten PDP origin wording from "Hàng nhập khẩu chính hãng"
     * to "Nhập khẩu chính hãng" in general settings and products.pdp_metadata,
     * preserving all other custom origin values.
     */
    public function up(): void
    {
        $now = now();

        DB::transaction(function () use ($now) {
            if (Schema::hasTable('settings')) {
                $originSetting = DB::table('settings')
                    ->where('group', 'general')
                    ->where('name', 'product_detail_origin')
                    ->first(['id', 'val']);

                if (
                    $originSetting
                    && mb_strtolower(trim((string) ($originSetting->val ?? '')), 'UTF-8') === mb_strtolower(self::OLD_ORIGIN, 'UTF-8')
                ) {
                    DB::table('settings')
                        ->where('id', $originSetting->id)
                        ->update([
                            'val' => self::NEW_ORIGIN,
                            'updated_at' => $now,
                        ]);
                }
            }

            if (Schema::hasTable('products') && Schema::hasColumn('products', 'pdp_metadata')) {
                $rows = DB::table('products')
                    ->whereNotNull('pdp_metadata')
                    ->select(['id', 'pdp_metadata'])
                    ->get();

                foreach ($rows as $row) {
                    $meta = json_decode((string) $row->pdp_metadata, true);
                    if (!is_array($meta) || !array_key_exists('origin', $meta) || !is_string($meta['origin'])) {
                        continue;
                    }

                    if (mb_strtolower(trim($meta['origin']), 'UTF-8') === mb_strtolower(self::OLD_ORIGIN, 'UTF-8')) {
                        $meta['origin'] = self::NEW_ORIGIN;
                        DB::table('products')
                            ->where('id', $row->id)
                            ->update([
                                'pdp_metadata' => json_encode($meta, JSON_UNESCAPED_UNICODE),
                                'updated_at' => $now,
                            ]);
                    }
                }
            }
        });

        try {
            if (class_exists(Config::class)) {
                Config::clearBrandCaches();
            }
            if (class_exists(Product::class)) {
                Product::clearProductCaches();
            }
            if (class_exists(ProductSearchService::class)) {
                ProductSearchService::clearCache();
            }
            Cache::flush();
        } catch (\Throwable $e) {
            // Safe fallback if cache store is unavailable during CLI migration
        }
    }

    public function down(): void
    {
        // Non-destructive rollback to protect CMS-managed origin values.
    }
};
