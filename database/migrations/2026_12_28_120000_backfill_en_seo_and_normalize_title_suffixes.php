<?php

use App\Models\Config;
use App\Models\Post\Post;
use App\Models\Product\Product;
use App\Models\Product\ProductCategory;
use App\Services\SeoResolver;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::transaction(function () use ($now) {
            // 1. Backfill EN SEO for 3 handrail products (CSM, SBR, Hybrid) and any product missing EN SEO
            if (Schema::hasTable('product_translations')) {
                $rows = DB::table('product_translations')
                    ->select('id', 'product_id', 'locale', 'title', 'description', 'seo_meta_title', 'seo_meta_description')
                    ->get();

                foreach ($rows as $row) {
                    $locale = strtolower((string) ($row->locale ?? 'vi'));
                    $isEn = $locale === 'en';
                    $title = trim((string) ($row->title ?? ''));
                    $currentSeoTitle = trim((string) ($row->seo_meta_title ?? ''));
                    $currentSeoDesc = trim((string) ($row->seo_meta_description ?? ''));
                    $descPlain = SeoResolver::cleanText($row->description ?? '');

                    $updates = [];

                    // Fix missing EN seo_meta_title OR EN seo_meta_title accidentally holding Vietnamese text while EN title is English
                    $hasViInEnSeo = $isEn && $currentSeoTitle !== '' && $title !== ''
                        && preg_match('/[àáạảãâầấậẩẫăằắặẳẵèéẹẻẽêềếệểễìíịỉĩòóọỏõôồốộổỗơờớợởỡùúụủũưừứựửữỳýỵỷỹđ]/iu', $currentSeoTitle)
                        && !preg_match('/[àáạảãâầấậẩẫăằắặẳẵèéẹẻẽêềếệểễìíịỉĩòóọỏõôồốộổỗơờớợởỡùúụủũưừứựửữỳýỵỷỹđ]/iu', $title);

                    if ($currentSeoTitle === '' || $hasViInEnSeo) {
                        if ($title !== '') {
                            $updates['seo_meta_title'] = SeoResolver::normalizeTitle($title, $locale, true);
                        }
                    } else {
                        $normalized = SeoResolver::normalizeTitle($currentSeoTitle, $locale, true);
                        if ($normalized !== '' && $normalized !== $currentSeoTitle) {
                            $updates['seo_meta_title'] = $normalized;
                        }
                    }

                    if ($currentSeoDesc === '') {
                        if ($descPlain !== '') {
                            $updates['seo_meta_description'] = $descPlain;
                        } elseif ($title !== '') {
                            $updates['seo_meta_description'] = $isEn
                                ? "Genuine {$title} distributed by Thanh Khang with full CO/CQ documentation and nationwide technical support."
                                : "{$title} chính hãng do Thành Khang phân phối, đầy đủ chứng từ CO/CQ và hỗ trợ kỹ thuật toàn quốc.";
                        }
                    }

                    if (!empty($updates)) {
                        DB::table('product_translations')
                            ->where('id', $row->id)
                            ->update($updates);
                    }
                }
            }

            // 2. Backfill EN SEO & normalize title suffix for product categories
            if (Schema::hasTable('product_category_translations')) {
                $catRows = DB::table('product_category_translations')
                    ->select('id', 'locale', 'title', 'description', 'seo_meta_title', 'seo_meta_description')
                    ->get();

                foreach ($catRows as $row) {
                    $locale = strtolower((string) ($row->locale ?? 'vi'));
                    $isEn = $locale === 'en';
                    $title = trim((string) ($row->title ?? ''));
                    $currentSeoTitle = trim((string) ($row->seo_meta_title ?? ''));
                    $currentSeoDesc = trim((string) ($row->seo_meta_description ?? ''));
                    $descPlain = SeoResolver::cleanText($row->description ?? '');

                    $updates = [];

                    if ($currentSeoTitle === '' && $title !== '') {
                        $updates['seo_meta_title'] = SeoResolver::normalizeTitle($title, $locale, true);
                    } elseif ($currentSeoTitle !== '') {
                        $normalized = SeoResolver::normalizeTitle($currentSeoTitle, $locale, true);
                        if ($normalized !== '' && $normalized !== $currentSeoTitle) {
                            $updates['seo_meta_title'] = $normalized;
                        }
                    }

                    if ($currentSeoDesc === '' && $descPlain !== '') {
                        $updates['seo_meta_description'] = $descPlain;
                    }

                    if (!empty($updates)) {
                        DB::table('product_category_translations')
                            ->where('id', $row->id)
                            ->update($updates);
                    }
                }
            }

            // 3. Normalize legacy title suffixes across post_translations & policy_translations
            foreach (['post_translations', 'policy_translations'] as $table) {
                if (!Schema::hasTable($table)) {
                    continue;
                }

                $rows = DB::table($table)
                    ->whereNotNull('seo_meta_title')
                    ->where('seo_meta_title', '<>', '')
                    ->select('id', 'locale', 'seo_meta_title')
                    ->get();

                foreach ($rows as $row) {
                    $locale = strtolower((string) ($row->locale ?? 'vi'));
                    $current = trim((string) $row->seo_meta_title);
                    if ($current === '') {
                        continue;
                    }
                    $normalized = SeoResolver::normalizeTitle($current, $locale, true);
                    if ($normalized !== '' && $normalized !== $current) {
                        DB::table($table)
                            ->where('id', $row->id)
                            ->update(['seo_meta_title' => $normalized]);
                    }
                }
            }

            // 4. Normalize legacy title suffixes in meta_pages
            if (Schema::hasTable('meta_pages')) {
                $metaRows = DB::table('meta_pages')
                    ->whereNotNull('seo_meta_title')
                    ->where('seo_meta_title', '<>', '')
                    ->select('id', 'url', 'seo_meta_title')
                    ->get();

                foreach ($metaRows as $row) {
                    $url = (string) ($row->url ?? '');
                    $locale = ($url === '/en' || str_starts_with($url, '/en/') || str_starts_with($url, 'en/')) ? 'en' : 'vi';
                    $current = trim((string) $row->seo_meta_title);
                    if ($current === '') {
                        continue;
                    }
                    $normalized = SeoResolver::normalizeTitle($current, $locale, true);
                    if ($normalized !== '' && $normalized !== $current) {
                        DB::table('meta_pages')
                            ->where('id', $row->id)
                            ->update([
                                'seo_meta_title' => $normalized,
                                'updated_at' => $now,
                            ]);
                    }
                }
            }

            // 5. P2-4: Sync legacy settings aliases (hotline/phone/address) to single-source general_* values
            if (Schema::hasTable('settings')) {
                $syncPairs = [
                    'general_phone' => ['phone', 'hotline'],
                    'general_email' => ['email'],
                    'general_address' => ['address'],
                    'general_address_en' => ['address_en'],
                ];

                foreach ($syncPairs as $sourceKey => $targets) {
                    $sourceRow = DB::table('settings')
                        ->where('group', 'general')
                        ->where('name', $sourceKey)
                        ->first();
                    $sourceVal = is_string($sourceRow?->val) ? trim($sourceRow->val) : '';
                    if ($sourceVal === '') {
                        continue;
                    }
                    foreach ($targets as $targetKey) {
                        DB::table('settings')->updateOrInsert(
                            ['group' => 'general', 'name' => $targetKey],
                            [
                                'val' => $sourceVal,
                                'updated_at' => $now,
                                'created_at' => $now,
                            ]
                        );
                    }
                }
            }
        });

        try {
            Product::clearProductCaches();
            ProductCategory::clearCategoryCaches();
            Post::clearPostCaches();
            Config::clearBrandCaches();
        } catch (\Throwable $e) {
            // Safe fallback if cache store unavailable during CLI migration
        }
    }

    public function down(): void
    {
        // Non-destructive rollback to preserve CMS SEO & contact data.
    }
};
