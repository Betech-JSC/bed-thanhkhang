<?php

use App\Models\Config;
use App\Models\Policy\Policy;
use App\Models\Post\Post;
use App\Models\Post\PostCategory;
use App\Models\Product\Product;
use App\Models\Product\ProductCategory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use JamstackVietnam\Slider\Models\Slider;

return new class extends Migration
{
    private const ZALO_OA_URL = 'https://zalo.me/42371340851284318';
    private const TAX_CODE = '0107621881';

    public function up(): void
    {
        $now = now();

        $this->syncSettings($now);
        $this->syncSliders($now);
        $this->syncProducts($now);
        $this->syncProductTranslations();
        $this->syncProductCategoryTranslations();
        $this->syncPostTranslations();
        $this->syncMetaPages();
        $this->clearAllCaches();
    }

    public function down(): void
    {
        // Non-destructive rollback to protect CMS-managed content and live catalog data.
    }

    protected function upsertSetting(string $group, string $name, string $value, $now): void
    {
        $existing = DB::table('settings')
            ->where('group', $group)
            ->where('name', $name)
            ->first();

        if ($existing) {
            DB::table('settings')
                ->where('id', $existing->id)
                ->update([
                    'val' => $value,
                    'updated_at' => $now,
                ]);
        } else {
            DB::table('settings')->insert([
                'group' => $group,
                'name' => $name,
                'val' => $value,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    protected function syncSettings($now): void
    {
        if (!Schema::hasTable('settings')) {
            return;
        }

        $settings = [
            'general_zalo' => self::ZALO_OA_URL,
            'zalo' => self::ZALO_OA_URL,
            'social_zalo' => self::ZALO_OA_URL,
            'tax_code' => self::TAX_CODE,
            'general_tax_code' => self::TAX_CODE,
            'product_detail_brand' => 'Hàng nhập khẩu chính hãng',
            'product_detail_brand_en' => 'Genuine Imported Products',
            'product_detail_origin' => 'Hàng nhập khẩu chính hãng',
            'product_detail_origin_en' => 'Genuine Imported',
        ];

        foreach ($settings as $name => $value) {
            $this->upsertSetting('general', $name, $value, $now);
        }

        // Scrub any remaining stale Zalo links, Universal references, or Tecsat in display text settings
        // Never mutate URL/social/contact link settings via cleanTecsat().
        $rows = DB::table('settings')->get(['id', 'name', 'val']);
        foreach ($rows as $row) {
            if (!is_string($row->val) || $row->val === '') {
                continue;
            }
            $name = (string) $row->name;
            $isEn = str_ends_with($name, '_en');
            $isUrlOrSocialSetting = (bool) preg_match(
                '/(facebook|youtube|tiktok|linkedin|instagram|zalo|map|url|link|email)/i',
                $name
            ) || (bool) preg_match('#^(https?://|mailto:|tel:)#i', trim($row->val));

            $updated = $this->replaceStaleZaloUrl($row->val);
            if (!$isUrlOrSocialSetting) {
                $updated = $this->cleanUniversalText($updated, $isEn);
                $updated = $this->cleanTecsat($updated);
            }

            if ($updated !== $row->val) {
                DB::table('settings')
                    ->where('id', $row->id)
                    ->update([
                        'val' => $updated,
                        'updated_at' => $now,
                    ]);
            }
        }
    }

    protected function syncSliders($now): void
    {
        if (!Schema::hasTable('sliders') || !Schema::hasTable('slider_translations')) {
            return;
        }

        // 1. Update BANNER_GLOBAL_CTA Zalo links (both VI and EN)
        $globalCtaIds = DB::table('sliders')
            ->where('position_display', 'BANNER_GLOBAL_CTA')
            ->pluck('id');

        if ($globalCtaIds->isNotEmpty() && Schema::hasColumn('slider_translations', 'secondary_cta_link')) {
            DB::table('slider_translations')
                ->whereIn('slider_id', $globalCtaIds)
                ->update([
                    'secondary_cta_link' => self::ZALO_OA_URL,
                ]);
        }

        // 2. Clean all slider_translations rows (stale Zalo URLs, Universal Chains, Tecsat)
        $candidateCols = [
            'title',
            'subtitle',
            'description',
            'primary_cta_link',
            'secondary_cta_link',
            'link',
            'image',
            'image_mobile',
        ];
        $cols = array_values(array_filter(
            $candidateCols,
            static fn (string $c): bool => Schema::hasColumn('slider_translations', $c)
        ));

        if (empty($cols)) {
            return;
        }

        $selectCols = array_merge(['id', 'locale'], $cols);
        $rows = DB::table('slider_translations')->get($selectCols);

        foreach ($rows as $row) {
            $isEn = strtolower((string) ($row->locale ?? 'vi')) === 'en';
            $updates = [];

            foreach ($cols as $col) {
                $orig = $row->{$col};
                if (!is_string($orig) || $orig === '') {
                    continue;
                }

                if ($col === 'image' || $col === 'image_mobile') {
                    $cleaned = $this->cleanJsonPayload($orig, $isEn);
                } elseif (in_array($col, ['primary_cta_link', 'secondary_cta_link', 'link'], true)) {
                    $cleaned = $this->replaceStaleZaloUrl($orig);
                } else {
                    $cleaned = $this->cleanSliderText($orig, $isEn);
                }

                if ($cleaned !== $orig) {
                    $updates[$col] = $cleaned;
                }
            }

            if (!empty($updates)) {
                DB::table('slider_translations')->where('id', $row->id)->update($updates);
            }
        }
    }

    protected function syncProducts($now): void
    {
        if (!Schema::hasTable('products')) {
            return;
        }

        $hasMaterial = Schema::hasColumn('products', 'material');
        $hasPdpMeta = Schema::hasColumn('products', 'pdp_metadata');
        if (!$hasMaterial && !$hasPdpMeta) {
            return;
        }

        $selectCols = ['id'];
        if ($hasMaterial) {
            $selectCols[] = 'material';
        }
        if ($hasPdpMeta) {
            $selectCols[] = 'pdp_metadata';
        }

        $rows = DB::table('products')->get($selectCols);
        foreach ($rows as $row) {
            $updates = [];

            if ($hasMaterial && is_string($row->material) && $row->material !== '') {
                $cleanedMaterial = $this->cleanProductMaterial($row->material);
                if ($cleanedMaterial !== $row->material) {
                    $updates['material'] = $cleanedMaterial;
                }
            }

            if ($hasPdpMeta && is_string($row->pdp_metadata) && $row->pdp_metadata !== '') {
                $cleanedMeta = $this->cleanJsonPayload($row->pdp_metadata, false);
                if ($cleanedMeta !== $row->pdp_metadata) {
                    $updates['pdp_metadata'] = $cleanedMeta;
                }
            }

            if (!empty($updates)) {
                if (Schema::hasColumn('products', 'updated_at')) {
                    $updates['updated_at'] = $now;
                }
                DB::table('products')->where('id', $row->id)->update($updates);
            }
        }
    }

    protected function syncProductTranslations(): void
    {
        if (!Schema::hasTable('product_translations')) {
            return;
        }

        $candidateCols = [
            'title',
            'description',
            'content',
            'seo_meta_title',
            'seo_meta_description',
            'seo_meta_keywords',
        ];
        $cols = array_values(array_filter(
            $candidateCols,
            static fn (string $c): bool => Schema::hasColumn('product_translations', $c)
        ));

        if (empty($cols)) {
            return;
        }

        $rows = DB::table('product_translations')->get(array_merge(['id', 'locale'], $cols));
        foreach ($rows as $row) {
            $isEn = strtolower((string) ($row->locale ?? 'vi')) === 'en';
            $updates = [];

            foreach ($cols as $col) {
                $orig = $row->{$col};
                if (!is_string($orig) || $orig === '') {
                    continue;
                }

                $cleaned = $this->cleanUniversalText($orig, $isEn);
                $cleaned = $this->cleanTecsat($cleaned);

                if ($cleaned !== $orig) {
                    $updates[$col] = $cleaned;
                }
            }

            if (!empty($updates)) {
                DB::table('product_translations')->where('id', $row->id)->update($updates);
            }
        }
    }

    protected function syncProductCategoryTranslations(): void
    {
        if (!Schema::hasTable('product_category_translations')) {
            return;
        }

        $candidateCols = [
            'title',
            'slug',
            'description',
            'seo_meta_title',
            'seo_meta_description',
            'seo_meta_keywords',
        ];
        $cols = array_values(array_filter(
            $candidateCols,
            static fn (string $c): bool => Schema::hasColumn('product_category_translations', $c)
        ));

        if (empty($cols)) {
            return;
        }

        $enEscalatorDesc = 'Complete inventory of genuine imported escalator step chains, passenger conveyor chains, main drive chains, and handrail drive chains.';

        $rows = DB::table('product_category_translations')->get(array_merge(['id', 'locale'], $cols));
        foreach ($rows as $row) {
            $isEn = strtolower((string) ($row->locale ?? 'vi')) === 'en';
            $slug = (string) ($row->slug ?? '');
            $updates = [];

            // Fix legacy EN escalator-spare-parts row (had Universal Chains & Vietnamese seo_meta_description)
            if ($isEn && $slug === 'escalator-spare-parts') {
                if (
                    in_array('description', $cols, true)
                    && is_string($row->description)
                    && stripos($row->description, 'universal') !== false
                ) {
                    $updates['description'] = $enEscalatorDesc;
                }
                if (
                    in_array('seo_meta_description', $cols, true)
                    && is_string($row->seo_meta_description)
                    && (
                        stripos($row->seo_meta_description, 'universal') !== false
                        || stripos($row->seo_meta_description, 'Tổng kho') !== false
                    )
                ) {
                    $updates['seo_meta_description'] = $enEscalatorDesc;
                }
            }

            foreach ($cols as $col) {
                if ($col === 'slug' || array_key_exists($col, $updates)) {
                    continue;
                }
                $orig = $row->{$col};
                if (!is_string($orig) || $orig === '') {
                    continue;
                }

                $cleaned = $this->cleanUniversalText($orig, $isEn);
                $cleaned = $this->cleanTecsat($cleaned);

                if ($cleaned !== $orig) {
                    $updates[$col] = $cleaned;
                }
            }

            if (!empty($updates)) {
                DB::table('product_category_translations')->where('id', $row->id)->update($updates);
            }
        }
    }

    protected function syncPostTranslations(): void
    {
        if (!Schema::hasTable('post_translations')) {
            return;
        }

        $candidateCols = [
            'title',
            'slug',
            'description',
            'content',
            'seo_meta_title',
            'seo_slug',
            'seo_meta_description',
            'seo_meta_keywords',
        ];
        $cols = array_values(array_filter(
            $candidateCols,
            static fn (string $c): bool => Schema::hasColumn('post_translations', $c)
        ));

        if (empty($cols)) {
            return;
        }

        $docTargets = [
            'vi' => [
                'title' => 'Catalogue tổng hợp Xích thang cuốn nhập khẩu chính hãng (Bậc thang thương mại & công cộng)',
                'slug' => 'catalogue-tong-hop-xich-thang-cuon-nhap-khau-chinh-hang-bac-thang-thuong-mai-cong-cong',
                'description' => 'Tổng hợp thông số tải trọng, bước xích và bản vẽ kỹ thuật xích thang cuốn nhập khẩu chính hãng.',
                'content' => '<p>Tổng hợp thông số tải trọng, bước xích và bản vẽ kỹ thuật xích thang cuốn nhập khẩu chính hãng.</p>',
                'seo_meta_title' => 'Catalogue tổng hợp Xích thang cuốn nhập khẩu chính hãng (Bậc thang thương mại & công cộng)',
                'seo_slug' => 'catalogue-tong-hop-xich-thang-cuon-nhap-khau-chinh-hang-bac-thang-thuong-mai-cong-cong',
                'seo_meta_description' => 'Tổng hợp thông số tải trọng, bước xích và bản vẽ kỹ thuật xích thang cuốn nhập khẩu chính hãng.',
            ],
            'en' => [
                'title' => 'Genuine Imported Escalator Step Chain General Catalogue (Commercial & Public Duty)',
                'slug' => 'genuine-imported-escalator-step-chain-general-catalogue-commercial-public-duty',
                'description' => 'Technical specifications, breaking loads, and engineering drawings for genuine imported escalator step chains.',
                'content' => '<p>Technical specifications, breaking loads, and engineering drawings for genuine imported escalator step chains.</p>',
                'seo_meta_title' => 'Genuine Imported Escalator Step Chain General Catalogue (Commercial & Public Duty)',
                'seo_slug' => 'genuine-imported-escalator-step-chain-general-catalogue-commercial-public-duty',
                'seo_meta_description' => 'Technical specifications, breaking loads, and engineering drawings for genuine imported escalator step chains.',
            ],
        ];

        $rows = DB::table('post_translations')->get(array_merge(['id', 'locale'], $cols));
        foreach ($rows as $row) {
            $locale = strtolower((string) ($row->locale ?? 'vi'));
            $isEn = $locale === 'en';
            $slug = (string) ($row->slug ?? '');
            $seoSlug = (string) ($row->seo_slug ?? '');
            $title = (string) ($row->title ?? '');

            $isUniversalDoc = stripos($slug, 'universal-chain') !== false
                || stripos($seoSlug, 'universal-chain') !== false
                || stripos($title, 'Universal Chain') !== false;

            $updates = [];

            if ($isUniversalDoc && isset($docTargets[$locale])) {
                foreach ($docTargets[$locale] as $col => $targetVal) {
                    if (in_array($col, $cols, true) && $row->{$col} !== $targetVal) {
                        $updates[$col] = $targetVal;
                    }
                }
            } else {
                foreach ($cols as $col) {
                    $orig = $row->{$col};
                    if (!is_string($orig) || $orig === '') {
                        continue;
                    }

                    if ($col === 'slug' || $col === 'seo_slug') {
                        if (stripos($orig, 'universal') !== false) {
                            $cleanedSlug = preg_replace('/-?universal-chains?-?/iu', '-', $orig);
                            $cleanedSlug = trim((string) preg_replace('/-{2,}/', '-', (string) $cleanedSlug), '-');
                            if ($cleanedSlug !== '' && $cleanedSlug !== $orig) {
                                $updates[$col] = $cleanedSlug;
                            }
                        }
                        continue;
                    }

                    $cleaned = $this->replaceStaleZaloUrl($orig);
                    $cleaned = $this->cleanUniversalText($cleaned, $isEn);
                    $cleaned = $this->cleanTecsat($cleaned);

                    if ($cleaned !== $orig) {
                        $updates[$col] = $cleaned;
                    }
                }
            }

            if (!empty($updates)) {
                DB::table('post_translations')->where('id', $row->id)->update($updates);
            }
        }
    }

    protected function syncMetaPages(): void
    {
        if (!Schema::hasTable('meta_pages')) {
            return;
        }

        $candidateCols = ['seo_meta_title', 'seo_meta_description', 'seo_meta_keywords'];
        $cols = array_values(array_filter(
            $candidateCols,
            static fn (string $c): bool => Schema::hasColumn('meta_pages', $c)
        ));
        if (empty($cols)) {
            return;
        }

        $rows = DB::table('meta_pages')->get(array_merge(['id', 'url'], $cols));
        foreach ($rows as $row) {
            $isEn = str_starts_with((string) ($row->url ?? ''), '/en');
            $updates = [];
            foreach ($cols as $col) {
                $orig = $row->{$col};
                if (!is_string($orig) || $orig === '') {
                    continue;
                }
                $cleaned = $this->cleanUniversalText($orig, $isEn);
                $cleaned = $this->cleanTecsat($cleaned);
                if ($cleaned !== $orig) {
                    $updates[$col] = $cleaned;
                }
            }
            if (!empty($updates)) {
                DB::table('meta_pages')->where('id', $row->id)->update($updates);
            }
        }
    }

    protected function replaceStaleZaloUrl(string $value): string
    {
        if (stripos($value, 'zalo.me/0967732665') === false) {
            return $value;
        }

        return (string) preg_replace(
            '#https?://zalo\.me/0967732665#i',
            self::ZALO_OA_URL,
            $value
        );
    }

    protected function cleanProductMaterial(string $value): string
    {
        if (stripos($value, 'universal') === false && stripos($value, 'tecsat') === false) {
            return $value;
        }

        $cleaned = preg_replace('/\(\s*Universal\s+Chains?\s*\)/iu', '(Hàng nhập khẩu chính hãng)', $value);
        $cleaned = $this->cleanUniversalText((string) $cleaned, false);
        $cleaned = $this->cleanTecsat($cleaned);

        return trim($cleaned);
    }

    protected function cleanSliderText(string $value, bool $isEn): string
    {
        if (stripos($value, 'universal') === false && stripos($value, 'tecsat') === false) {
            return $value;
        }

        $exactMap = [
            'XÍCH TẢI CÔNG NGHIỆP UNIVERSAL CHAINS' => 'XÍCH TẢI CÔNG NGHIỆP NHẬP KHẨU CHÍNH HÃNG',
            'UNIVERSAL CHAINS INDUSTRIAL CONVEYOR CHAINS' => 'GENUINE IMPORTED INDUSTRIAL CONVEYOR CHAINS',
            'UNIVERSAL CHAINS & CONVEYOR SYSTEMS' => 'GENUINE IMPORTED INDUSTRIAL CONVEYOR CHAINS',
            'Xích tải công nghiệp chính hãng Universal Chains' => 'Xích tải công nghiệp nhập khẩu chính hãng',
            'Xích tải công nghiệp Universal Chains' => 'Xích tải công nghiệp nhập khẩu chính hãng',
            'Genuine Universal Chains industrial conveyor chains' => 'Genuine imported industrial conveyor chains',
            'Universal Chains and Conveyor Systems' => 'Genuine Imported Industrial Chains and Conveyor Systems',
            'Universal Chains industrial chains' => 'Genuine imported industrial chains',
        ];

        $cleaned = str_ireplace(array_keys($exactMap), array_values($exactMap), $value);
        $cleaned = $this->cleanUniversalText($cleaned, $isEn);
        $cleaned = $this->cleanTecsat($cleaned);

        return trim($cleaned);
    }

    protected function cleanUniversalText(string $value, bool $isEn): string
    {
        if (stripos($value, 'universal') === false) {
            return $value;
        }

        $cleaned = $value;

        // English specific patterns
        $cleaned = (string) preg_replace('/Universal\s+Chains?\s+industrial\s+component/iu', 'Genuine imported industrial component', $cleaned);
        $cleaned = (string) preg_replace('/from\s+Universal\s+Chains?\b/iu', 'with genuine imported quality', $cleaned);
        $cleaned = (string) preg_replace('/certified\s+Universal\s+Chains?\b/iu', 'certified genuine imported chains', $cleaned);
        $cleaned = (string) preg_replace('/for\s+Universal\s+Chains?\s+escalator\s+step\s+chains/iu', 'for genuine imported escalator step chains', $cleaned);
        $cleaned = (string) preg_replace('/Genuine\s+Universal\s+Chains?\b/iu', 'Genuine imported', $cleaned);

        // Vietnamese specific patterns (including missing-space typos like "mã xíchUniversal Chains" / "chính hãngUniversal Chains")
        $cleaned = (string) preg_replace('/mã\s+xích\s*Universal\s+Chains?/iu', 'mã xích nhập khẩu chính hãng', $cleaned);
        $cleaned = (string) preg_replace('/của\s+Universal\s+Chains?/iu', 'nhập khẩu chính hãng', $cleaned);
        $cleaned = (string) preg_replace('/chính\s+hãng\s*Universal\s+Chains?/iu', 'nhập khẩu chính hãng', $cleaned);
        $cleaned = (string) preg_replace('/\(\s*Universal\s+Chains?\s*\)/iu', $isEn ? '(Genuine Imported)' : '(Hàng nhập khẩu chính hãng)', $cleaned);

        // Generic fallback for any remaining occurrence
        if (stripos($cleaned, 'universal') !== false) {
            $replacement = $isEn ? 'genuine imported' : 'nhập khẩu chính hãng';
            $cleaned = (string) preg_replace('/Universal\s+Chains?/iu', $replacement, $cleaned);
            $cleaned = (string) preg_replace('/\bUniversal\b/iu', $replacement, $cleaned);
        }

        // Collapse accidental double spaces (preserve newlines/HTML)
        $cleaned = (string) preg_replace('/[ \t]{2,}/', ' ', $cleaned);

        return trim($cleaned);
    }

    protected function cleanTecsat(string $value): string
    {
        if (stripos($value, 'tecsat') === false) {
            return $value;
        }

        $cleaned = preg_replace('/\s*\(\s*THANH\s+KHANG\s+Tecsat\s*\)/iu', '', $value);
        $cleaned = preg_replace('/(Thành\s+Khang)\s+Tecsat/u', '$1', (string) $cleaned);
        $cleaned = preg_replace('/(THÀNH\s+KHANG)\s+TECSAT/u', '$1', (string) $cleaned);
        $cleaned = preg_replace('/(Thanh\s+Khang)\s+Tecsat/iu', '$1', (string) $cleaned);
        $cleaned = preg_replace('/\s*Tecsat\b/iu', '', (string) $cleaned);
        $cleaned = preg_replace('/[ \t]{2,}/', ' ', (string) $cleaned);

        return trim((string) $cleaned);
    }

    protected function cleanJsonPayload(string $jsonString, bool $isEn): string
    {
        $decoded = json_decode($jsonString, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            $cleaned = $this->replaceStaleZaloUrl($jsonString);
            $cleaned = $this->cleanSliderText($cleaned, $isEn);
            return $cleaned;
        }

        $changed = false;
        $cleanedArray = $this->cleanArrayRecursive($decoded, $isEn, $changed);
        if (!$changed) {
            return $jsonString;
        }

        $encoded = json_encode($cleanedArray, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return is_string($encoded) ? $encoded : $jsonString;
    }

    protected function cleanArrayRecursive(array $data, bool $isEn, bool &$changed): array
    {
        foreach ($data as $key => $val) {
            if (is_array($val)) {
                $data[$key] = $this->cleanArrayRecursive($val, $isEn, $changed);
            } elseif (is_string($val) && $val !== '') {
                $itemIsEn = $isEn || (is_string($key) && str_ends_with($key, '_en'));
                $updated = $this->replaceStaleZaloUrl($val);
                $updated = $this->cleanSliderText($updated, $itemIsEn);
                if ($updated !== $val) {
                    $data[$key] = $updated;
                    $changed = true;
                }
            }
        }

        return $data;
    }

    protected function clearAllCaches(): void
    {
        try {
            if (class_exists(Config::class)) {
                Config::clearBrandCaches();
            }
            if (class_exists(ProductCategory::class)) {
                ProductCategory::clearCategoryCaches();
            }
            if (class_exists(Product::class)) {
                Product::clearProductCaches();
            }
            if (class_exists(Post::class)) {
                Post::clearPostCaches();
            }
            if (class_exists(PostCategory::class)) {
                PostCategory::clearPostCategoryCaches();
            }
            if (class_exists(Slider::class)) {
                Slider::clearSliderCaches();
            }
            if (class_exists(Policy::class)) {
                Policy::clearPolicyCaches();
            }
            Cache::flush();
        } catch (\Throwable $e) {
            // Safe fallback if cache store is unavailable during CLI migration
        }
    }
};
