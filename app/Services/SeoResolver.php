<?php

namespace App\Services;

use App\Models\Config;
use App\Models\Product\ProductCategory;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use JamstackVietnam\MetaPage\Models\MetaPage;

class SeoResolver
{
    public const BRAND_VI = 'Thành Khang';
    public const BRAND_EN = 'Thanh Khang';

    /**
     * Strip legacy/duplicate brand suffixes and normalize to " | Thành Khang" (VI) or " | Thanh Khang" (EN).
     */
    public static function normalizeTitle(?string $title, string $locale = 'vi', bool $appendBrand = true): string
    {
        $clean = self::cleanText($title);
        if ($clean === '') {
            return '';
        }

        $isEn = strtolower($locale) === 'en';
        $brand = $isEn ? self::BRAND_EN : self::BRAND_VI;

        // Iteratively strip trailing duplicated brand suffixes (e.g. " - Thành Khang - THANH KHANG Tecsat", " | Industrial Engineering")
        $patterns = [
            '/\s*[-–—|]\s*THANH\s+KHANG\s+Tecsat\s*$/iu',
            '/\s*[-–—|]\s*Industrial\s+Engineering\s*$/iu',
            '/\s*[-–—|]\s*Th[àa]nh\s+Khang(?:\s*[-–—|]\s*Thi[ếe]t\s+b[ịi]\s+c[ôo]ng\s+nghi[ệe]p.*)?\s*$/iu',
            '/\s*[-–—|]\s*Th[àa]nh\s+Khang\s*$/iu',
        ];

        $base = $clean;
        for ($i = 0; $i < 4; $i++) {
            $next = $base;
            foreach ($patterns as $pattern) {
                $replaced = preg_replace($pattern, '', $next);
                if (is_string($replaced) && trim($replaced) !== '') {
                    $next = trim($replaced);
                }
            }
            if ($next === $base) {
                break;
            }
            $base = $next;
        }

        if (!$appendBrand) {
            return $base;
        }

        // Avoid double-appending when the title already starts with the brand name (e.g. Homepage "Thành Khang | ...")
        if (preg_match('/^Th[àa]nh\s+Khang(?:\s*[-–—|:]|\s|$)/iu', $base)) {
            return $base;
        }

        return $base . ' | ' . $brand;
    }

    /**
     * Resolve unique SEO metadata for static pages (never falling back EN -> VI MetaPage or sharing global homepage meta).
     */
    public static function forStaticPage(string $pageKey, string $locale = 'vi', array $overrides = []): array
    {
        $locale = strtolower($locale) === 'en' ? 'en' : 'vi';
        $isEn = $locale === 'en';

        $routeMap = [
            'home' => [
                'vi' => ['/'],
                'en' => ['/en', 'en'],
            ],
            'about' => [
                'vi' => ['/gioi-thieu', 'gioi-thieu'],
                'en' => ['/en/about-us', 'en/about-us'],
            ],
            'products' => [
                'vi' => ['/san-pham', 'san-pham'],
                'en' => ['/en/products', 'en/products'],
            ],
            'documents' => [
                'vi' => ['/tai-lieu', 'tai-lieu'],
                'en' => ['/en/documents', 'en/documents'],
            ],
            'documents_library' => [
                'vi' => ['/tai-lieu/thu-vien', 'tai-lieu/thu-vien'],
                'en' => ['/en/documents/library', 'en/documents/library'],
            ],
            'posts' => [
                'vi' => ['/tin-tuc', 'tin-tuc'],
                'en' => ['/en/posts', 'en/posts'],
            ],
            'contact' => [
                'vi' => ['/lien-he', 'lien-he'],
                'en' => ['/en/contact', 'en/contact'],
            ],
            'process' => [
                'vi' => ['/quy-trinh', 'quy-trinh'],
                'en' => ['/en/process', 'en/process'],
            ],
        ];

        $candidateUrls = $routeMap[$pageKey][$locale] ?? ($isEn ? ['/en'] : ['/']);
        $primaryPath = $candidateUrls[0];

        $metaPage = null;
        try {
            if (Schema::hasTable('meta_pages')) {
                $metaPage = MetaPage::whereIn('url', $candidateUrls)->first();
            }
        } catch (\Throwable $e) {
            $metaPage = null;
        }

        $global = self::getGlobalSettings($locale);
        $defaults = self::staticPageDefaults($pageKey, $locale, $global);

        $isHome = $pageKey === 'home';

        // Homepage may inherit global site SEO settings if MetaPage is empty; other static pages MUST use their own unique defaults
        $rawTitle = self::pickNonEmpty(
            $metaPage?->seo_meta_title,
            $isHome ? ($isEn ? ($global['seo_meta_title_en'] ?? null) : ($global['seo_meta_title'] ?? null)) : null,
            $defaults['title']
        );

        $rawDescription = self::pickNonEmpty(
            $metaPage?->seo_meta_description,
            $isHome ? ($isEn ? ($global['seo_meta_description_en'] ?? null) : ($global['seo_meta_description'] ?? null)) : null,
            $defaults['description']
        );

        $keywords = self::pickNonEmpty(
            $metaPage?->seo_meta_keywords,
            $isHome ? ($isEn ? ($global['seo_meta_keywords_en'] ?? null) : ($global['seo_meta_keywords'] ?? null)) : null
        );

        $robots = self::pickNonEmpty(
            $metaPage?->seo_meta_robots,
            'index, follow'
        );

        $appUrl = self::appUrl();
        $defaultCanonical = $primaryPath === '/' ? $appUrl : $appUrl . '/' . ltrim($primaryPath, '/');
        $canonical = self::pickNonEmpty($metaPage?->seo_canonical, $defaultCanonical);

        $rawImage = $metaPage?->seo_image ?? ($global['seo_image'] ?? null);
        $image = self::resolveImageUrl($rawImage);

        $title = self::normalizeTitle($rawTitle, $locale, true);
        $description = self::cleanText($rawDescription);

        $schemas = null;
        if (!empty($metaPage?->seo_schemas)) {
            $decoded = is_string($metaPage->seo_schemas)
                ? json_decode($metaPage->seo_schemas, true)
                : $metaPage->seo_schemas;
            if (is_array($decoded) && !empty($decoded)) {
                $schemas = $decoded;
            }
        }

        return array_merge([
            'seo_meta_title' => $title,
            'seo_meta_description' => $description,
            'seo_meta_keywords' => $keywords,
            'seo_meta_robots' => $robots,
            'seo_canonical' => $canonical,
            'seo_image' => $image,
            'seo_schemas' => $schemas,
            'title' => $title,
            'description' => $description,
            'keywords' => $keywords,
            'robots' => $robots,
            'canonical' => $canonical,
            'image' => $image,
        ], $overrides);
    }

    /**
     * Resolve unique SEO metadata for a ProductCategory landing page.
     */
    public static function forCategory(ProductCategory $category, ?ProductCategory $parent = null, string $locale = 'vi'): array
    {
        $locale = strtolower($locale) === 'en' ? 'en' : 'vi';
        $isEn = $locale === 'en';

        $trans = method_exists($category, 'translate') ? $category->translate($locale, false) : null;
        $fallbackTrans = (!$trans && method_exists($category, 'translate'))
            ? $category->translate($isEn ? 'vi' : 'en', false)
            : null;

        $catTitle = self::cleanText(self::pickNonEmpty($trans?->title, $fallbackTrans?->title, $category->title));
        $parentTitle = null;
        if ($parent) {
            $parentTrans = method_exists($parent, 'translate') ? $parent->translate($locale, false) : null;
            $parentTitle = self::cleanText(self::pickNonEmpty($parentTrans?->title, $parent->title));
        }

        $defaultTitle = $catTitle;
        if ($parentTitle !== null && $parentTitle !== '' && mb_strtolower($parentTitle) !== mb_strtolower($catTitle)) {
            $defaultTitle = $catTitle . ' – ' . $parentTitle;
        }

        $rawTitle = self::pickNonEmpty($trans?->seo_meta_title, $defaultTitle);
        $baseTitle = self::normalizeTitle($rawTitle, $locale, false);
        if (
            $parentTitle !== null
            && $parentTitle !== ''
            && mb_strtolower($parentTitle) !== mb_strtolower($catTitle)
            && mb_strtolower($baseTitle) === mb_strtolower($catTitle)
        ) {
            $rawTitle = $catTitle . ' – ' . $parentTitle;
        }
        $title = self::normalizeTitle($rawTitle, $locale, true);

        $transDescPlain = self::cleanText($trans?->description);
        $fallbackDesc = $isEn
            ? ($parentTitle
                ? "Genuine {$catTitle} under {$parentTitle} distributed by Thanh Khang. Full technical specifications, CO/CQ documentation, and fast B2B quotation."
                : "Explore genuine {$catTitle} supplied by Thanh Khang with full technical datasheets, CO/CQ certificates, and engineering support.")
            : ($parentTitle
                ? "Danh mục {$catTitle} thuộc {$parentTitle} chính hãng do Thành Khang phân phối. Đầy đủ thông số kỹ thuật, chứng từ CO/CQ và hỗ trợ báo giá B2B."
                : "Khám phá danh mục {$catTitle} chính hãng tại Thành Khang với đầy đủ thông số kỹ thuật, chứng chỉ CO/CQ và hỗ trợ kỹ thuật toàn quốc.");

        $rawDescription = self::pickNonEmpty($trans?->seo_meta_description, $transDescPlain, $fallbackDesc);
        $description = self::truncateDescription(self::cleanText($rawDescription));

        $urls = is_array($category->url) ? $category->url : [];
        $categoryUrl = self::pickNonEmpty(
            $urls[strtoupper($locale)] ?? null,
            url()->current()
        );
        $canonical = self::pickNonEmpty($trans?->seo_canonical, $categoryUrl);
        $robots = self::pickNonEmpty($trans?->seo_meta_robots, 'index, follow');
        $keywords = self::pickNonEmpty($trans?->seo_meta_keywords);

        $catImage = method_exists($category, 'getImageDetail')
            ? ($category->getImageDetail($category->image)['url'] ?? null)
            : null;
        $image = self::resolveImageUrl($trans?->seo_image ?? $catImage);

        $schemas = null;
        if (!empty($trans?->seo_schemas)) {
            $decoded = is_string($trans->seo_schemas)
                ? json_decode($trans->seo_schemas, true)
                : $trans->seo_schemas;
            if (is_array($decoded) && !empty($decoded)) {
                $schemas = $decoded;
            }
        }

        return [
            'seo_meta_title' => $title,
            'seo_meta_description' => $description,
            'seo_meta_keywords' => $keywords,
            'seo_meta_robots' => $robots,
            'seo_canonical' => $canonical,
            'seo_image' => $image,
            'seo_schemas' => $schemas,
            'title' => $title,
            'description' => $description,
            'keywords' => $keywords,
            'robots' => $robots,
            'canonical' => $canonical,
            'image' => $image,
        ];
    }

    /**
     * Resolve SEO metadata for any translatable model without Astrotomic cross-locale property bleed
     * (e.g. EN product with NULL seo_meta_title must use its EN title, NOT VI seo_meta_title).
     */
    public static function forModel(
        $model,
        string $locale = 'vi',
        ?string $fallbackTitle = null,
        ?string $fallbackDescription = null
    ): array {
        $locale = strtolower($locale) === 'en' ? 'en' : 'vi';
        $isEn = $locale === 'en';

        $currentTrans = null;
        if (is_object($model) && method_exists($model, 'translate')) {
            try {
                $currentTrans = $model->translate($locale, false);
            } catch (\Throwable $e) {
                $currentTrans = null;
            }
        }

        $transSeoTitle = self::pickNonEmpty($currentTrans?->seo_meta_title);
        $transTitle = self::pickNonEmpty($currentTrans?->title);

        if ($currentTrans !== null) {
            // Strictly stay in current locale if the translation has either seo_meta_title or title
            $rawTitle = self::pickNonEmpty(
                $transSeoTitle,
                $transTitle,
                $fallbackTitle,
                $model->title ?? null,
                $isEn ? self::BRAND_EN : self::BRAND_VI
            );
        } else {
            $rawTitle = self::pickNonEmpty(
                $model->seo_meta_title ?? null,
                $model->title ?? null,
                $fallbackTitle,
                $isEn ? self::BRAND_EN : self::BRAND_VI
            );
        }

        $title = self::normalizeTitle($rawTitle, $locale, true);

        $transSeoDesc = self::pickNonEmpty($currentTrans?->seo_meta_description);
        $transDesc = self::cleanText($currentTrans?->description ?? null);

        if ($currentTrans !== null) {
            $rawDesc = self::pickNonEmpty(
                $transSeoDesc,
                $transDesc,
                $fallbackDescription,
                self::cleanText($model->description ?? null)
            );
        } else {
            $rawDesc = self::pickNonEmpty(
                $model->seo_meta_description ?? null,
                self::cleanText($model->description ?? null),
                $fallbackDescription
            );
        }

        if ($rawDesc === null || $rawDesc === '') {
            $baseName = self::normalizeTitle($rawTitle, $locale, false);
            $rawDesc = $isEn
                ? "{$baseName} — genuine industrial component distributed by Thanh Khang with full CO/CQ certificates and technical consultation."
                : "{$baseName} — sản phẩm chính hãng do Thành Khang phân phối, đầy đủ chứng từ CO/CQ và hỗ trợ kỹ thuật toàn quốc.";
        }

        $description = self::truncateDescription(self::cleanText($rawDesc));

        $seoSlug = self::pickNonEmpty(
            $currentTrans?->seo_slug,
            $currentTrans?->slug,
            $model->seo_slug ?? null,
            $model->slug ?? null
        );
        $keywords = self::pickNonEmpty($currentTrans?->seo_meta_keywords, $model->seo_meta_keywords ?? null);
        $robots = self::pickNonEmpty($currentTrans?->seo_meta_robots, $model->seo_meta_robots ?? null, 'index, follow');
        $canonical = self::pickNonEmpty($currentTrans?->seo_canonical, $model->seo_canonical ?? null);

        $rawImage = $currentTrans?->seo_image ?? ($model->seo_image ?? null);
        if (empty($rawImage) && is_object($model)) {
            if (method_exists($model, 'getImageDetail') && !empty($model->image)) {
                $rawImage = $model->getImageDetail($model->image)['url'] ?? null;
            } elseif (!empty($model->image_url)) {
                $rawImage = $model->image_url;
            }
        }
        $image = self::resolveImageUrl($rawImage);

        $schemas = $currentTrans?->seo_schemas ?? ($model->seo_schemas ?? null);
        if (is_string($schemas) && trim($schemas) !== '') {
            $decoded = json_decode($schemas, true);
            $schemas = is_array($decoded) ? $decoded : null;
        }

        return [
            'seo_meta_title' => $title,
            'seo_slug' => $seoSlug,
            'seo_meta_description' => $description,
            'seo_meta_keywords' => $keywords,
            'seo_meta_robots' => $robots,
            'seo_canonical' => $canonical,
            'seo_image' => $image,
            'seo_schemas' => $schemas,
            'title' => $title,
            'description' => $description,
            'keywords' => $keywords,
            'robots' => $robots,
            'canonical' => $canonical,
            'image' => $image,
        ];
    }

    protected static function staticPageDefaults(string $pageKey, string $locale, array $global): array
    {
        $isEn = $locale === 'en';
        $phone = self::pickNonEmpty($global['general_phone'] ?? null);
        $email = self::pickNonEmpty($global['general_email'] ?? null);

        $contactTailVi = '';
        if ($phone && $email) {
            $contactTailVi = " qua hotline {$phone} hoặc email {$email}";
        } elseif ($phone) {
            $contactTailVi = " qua hotline {$phone}";
        } elseif ($email) {
            $contactTailVi = " qua email {$email}";
        }

        $contactTailEn = '';
        if ($phone && $email) {
            $contactTailEn = " via hotline {$phone} or email {$email}";
        } elseif ($phone) {
            $contactTailEn = " via hotline {$phone}";
        } elseif ($email) {
            $contactTailEn = " via email {$email}";
        }

        $map = [
            'home' => [
                'vi' => [
                    'title' => 'Thành Khang | Thiết bị công nghiệp & Phụ tùng thang cuốn chính hãng',
                    'description' => 'Công ty TNHH Dịch vụ Kỹ thuật Thành Khang chuyên cung cấp tay vịn thang cuốn Semperit, xích thang cuốn, xích công nghiệp, linh kiện bãi đỗ xe và quạt trần BLDC chính hãng.',
                ],
                'en' => [
                    'title' => 'Thanh Khang | Industrial Equipment & Genuine Escalator Spare Parts',
                    'description' => 'Thanh Khang Technical Services Co., Ltd supplies genuine Semperit escalator handrails, escalator chains, industrial conveyor chains, smart parking parts, and BLDC HVLS fans.',
                ],
            ],
            'about' => [
                'vi' => [
                    'title' => 'Giới thiệu Công ty Kỹ thuật Thành Khang | Thành Khang',
                    'description' => 'Tìm hiểu năng lực cung ứng, sứ mệnh và cam kết chất lượng của Công ty TNHH Dịch vụ Kỹ thuật Thành Khang trong lĩnh vực phụ tùng thang cuốn và truyền động công nghiệp.',
                ],
                'en' => [
                    'title' => 'About Thanh Khang Technical Services | Thanh Khang',
                    'description' => 'Discover the history, engineering capabilities, mission, and quality commitments of Thanh Khang Technical Services in escalator spare parts and industrial drive systems.',
                ],
            ],
            'products' => [
                'vi' => [
                    'title' => 'Danh mục Sản phẩm Linh kiện Thang cuốn & Xích Công nghiệp | Thành Khang',
                    'description' => 'Tra cứu toàn bộ danh mục tay vịn thang cuốn, xích tải bậc thang cuốn, xích bãi đỗ xe thông minh, xích băng tải hành lý, dây chuyền đóng gói và quạt BLDC tại Thành Khang.',
                ],
                'en' => [
                    'title' => 'Escalator Spare Parts & Industrial Chains Product Catalog | Thanh Khang',
                    'description' => 'Browse our complete catalog of escalator handrails, escalator step chains, smart parking chains, baggage conveyor chains, packaging line chains, and BLDC industrial fans.',
                ],
            ],
            'documents' => [
                'vi' => [
                    'title' => 'Tài liệu Kỹ thuật & Catalogue Sản phẩm | Thành Khang',
                    'description' => 'Tải trực tiếp catalogue PDF, bản vẽ kỹ thuật và data sheet thông số cho linh kiện thang cuốn, xích công nghiệp, băng tải hành lý và giải pháp tiết kiệm điện tại Thành Khang.',
                ],
                'en' => [
                    'title' => 'Technical Documents & Product Catalogues | Thanh Khang',
                    'description' => 'Download PDF catalogues, engineering drawings, and technical datasheets for escalator spare parts, industrial chains, baggage conveyors, and energy-saving solutions.',
                ],
            ],
            'documents_library' => [
                'vi' => [
                    'title' => 'Thư viện Tài liệu Kỹ thuật & Data Sheet PDF | Thành Khang',
                    'description' => 'Tìm kiếm và tải xuống bộ tài liệu kỹ thuật PDF, bảng tra kích thước ANSI/DIN, hướng dẫn bảo trì xích thang cuốn và chứng nhận CO/CQ từ Thành Khang.',
                ],
                'en' => [
                    'title' => 'Technical Document & PDF Datasheet Library | Thanh Khang',
                    'description' => 'Search and download technical PDF datasheets, ANSI/DIN chain sizing charts, escalator maintenance guides, and CO/CQ documentation from Thanh Khang.',
                ],
            ],
            'posts' => [
                'vi' => [
                    'title' => 'Tin tức & Kiến thức Kỹ thuật Truyền động Công nghiệp | Thành Khang',
                    'description' => 'Cập nhật bài viết chuyên ngành, hướng dẫn bảo trì xích thang cuốn, tiêu chuẩn xích con lăn ANSI/DIN và giải pháp vận hành bền bỉ từ đội ngũ kỹ sư Thành Khang.',
                ],
                'en' => [
                    'title' => 'News & Industrial Engineering Insights | Thanh Khang',
                    'description' => 'Read technical guides, escalator chain maintenance schedules, ANSI/DIN roller chain standards, and industrial engineering insights from Thanh Khang engineers.',
                ],
            ],
            'contact' => [
                'vi' => [
                    'title' => 'Liên hệ & Yêu cầu Báo giá Kỹ thuật (RFQ) | Thành Khang',
                    'description' => "Liên hệ đội ngũ kỹ sư Thành Khang{$contactTailVi} để được tư vấn chọn mã phụ tùng thang cuốn, xích công nghiệp và nhận báo giá kỹ thuật nhanh chóng.",
                ],
                'en' => [
                    'title' => 'Contact & Technical RFQ Quotation | Thanh Khang',
                    'description' => "Contact Thanh Khang engineers{$contactTailEn} for escalator spare parts, industrial chains, and fast technical RFQ quotations.",
                ],
            ],
            'process' => [
                'vi' => [
                    'title' => 'Quy trình Cung ứng & Hỗ trợ Kỹ thuật | Thành Khang',
                    'description' => 'Quy trình 5 bước cung ứng thiết bị và phụ tùng công nghiệp chuẩn hóa tại Thành Khang: tiếp nhận thông số, đối chiếu OEM, báo giá, kiểm định CO/CQ và bàn giao.',
                ],
                'en' => [
                    'title' => 'Supply Process & Technical Support | Thanh Khang',
                    'description' => 'Explore Thanh Khang\'s 5-step industrial supply workflow from technical intake and OEM matching to quotation, CO/CQ quality inspection, and handover.',
                ],
            ],
        ];

        return $map[$pageKey][$locale] ?? [
            'title' => $isEn ? self::BRAND_EN : self::BRAND_VI,
            'description' => '',
        ];
    }

    protected static function getGlobalSettings(string $locale): array
    {
        try {
            if (Schema::hasTable('settings')) {
                return Config::getGeneralSettings($locale);
            }
        } catch (\Throwable $e) {
            return [];
        }

        return [];
    }

    protected static function resolveImageUrl($raw): ?string
    {
        $resolved = Config::resolveMediaSettingUrl($raw);
        if ($resolved === '') {
            return null;
        }
        if (Str::startsWith($resolved, ['http://', 'https://', '/'])) {
            return $resolved;
        }
        return function_exists('static_url') ? (string) static_url($resolved) : '/' . ltrim($resolved, '/');
    }

    protected static function appUrl(): string
    {
        return rtrim((string) (config('app.url') ?: request()?->getSchemeAndHttpHost() ?: ''), '/');
    }

    protected static function pickNonEmpty(...$values): ?string
    {
        foreach ($values as $value) {
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }
        return null;
    }

    public static function cleanText(?string $raw): string
    {
        if ($raw === null || $raw === '') {
            return '';
        }
        $decoded = html_entity_decode(strip_tags($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $decoded = str_replace("\u{00A0}", ' ', $decoded);
        return trim((string) preg_replace('/\s+/', ' ', $decoded));
    }

    protected static function truncateDescription(string $text, int $maxLength = 165): string
    {
        if ($text === '' || mb_strlen($text) <= $maxLength) {
            return $text;
        }
        $cut = mb_substr($text, 0, $maxLength - 1);
        $lastSpace = mb_strrpos($cut, ' ');
        if ($lastSpace !== false && $lastSpace > 100) {
            $cut = mb_substr($cut, 0, $lastSpace);
        }
        return rtrim($cut, " ,.;:-–—") . '…';
    }
}
