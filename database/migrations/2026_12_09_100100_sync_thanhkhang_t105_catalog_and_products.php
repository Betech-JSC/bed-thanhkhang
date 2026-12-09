<?php

use App\Models\Config;
use App\Models\Product\Product;
use App\Models\Product\ProductCategory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (
            !Schema::hasTable('product_categories')
            || !Schema::hasTable('product_category_translations')
            || !Schema::hasTable('products')
            || !Schema::hasTable('product_translations')
            || !Schema::hasTable('product_ref_categories')
        ) {
            return;
        }

        $now = now();

        DB::transaction(function () use ($now) {
            // =====================================================================
            // 1. UPDATE 5 L0 ROOT CATEGORIES (KEEP ALL EXISTING SLUGS!)
            // =====================================================================
            $this->updateCategoryByViSlug('linh-kien-thang-cuon', [
                'position' => 1,
            ], $now);

            $this->updateCategoryByViSlug('linh-kien-thang-nang-o-to', [
                'position' => 2,
                'vi_title' => 'Linh kiện bãi đỗ xe thông minh',
                'en_title' => 'Smart Parking System Components',
            ], $now);

            $this->updateCategoryByViSlug('he-thong-bang-tai-hanh-ly', [
                'position' => 3,
                'vi_title' => 'Linh kiện băng tải hành lý',
                'en_title' => 'Baggage Conveyor Components',
            ], $now);

            $this->updateCategoryByViSlug('linh-kien-day-chuyen-dong-goi', [
                'position' => 4,
            ], $now);

            $this->updateCategoryByViSlug('giai-phap-tiet-kiem-dien', [
                'position' => 5,
            ], $now);

            // =====================================================================
            // 2. UNDER L0 #1 `linh-kien-thang-cuon`
            // =====================================================================
            $l1HandrailId = $this->findCategoryIdByViSlug('tay-vin-thang-cuon');
            $l1EscalatorChainsId = $this->findCategoryIdByViSlug('xich-thang-cuon');

            // 2A. L1 #1 `tay-vin-thang-cuon` -> Create/upsert 3 L2s & link products
            if ($l1HandrailId) {
                $this->updateCategoryByViSlug('tay-vin-thang-cuon', ['position' => 1], $now);

                $handrailSpecs = [
                    [
                        'position' => 1,
                        'vi_slug' => 'tay-vin-cao-su-csm',
                        'vi_title' => 'Tay vịn cao su CSM',
                        'en_slug' => 'csm-rubber-handrail',
                        'en_title' => 'CSM Rubber Handrail',
                        'sku' => 'CSM',
                        'product_slugs' => ['tay-vin-thang-cuon-csm', 'tay-vin-cao-su-csm'],
                        'new_product_vi_title' => 'Tay vịn cao su CSM',
                        'new_product_en_title' => 'CSM Rubber Handrail',
                    ],
                    [
                        'position' => 2,
                        'vi_slug' => 'tay-vin-cao-su-sbr',
                        'vi_title' => 'Tay vịn cao su SBR',
                        'en_slug' => 'sbr-rubber-handrail',
                        'en_title' => 'SBR Rubber Handrail',
                        'sku' => 'SBR',
                        'product_slugs' => ['tay-vin-thang-cuon-sbr', 'tay-vin-cao-su-sbr'],
                        'new_product_vi_title' => 'Tay vịn cao su SBR',
                        'new_product_en_title' => 'SBR Rubber Handrail',
                    ],
                    [
                        'position' => 3,
                        'vi_slug' => 'tay-vin-bong-hybrid',
                        'vi_title' => 'Tay vịn bóng hybrid',
                        'en_slug' => 'hybrid-gloss-handrail',
                        'en_title' => 'Hybrid Gloss Handrail',
                        'sku' => 'Hybrid',
                        'product_slugs' => ['tay-vin-thang-cuon-hybrid', 'tay-vin-cao-su-hybrid', 'tay-vin-bong-hybrid'],
                        'new_product_vi_title' => 'Tay vịn cao su Hybrid',
                        'new_product_en_title' => 'Hybrid Rubber Handrail',
                    ],
                ];

                foreach ($handrailSpecs as $spec) {
                    $l2Id = $this->upsertChildCategory($l1HandrailId, [
                        'position' => $spec['position'],
                        'vi_slug' => $spec['vi_slug'],
                        'vi_title' => $spec['vi_title'],
                        'en_slug' => $spec['en_slug'],
                        'en_title' => $spec['en_title'],
                    ], $now);

                    $productId = $this->findProductId($spec['sku'], $spec['product_slugs']);
                    if ($productId) {
                        $this->attachProductToCategory($productId, $l2Id);
                        // Detach direct L1 link so Handrails follow the exact same leaf-L2 pivot convention as all other products
                        DB::table('product_ref_categories')
                            ->where('product_id', $productId)
                            ->where('product_category_id', $l1HandrailId)
                            ->delete();

                        $this->renameProductTitles(
                            $productId,
                            $spec['new_product_vi_title'],
                            $spec['new_product_en_title'],
                            $now
                        );
                    }
                }
            }

            // 2B. L1 #2 `xich-thang-cuon` -> Merge 4 old L2s into `xich-tai-bac-thang-cuon`, rename `xich-dan-dong-chinh`, reposition `xich-tay-vin`
            $stepChainCodes = [
                'TL133', 'TL133H', 'TL135', 'TL135Hx', 'TL135Hx1',
                'TL135Ha', 'TL135Hb', 'TL135Hc', 'TL135Hd',
                'TL133Hqb3', 'TL133Hqb16', 'TL133Hqc1b', 'TL133Hqc1e', 'TL133Hqc1d', 'TL133Hqd9a', 'TL133Hqd6a',
                'TL133c', 'TL133Hg',
                'RL133', 'RL133H', 'RL135',
            ];

            if ($l1EscalatorChainsId) {
                $this->updateCategoryByViSlug('xich-thang-cuon', ['position' => 2], $now);

                $mergedStepChainL2Id = $this->upsertChildCategory($l1EscalatorChainsId, [
                    'position' => 1,
                    'vi_slug' => 'xich-tai-bac-thang-cuon',
                    'vi_title' => 'Xích tải bậc thang cuốn',
                    'en_slug' => 'escalator-step-chains',
                    'en_title' => 'Escalator Step Chains',
                ], $now);

                $oldStepL2Slugs = [
                    'xich-bac-thang-thuong-mai',
                    'xich-bang-tai-hanh-khach',
                    'xich-khong-can-bao-tri',
                    'xich-bac-thang-cong-cong',
                ];

                $oldStepL2Ids = [];
                foreach ($oldStepL2Slugs as $oldSlug) {
                    $oldId = $this->findCategoryIdByViSlug($oldSlug);
                    if ($oldId) {
                        $oldStepL2Ids[] = $oldId;
                    }
                }

                // Collect all products currently attached to the 4 old L2s
                $movedProductIds = [];
                if (!empty($oldStepL2Ids)) {
                    $movedProductIds = DB::table('product_ref_categories')
                        ->whereIn('product_category_id', $oldStepL2Ids)
                        ->pluck('product_id')
                        ->map(fn($id) => (int) $id)
                        ->unique()
                        ->values()
                        ->all();
                }

                // Also resolve all 21 step chain product IDs explicitly for full idempotency
                foreach ($stepChainCodes as $code) {
                    $slugPart = Str::slug(str_replace('.', '-', $code));
                    $pid = $this->findProductId($code, [
                        'xich-bac-thang-cuon-thuong-mai-' . $slugPart,
                        'xich-bac-thang-cuon-cong-cong-' . $slugPart,
                        'xich-khong-can-bao-tri-' . $slugPart,
                        'xich-bang-tai-hanh-khach-' . $slugPart,
                    ]);
                    if ($pid) {
                        $movedProductIds[] = $pid;
                    }
                }

                $movedProductIds = array_values(array_unique($movedProductIds));

                foreach ($movedProductIds as $pid) {
                    $this->attachProductToCategory($pid, $mergedStepChainL2Id);
                }

                if (!empty($oldStepL2Ids)) {
                    // Remove old L2 pivot rows for moved products
                    if (!empty($movedProductIds)) {
                        DB::table('product_ref_categories')
                            ->whereIn('product_id', $movedProductIds)
                            ->whereIn('product_category_id', $oldStepL2Ids)
                            ->delete();
                    }

                    // Mark the 4 old L2s INACTIVE (NEVER hard-delete!)
                    DB::table('product_categories')
                        ->whereIn('id', $oldStepL2Ids)
                        ->update([
                            'status' => ProductCategory::STATUS_INACTIVE,
                            'updated_at' => $now,
                        ]);
                }

                // Rename `xich-dan-dong-chinh` (KEEP slug!) & reposition to 2
                $this->updateCategoryByViSlug('xich-dan-dong-chinh', [
                    'position' => 2,
                    'vi_title' => 'Xích truyền động thang cuốn',
                    'en_title' => 'Escalator Drive Chains',
                ], $now);

                // Reposition `xich-tay-vin` to 3
                $this->updateCategoryByViSlug('xich-tay-vin', [
                    'position' => 3,
                ], $now);
            }

            // 2C. L1 #3 `banh-xe-thang-cuon` stays at position 3
            $this->updateCategoryByViSlug('banh-xe-thang-cuon', ['position' => 3], $now);

            // =====================================================================
            // 3. RENAME 40 CHAIN PRODUCTS (21 STEP CHAINS + 19 DRIVE CHAINS)
            //    (3 Handrails already renamed in 2A; KEEP ALL EXISTING SLUGS!)
            // =====================================================================
            foreach ($stepChainCodes as $code) {
                $slugPart = Str::slug(str_replace('.', '-', $code));
                $productId = $this->findProductId($code, [
                    'xich-bac-thang-cuon-thuong-mai-' . $slugPart,
                    'xich-bac-thang-cuon-cong-cong-' . $slugPart,
                    'xich-khong-can-bao-tri-' . $slugPart,
                    'xich-bang-tai-hanh-khach-' . $slugPart,
                ]);
                if ($productId) {
                    $this->renameProductTitles(
                        $productId,
                        'Xích tải bậc thang cuốn ' . $code,
                        'Escalator Step Chain ' . $code,
                        $now
                    );
                }
            }

            $driveChainCodes = [
                '16A-2F', '16B-2F', '20A-2F', '20A-3', '20B-3',
                '20AFT-2', '20AFT-3', '20B-2F', '24A-2', '24B-2',
                '16A-1', '16A-2', '20A-1', '20A-2',
                '16B-1', '16B-2', '20B-1', '20B-2', '40B-1',
            ];

            foreach ($driveChainCodes as $code) {
                $slugPart = Str::slug(str_replace('.', '-', $code));
                $productId = $this->findProductId($code, [
                    'xich-dan-dong-chinh-' . $slugPart,
                    'xich-con-lan-buoc-ngan-chinh-xac-' . $slugPart,
                ]);
                if ($productId) {
                    $this->renameProductTitles(
                        $productId,
                        'Xích truyền động thang cuốn ' . $code,
                        'Escalator Drive Chain ' . $code,
                        $now
                    );
                }
            }
        });

        // Clear all relevant CMS caches
        try {
            ProductCategory::clearCategoryCaches();
            Product::clearProductCaches();
            Config::clearBrandCaches();
        } catch (\Throwable $e) {
            // Ignore cache clear failure during CLI migration if cache store unavailable
        }
    }

    public function down(): void
    {
        // Non-destructive rollback to protect catalog & CMS data.
    }

    protected function findCategoryIdByViSlug(string $viSlug): ?int
    {
        $row = DB::table('product_category_translations')
            ->join('product_categories', 'product_categories.id', '=', 'product_category_translations.product_category_id')
            ->whereNull('product_categories.deleted_at')
            ->where('product_category_translations.locale', 'vi')
            ->where('product_category_translations.slug', $viSlug)
            ->select('product_category_translations.product_category_id')
            ->first();

        return $row ? (int) $row->product_category_id : null;
    }

    protected function updateCategoryByViSlug(string $viSlug, array $changes, $now): ?int
    {
        $catId = $this->findCategoryIdByViSlug($viSlug);
        if (!$catId) {
            return null;
        }

        if (isset($changes['position'])) {
            DB::table('product_categories')
                ->where('id', $catId)
                ->update([
                    'position' => (int) $changes['position'],
                    'updated_at' => $now,
                ]);
        }

        if (!empty($changes['vi_title'])) {
            DB::table('product_category_translations')
                ->where('product_category_id', $catId)
                ->where('locale', 'vi')
                ->update([
                    'title' => $changes['vi_title'],
                ]);
        }

        if (!empty($changes['en_title'])) {
            $existingEn = DB::table('product_category_translations')
                ->where('product_category_id', $catId)
                ->where('locale', 'en')
                ->first();

            if ($existingEn) {
                DB::table('product_category_translations')
                    ->where('id', $existingEn->id)
                    ->update([
                        'title' => $changes['en_title'],
                    ]);
            }
        }

        return $catId;
    }

    protected function upsertChildCategory(int $parentId, array $spec, $now): int
    {
        $existingVi = DB::table('product_category_translations')
            ->join('product_categories', 'product_categories.id', '=', 'product_category_translations.product_category_id')
            ->where('product_category_translations.locale', 'vi')
            ->where('product_category_translations.slug', $spec['vi_slug'])
            ->select('product_category_translations.*')
            ->first();

        if ($existingVi) {
            $catId = (int) $existingVi->product_category_id;
            DB::table('product_categories')
                ->where('id', $catId)
                ->update([
                    'parent_id' => $parentId,
                    'position' => (int) $spec['position'],
                    'status' => ProductCategory::STATUS_ACTIVE,
                    'deleted_at' => null,
                    'updated_at' => $now,
                ]);

            DB::table('product_category_translations')
                ->where('id', $existingVi->id)
                ->update([
                    'title' => $spec['vi_title'],
                ]);
        } else {
            $catId = DB::table('product_categories')->insertGetId([
                'parent_id' => $parentId,
                'position' => (int) $spec['position'],
                'status' => ProductCategory::STATUS_ACTIVE,
                'view_count' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('product_category_translations')->insert([
                'product_category_id' => $catId,
                'locale' => 'vi',
                'title' => $spec['vi_title'],
                'slug' => $spec['vi_slug'],
            ]);
        }

        $existingEn = DB::table('product_category_translations')
            ->where('product_category_id', $catId)
            ->where('locale', 'en')
            ->first();

        if ($existingEn) {
            DB::table('product_category_translations')
                ->where('id', $existingEn->id)
                ->update([
                    'title' => $spec['en_title'],
                ]);
        } else {
            DB::table('product_category_translations')->insert([
                'product_category_id' => $catId,
                'locale' => 'en',
                'title' => $spec['en_title'],
                'slug' => $spec['en_slug'],
            ]);
        }

        return $catId;
    }

    protected function findProductId(string $sku, array $candidateViSlugs = []): ?int
    {
        // 1. Exact SKU match first (safe against HR-16B-1 vs 16B-1 collision)
        $bySku = DB::table('products')
            ->whereNull('deleted_at')
            ->where('sku', $sku)
            ->first();

        if ($bySku) {
            return (int) $bySku->id;
        }

        // 2. Fallback to exact candidate VI slugs
        if (!empty($candidateViSlugs)) {
            $bySlug = DB::table('product_translations')
                ->join('products', 'products.id', '=', 'product_translations.product_id')
                ->whereNull('products.deleted_at')
                ->where('product_translations.locale', 'vi')
                ->whereIn('product_translations.slug', $candidateViSlugs)
                ->select('product_translations.product_id')
                ->first();

            if ($bySlug) {
                return (int) $bySlug->product_id;
            }
        }

        return null;
    }

    protected function attachProductToCategory(int $productId, int $categoryId): void
    {
        $exists = DB::table('product_ref_categories')
            ->where('product_id', $productId)
            ->where('product_category_id', $categoryId)
            ->exists();

        if (!$exists) {
            DB::table('product_ref_categories')->insert([
                'product_id' => $productId,
                'product_category_id' => $categoryId,
            ]);
        }
    }

    protected function renameProductTitles(int $productId, string $viTitle, string $enTitle, $now): void
    {
        // Update VI title ONLY (NEVER change slug / seo_slug!)
        DB::table('product_translations')
            ->where('product_id', $productId)
            ->where('locale', 'vi')
            ->update([
                'title' => $viTitle,
            ]);

        // Update EN title ONLY if EN row exists (KEEP slug untouched!)
        DB::table('product_translations')
            ->where('product_id', $productId)
            ->where('locale', 'en')
            ->update([
                'title' => $enTitle,
            ]);

        DB::table('products')
            ->where('id', $productId)
            ->update([
                'updated_at' => $now,
            ]);
    }
};
