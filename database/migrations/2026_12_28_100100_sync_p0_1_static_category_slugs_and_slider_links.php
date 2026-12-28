<?php

use App\Models\Product\ProductCategory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (
            !Schema::hasTable('product_categories')
            || !Schema::hasTable('product_category_translations')
        ) {
            return;
        }

        $now = now();

        DB::transaction(function () use ($now) {
            // =====================================================================
            // STEP A: Move colliding L1 child slugs first (avoids UNIQUE(locale, slug))
            // =====================================================================
            $l1Swaps = [
                [
                    'old_vi' => 'xich-bai-do-xe',
                    'new_vi' => 'nhom-xich-bai-do-xe',
                    'old_en' => 'car-parking-lift-chains',
                    'new_en' => 'car-parking-lift-chain-group',
                ],
                [
                    'old_vi' => 'xich-day-chuyen-dong-goi',
                    'new_vi' => 'xich-may-dong-goi',
                    'old_en' => 'packaging-line-chains',
                    'new_en' => 'packaging-machine-chains',
                ],
                [
                    'old_vi' => 'quat-bldc',
                    'new_vi' => 'quat-tran-cong-nghiep-bldc',
                    'old_en' => 'bldc-industrial-fans',
                    'new_en' => 'bldc-hvls-fans',
                ],
            ];

            foreach ($l1Swaps as $swap) {
                $l1Id = $this->findCategoryIdBySlug($swap['old_vi'], 'vi', false);
                if ($l1Id !== null) {
                    $this->updateCategorySlugs($l1Id, 'vi', $swap['new_vi'], $now);
                    $this->updateCategorySlugs($l1Id, 'en', $swap['new_en'], $now);
                }
            }

            // =====================================================================
            // STEP B: Update L0 root categories to canonical P0-1 static slugs
            // =====================================================================
            $rootUpdates = [
                [
                    'old_vi' => 'linh-kien-thang-nang-o-to',
                    'new_vi' => 'xich-bai-do-xe',
                    'new_en' => 'car-parking-lift-chains',
                ],
                [
                    'old_vi' => 'he-thong-bang-tai-hanh-ly',
                    'new_vi' => 'xich-bang-tai-hanh-ly',
                    'new_en' => 'baggage-conveyor-chains',
                ],
                [
                    'old_vi' => 'linh-kien-day-chuyen-dong-goi',
                    'new_vi' => 'xich-day-chuyen-dong-goi',
                    'new_en' => 'packaging-line-chains',
                ],
                [
                    'old_vi' => 'giai-phap-tiet-kiem-dien',
                    'new_vi' => 'quat-bldc',
                    'new_en' => 'bldc-industrial-fans',
                ],
            ];

            foreach ($rootUpdates as $update) {
                $rootId = $this->findCategoryIdBySlug($update['old_vi'], 'vi', true);
                if ($rootId !== null) {
                    $this->updateCategorySlugs($rootId, 'vi', $update['new_vi'], $now);
                    $this->updateCategorySlugs($rootId, 'en', $update['new_en'], $now);
                }
            }

            // =====================================================================
            // STEP C: Update seeded DB slider CTA links from ?category= to static paths
            // =====================================================================
            if (Schema::hasTable('slider_translations')) {
                $linkReplacements = [
                    '/san-pham?category=linh-kien-thang-cuon' => '/san-pham/linh-kien-thang-cuon',
                    '/san-pham?category=linh-kien-thang-nang-o-to' => '/san-pham/xich-bai-do-xe',
                    '/san-pham?category=xich-bai-do-xe' => '/san-pham/xich-bai-do-xe',
                    '/san-pham?category=he-thong-bang-tai-hanh-ly' => '/san-pham/xich-bang-tai-hanh-ly',
                    '/san-pham?category=linh-kien-day-chuyen-dong-goi' => '/san-pham/xich-day-chuyen-dong-goi',
                    '/san-pham?category=giai-phap-tiet-kiem-dien' => '/san-pham/quat-bldc',
                    '/san-pham?category=quat-bldc' => '/san-pham/quat-bldc',
                    '/en/products?category=escalator-spare-parts' => '/en/products/escalator-spare-parts',
                    '/en/products?category=car-parking-lift-components' => '/en/products/car-parking-lift-chains',
                    '/en/products?category=car-parking-lift-chains' => '/en/products/car-parking-lift-chains',
                    '/en/products?category=baggage-conveyor-systems' => '/en/products/baggage-conveyor-chains',
                    '/en/products?category=packaging-line-components' => '/en/products/packaging-line-chains',
                    '/en/products?category=energy-saving-solutions' => '/en/products/bldc-industrial-fans',
                    '/en/products?category=bldc-industrial-fans' => '/en/products/bldc-industrial-fans',
                ];

                $columns = array_values(array_filter(
                    ['link', 'primary_cta_link', 'secondary_cta_link'],
                    static fn(string $col): bool => Schema::hasColumn('slider_translations', $col)
                ));

                foreach ($columns as $col) {
                    foreach ($linkReplacements as $oldLink => $newLink) {
                        DB::table('slider_translations')
                            ->where($col, $oldLink)
                            ->update([$col => $newLink]);
                    }
                }
            }
        });

        try {
            ProductCategory::clearCategoryCaches();
            foreach (config('app.locales', ['vi', 'en']) as $locale) {
                Cache::forget('home_page_data_' . $locale);
                Cache::forget('inertia_layout_shared_data_' . $locale);
            }
        } catch (\Throwable $e) {
            // Ignore cache errors during CLI migration if cache store unavailable
        }
    }

    public function down(): void
    {
        // Non-destructive rollback to protect catalog & SEO URLs.
    }

    protected function findCategoryIdBySlug(string $slug, string $locale, bool $rootsOnly): ?int
    {
        $query = DB::table('product_category_translations')
            ->join('product_categories', 'product_categories.id', '=', 'product_category_translations.product_category_id')
            ->whereNull('product_categories.deleted_at')
            ->where('product_category_translations.locale', $locale)
            ->where('product_category_translations.slug', $slug);

        if ($rootsOnly) {
            $query->where(function ($q) {
                $q->whereNull('product_categories.parent_id')
                    ->orWhere('product_categories.parent_id', 0);
            });
        } else {
            $query->where('product_categories.parent_id', '>', 0);
        }

        $row = $query->select('product_categories.id')->first();
        return $row ? (int) $row->id : null;
    }

    protected function updateCategorySlugs(int $categoryId, string $locale, string $newSlug, $now): void
    {
        $conflict = DB::table('product_category_translations')
            ->where('locale', $locale)
            ->where('slug', $newSlug)
            ->where('product_category_id', '<>', $categoryId)
            ->exists();

        if ($conflict) {
            return;
        }

        DB::table('product_category_translations')
            ->where('product_category_id', $categoryId)
            ->where('locale', $locale)
            ->update([
                'slug' => $newSlug,
                'seo_slug' => $newSlug,
            ]);

        DB::table('product_categories')
            ->where('id', $categoryId)
            ->update(['updated_at' => $now]);
    }
};
