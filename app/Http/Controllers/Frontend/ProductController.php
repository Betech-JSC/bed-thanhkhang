<?php

namespace App\Http\Controllers\Frontend;

use App\Models\Config;
use App\Models\Post\Post;
use App\Models\Product\Product;
use App\Models\Product\ProductCategory;
use App\Services\AnalyticsTracker;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Routing\Controller;
use JamstackVietnam\MetaPage\Models\MetaPage;
use JamstackVietnam\Slider\Models\Slider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ProductController extends Controller
{
    protected function normalizeLocalAssetUrl(?string $url): ?string
    {
        if (!is_string($url) || trim($url) === '') {
            return null;
        }
        $url = trim($url);
        if (function_exists('prefer_local_webp')) {
            return prefer_local_webp($url);
        }
        if (str_starts_with($url, '/')) {
            return $url;
        }
        $parsedPath = parse_url($url, PHP_URL_PATH);
        if (
            is_string($parsedPath) &&
            (str_starts_with($parsedPath, '/assets/') ||
                str_starts_with($parsedPath, '/images/') ||
                str_starts_with($parsedPath, '/static/'))
        ) {
            $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
            $reqHost = request()?->getHost();
            $urlHost = parse_url($url, PHP_URL_HOST);
            if (in_array($urlHost, array_filter([$appHost, $reqHost, 'localhost', '127.0.0.1']), true)) {
                return $parsedPath;
            }
        }
        if (str_starts_with($url, 'assets/') || str_starts_with($url, 'images/') || str_starts_with($url, 'static/')) {
            return '/' . $url;
        }
        return $url;
    }

    protected function sanitizeBannerLink($value): ?string
    {
        if (!is_string($value)) {
            return null;
        }
        $trimmed = trim($value);
        if ($trimmed === '' || $trimmed === '#') {
            return null;
        }
        return $trimmed;
    }

    protected function normalizeSliderBanner($rawBanner): ?array
    {
        if ($rawBanner instanceof \Illuminate\Support\Collection) {
            $rawBanner = $rawBanner->first();
        } elseif (is_array($rawBanner) && array_is_list($rawBanner)) {
            $rawBanner = $rawBanner[0] ?? null;
        }

        if (!is_array($rawBanner) || empty($rawBanner)) {
            return null;
        }

        $img = is_array($rawBanner['image'] ?? null) ? $rawBanner['image'] : [];
        $imgMobile = is_array($rawBanner['image_mobile'] ?? null) ? $rawBanner['image_mobile'] : [];
        $fallbackAlt = trim((string) preg_replace(
            '/\s+/',
            ' ',
            str_replace("\u{00A0}", ' ', html_entity_decode(strip_tags((string) ($rawBanner['title'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'))
        ));
        $desktopUrl = $this->normalizeLocalAssetUrl($img['url'] ?? null);
        $mobileUrl = $this->normalizeLocalAssetUrl($imgMobile['url'] ?? null) ?? $desktopUrl;
        $link = $this->sanitizeBannerLink($rawBanner['link'] ?? null);
        $primaryCtaLink = $this->sanitizeBannerLink($rawBanner['primary_cta_link'] ?? null) ?? $link;
        $secondaryCtaLink = $this->sanitizeBannerLink($rawBanner['secondary_cta_link'] ?? null);

        return [
            'id' => $rawBanner['id'] ?? null,
            'subtitle' => $rawBanner['subtitle'] ?? null,
            'title' => $rawBanner['title'] ?? '',
            'description' => $rawBanner['description'] ?? null,
            'primary_cta_text' => $rawBanner['primary_cta_text'] ?? null,
            'primary_cta_link' => $primaryCtaLink,
            'secondary_cta_text' => $rawBanner['secondary_cta_text'] ?? null,
            'secondary_cta_link' => $secondaryCtaLink,
            'link' => $link,
            'target' => $rawBanner['target'] ?? null,
            'is_video' => (bool) ($rawBanner['is_video'] ?? false),
            'position_display' => $rawBanner['position_display'] ?? null,
            'custom_fields' => $rawBanner['custom_fields'] ?? null,
            'image' => [
                'url' => $desktopUrl,
                'alt' => $img['alt'] ?? $fallbackAlt,
            ],
            'image_mobile' => [
                'url' => $mobileUrl,
                'alt' => $imgMobile['alt'] ?? ($img['alt'] ?? $fallbackAlt),
            ],
        ];
    }

    protected function slimCategoryRef($cat): ?array
    {
        if ($cat instanceof \Illuminate\Database\Eloquent\Model) {
            $cat = $cat->toArray();
        }
        if (!is_array($cat) || empty($cat)) {
            return null;
        }

        return [
            'id' => $cat['id'] ?? null,
            'parent_id' => $cat['parent_id'] ?? null,
            'slug' => $cat['slug'] ?? ($cat['seo_slug'] ?? null),
            'title' => $cat['title'] ?? ($cat['name'] ?? null),
            'default_parent' => $this->slimCategoryRef($cat['default_parent'] ?? null),
        ];
    }

    protected function slimCatalogProduct(array $product): array
    {
        if (array_key_exists('category', $product)) {
            $product['category'] = $this->slimCategoryRef($product['category']);
        }

        if (isset($product['categories']) && is_iterable($product['categories'])) {
            $slimmed = [];
            foreach ($product['categories'] as $cat) {
                $ref = $this->slimCategoryRef($cat);
                if ($ref !== null) {
                    $slimmed[] = $ref;
                }
            }
            $product['categories'] = $slimmed;
        }

        return $product;
    }

    protected function getCachedCatalogData(string $locale): array
    {
        return Cache::remember('products_index_' . $locale, 3600, function () use ($locale) {
            $products = Product::query()
                ->active()
                ->with('categories')
                ->ordered()
                ->get()
                ->map(fn($item) => $item->transformCard($locale))
                ->values()
                ->all();

            $heroBanner = null;
            try {
                if (Schema::hasTable('sliders')) {
                    $heroBanner = $this->normalizeSliderBanner(Slider::getByPosition('BANNER_PRODUCT_HERO'));
                }
            } catch (\Throwable $e) {
                $heroBanner = null;
            }

            return [
                'products' => $products,
                'heroBanner' => $heroBanner,
            ];
        });
    }

    protected function expandCategoryIds(array $seedIds): array
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $seedIds), static fn(int $id): bool => $id > 0)));
        if (empty($cleanIds) || !Schema::hasTable('product_categories')) {
            return $cleanIds;
        }

        $childrenByParent = [];
        foreach (ProductCategory::query()->active()->get(['id', 'parent_id']) as $row) {
            $pId = (int) ($row->parent_id ?? 0);
            $childrenByParent[$pId][] = (int) $row->id;
        }

        $visited = array_fill_keys($cleanIds, true);
        $queue = $cleanIds;
        while (!empty($queue)) {
            $curr = array_shift($queue);
            foreach ($childrenByParent[$curr] ?? [] as $childId) {
                if (!isset($visited[$childId])) {
                    $visited[$childId] = true;
                    $cleanIds[] = $childId;
                    $queue[] = $childId;
                }
            }
        }

        return $cleanIds;
    }

    protected function buildServerPaginatedCatalog(
        Request $request,
        array $allProducts,
        ?ProductCategory $activeCategory,
        string $locale
    ): array {
        $searchKeyword = trim((string) (
            $request->query('search')
            ?? $request->query('keyword')
            ?? $request->query('q')
            ?? ''
        ));
        $searchMatchedIds = $searchKeyword !== ''
            ? app(\App\Services\ProductSearchService::class)->matchingIds($searchKeyword, $locale)
            : null;

        $categoriesParam = trim((string) $request->query('categories', ''));
        $legacyCategoryParam = trim((string) $request->query('category', ''));
        $legacySubcategoryParam = trim((string) $request->query('subcategory', ''));
        $hasExplicitCategoryFilter = false;
        $allowedCategoryIds = [];

        if ($activeCategory instanceof ProductCategory) {
            $hasExplicitCategoryFilter = true;
            $allowedCategoryIds = $this->expandCategoryIds([(int) $activeCategory->id]);
        } elseif ($categoriesParam !== '') {
            $hasExplicitCategoryFilter = true;
            $tokens = array_values(array_filter(array_map('trim', explode(',', $categoriesParam))));
            $seedIds = [];
            foreach ($tokens as $token) {
                if (is_numeric($token)) {
                    $seedIds[] = (int) $token;
                } else {
                    $cat = ProductCategory::findActiveBySlug($token, $locale);
                    if ($cat instanceof ProductCategory) {
                        $seedIds[] = (int) $cat->id;
                    }
                }
            }
            $allowedCategoryIds = $this->expandCategoryIds($seedIds);
        } elseif (
            $legacySubcategoryParam !== ''
            || ($legacyCategoryParam !== '' && strtolower($legacyCategoryParam) !== 'all')
        ) {
            $hasExplicitCategoryFilter = true;
            $rawTokens = $legacySubcategoryParam !== '' ? [$legacySubcategoryParam] : explode(',', $legacyCategoryParam);
            $seedIds = [];
            foreach (array_values(array_filter(array_map('trim', $rawTokens))) as $token) {
                if (is_numeric($token)) {
                    $seedIds[] = (int) $token;
                } else {
                    $cat = ProductCategory::findActiveBySlug($token, $locale);
                    if ($cat instanceof ProductCategory) {
                        $seedIds[] = (int) $cat->id;
                    }
                }
            }
            $allowedCategoryIds = $this->expandCategoryIds($seedIds);
        }

        $allowedCategoryLookup = $hasExplicitCategoryFilter
            ? array_fill_keys($allowedCategoryIds, true)
            : null;

        $rankById = null;
        if (is_array($searchMatchedIds)) {
            $rankById = [];
            foreach (array_values($searchMatchedIds) as $rank => $matchedId) {
                $rankById[(int) $matchedId] = $rank;
            }
        }

        $entries = [];
        foreach ($allProducts as $idx => $item) {
            if (!is_array($item)) {
                continue;
            }
            $productId = (int) ($item['id'] ?? 0);

            if ($rankById !== null && !array_key_exists($productId, $rankById)) {
                continue;
            }

            if ($allowedCategoryLookup !== null) {
                $itemCatIds = is_array($item['category_ids'] ?? null) ? $item['category_ids'] : [];
                $matchedCat = false;
                foreach ($itemCatIds as $cid) {
                    if (isset($allowedCategoryLookup[(int) $cid])) {
                        $matchedCat = true;
                        break;
                    }
                }
                if (!$matchedCat) {
                    continue;
                }
            }

            $entries[] = [
                'item' => $item,
                'idx' => $idx,
                'rank' => $rankById !== null ? $rankById[$productId] : null,
            ];
        }

        $sort = trim((string) $request->query('sort', 'popular'));
        if (!in_array($sort, ['popular', 'newest', 'name_asc', 'name_desc'], true)) {
            $sort = 'popular';
        }

        usort($entries, static function (array $a, array $b) use ($sort, $rankById): int {
            if ($sort === 'newest') {
                return ((int) ($b['item']['id'] ?? 0)) <=> ((int) ($a['item']['id'] ?? 0));
            }
            if ($sort === 'name_asc') {
                return strnatcasecmp((string) ($a['item']['title'] ?? ''), (string) ($b['item']['title'] ?? ''));
            }
            if ($sort === 'name_desc') {
                return strnatcasecmp((string) ($b['item']['title'] ?? ''), (string) ($a['item']['title'] ?? ''));
            }
            if ($rankById !== null) {
                return (($a['rank'] ?? PHP_INT_MAX) <=> ($b['rank'] ?? PHP_INT_MAX)) ?: ($a['idx'] <=> $b['idx']);
            }
            $featCmp = ((int) !empty($b['item']['is_featured'])) <=> ((int) !empty($a['item']['is_featured']));
            return $featCmp !== 0 ? $featCmp : ($a['idx'] <=> $b['idx']);
        });

        $perPage = 9;
        $total = count($entries);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $requestedPage = max(1, (int) $request->query('page', 1));
        $currentPage = $total > 0 ? min($requestedPage, $lastPage) : 1;
        $offset = ($currentPage - 1) * $perPage;
        $paginatedProducts = array_values(array_map(
            static fn(array $entry): array => $entry['item'],
            array_slice($entries, $offset, $perPage)
        ));

        return [
            'products' => $paginatedProducts,
            'pagination' => [
                'current_page' => $currentPage,
                'last_page' => $lastPage,
                'per_page' => $perPage,
                'total' => $total,
                'from' => $total > 0 ? $offset + 1 : 0,
                'to' => $total > 0 ? min($offset + count($paginatedProducts), $total) : 0,
            ],
            'initialSearch' => $searchKeyword,
            'initialSort' => $sort,
            'initialPage' => $currentPage,
            'searchMatchedIds' => $searchMatchedIds,
        ];
    }

    protected function appendPreservedCatalogQuery(string $baseUrl, Request $request): string
    {
        $preserved = [];
        $sort = trim((string) $request->query('sort', ''));
        if (in_array($sort, ['newest', 'name_asc', 'name_desc'], true)) {
            $preserved['sort'] = $sort;
        }
        $page = (int) $request->query('page', 1);
        if ($page > 1) {
            $preserved['page'] = $page;
        }

        if (empty($preserved)) {
            return $baseUrl;
        }

        $separator = str_contains($baseUrl, '?') ? '&' : '?';
        return $baseUrl . $separator . http_build_query($preserved);
    }

    protected function resolveCategoryAlternateUrls(ProductCategory $category): array
    {
        $viUrl = $category->resolveCanonicalUrl('vi', true) ?: url('/san-pham');
        $enUrl = $category->resolveCanonicalUrl('en', true) ?: url('/en/products');

        return [
            'vi' => $viUrl,
            'en' => $enUrl,
        ];
    }

    protected function formatActiveCategoryProp(?ProductCategory $category, string $locale): ?array
    {
        if (!$category instanceof ProductCategory) {
            return null;
        }

        $root = $category->resolveRootCategory();
        $translations = $category->relationLoaded('translations')
            ? $category->translations
            : $category->translations()->get();
        $trans = $translations->firstWhere('locale', $locale);
        $defaultLocale = config('app.locale_default_frontend') ?: config('app.fallback_locale') ?: 'vi';
        $fallbackTrans = $locale !== $defaultLocale ? $translations->firstWhere('locale', $defaultLocale) : null;

        $title = trim((string) ($trans?->title ?: $fallbackTrans?->title ?: $category->title ?: ''));
        $details = $category->transformDetails($locale);

        $categoryFaqs = is_array($details['faqs'] ?? null) ? $details['faqs'] : [];
        $linkedFaqs = $this->resolveCategoryFaqs($category, $locale);
        if (!empty($linkedFaqs)) {
            $seenFaq = [];
            $mergedFaqs = [];
            foreach (array_merge($categoryFaqs, $linkedFaqs) as $faq) {
                $qKey = mb_strtolower(trim((string) ($faq['question'] ?? '')));
                if ($qKey === '' || isset($seenFaq[$qKey])) {
                    continue;
                }
                $seenFaq[$qKey] = true;
                $mergedFaqs[] = $faq;
            }
            $categoryFaqs = $mergedFaqs;
        }

        return [
            'id' => $category->id,
            'parent_id' => (int) ($category->parent_id ?? 0),
            'root_id' => $root->id,
            'root_slug' => $root->resolveSlugForLocale($locale),
            'slug' => $category->resolveSlugForLocale($locale),
            'title' => $title,
            'description' => $details['description'] ?? null,
            'specifications' => is_array($details['specifications'] ?? null) ? $details['specifications'] : [],
            'faqs' => $categoryFaqs,
            'documents' => is_array($details['documents'] ?? null) ? $details['documents'] : [],
            'url' => $category->resolveCanonicalUrl($locale, false),
        ];
    }

    protected function resolveCategoryFaqs(ProductCategory $category, string $locale): array
    {
        try {
            if (
                !Schema::hasTable('posts')
                || !Schema::hasTable('post_translations')
                || !Schema::hasTable('post_product_categories')
            ) {
                return [];
            }

            $categoryIds = [$category->id];
            $curr = $category;
            $guard = 0;
            while ($curr && (int) ($curr->parent_id ?? 0) > 0 && $guard < 6) {
                $parent = $curr->relationLoaded('parent') ? $curr->parent : $curr->parent()->first();
                if (!$parent) {
                    break;
                }
                $categoryIds[] = (int) $parent->id;
                $curr = $parent;
                $guard++;
            }
            $categoryIds = array_values(array_unique($categoryIds));

            $defaultLocale = config('app.locale_default_frontend') ?: config('app.fallback_locale') ?: 'vi';
            $useFallback = (bool) config('app.use_default_locale', true);

            return Post::query()
                ->where('type', Post::TYPE_PRODUCT_FAQ)
                ->where('status', Post::STATUS_ACTIVE)
                ->where(function ($query) {
                    $query->whereNull('published_at')
                        ->orWhere('published_at', '<=', now());
                })
                ->whereHas('faqProductCategories', function ($query) use ($categoryIds) {
                    $query->whereIn('product_categories.id', $categoryIds);
                })
                ->whereHas('translations', function ($query) use ($locale, $defaultLocale, $useFallback) {
                    $query->where('locale', $locale);
                    if ($useFallback && $defaultLocale !== $locale) {
                        $query->orWhere('locale', $defaultLocale);
                    }
                })
                ->orderByPosition()
                ->orderBy('id', 'asc')
                ->with('translations')
                ->get()
                ->map(function (Post $faqPost) use ($locale, $defaultLocale) {
                    $translations = $faqPost->relationLoaded('translations')
                        ? $faqPost->translations
                        : $faqPost->translations()->get();
                    $trans = $translations->firstWhere('locale', $locale);
                    $fallbackTrans = $locale !== $defaultLocale ? $translations->firstWhere('locale', $defaultLocale) : null;

                    $question = trim((string) ($trans?->title ?: $fallbackTrans?->title ?: $faqPost->title ?: ''));
                    $rawAnswer = $trans?->content
                        ?: ($trans?->description
                        ?: ($fallbackTrans?->content
                        ?: ($fallbackTrans?->description
                        ?: ($faqPost->content ?: ($faqPost->description ?: '')))));
                    $cleanAnswer = Post::formatFaqAnswer((string) $rawAnswer);
                    $answer = $cleanAnswer !== '' ? $cleanAnswer : trim((string) $rawAnswer);

                    if ($question === '' || $answer === '') {
                        return null;
                    }

                    return [
                        'id' => $faqPost->id,
                        'question' => $question,
                        'answer' => $answer,
                    ];
                })
                ->filter()
                ->values()
                ->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    protected function resolveCategorySeo(ProductCategory $activeCategory, ?ProductCategory $parentCategory, string $locale): array
    {
        $isEn = $locale === 'en';
        $canonicalUrl = $activeCategory->resolveCanonicalUrl($locale, true)
            ?: url($isEn ? '/en/products' : '/san-pham');
        $alternateUrls = $this->resolveCategoryAlternateUrls($activeCategory);

        $resolved = [];
        if (class_exists(\App\Services\SeoResolver::class) && method_exists(\App\Services\SeoResolver::class, 'forCategory')) {
            $resolved = \App\Services\SeoResolver::forCategory($activeCategory, $parentCategory, $locale);
        }

        $global = [];
        try {
            if (Schema::hasTable('settings')) {
                $global = Config::getGeneralSettings($locale);
            }
        } catch (\Throwable $e) {
            $global = [];
        }

        $translations = $activeCategory->relationLoaded('translations')
            ? $activeCategory->translations
            : $activeCategory->translations()->get();
        $trans = $translations->firstWhere('locale', $locale);
        $defaultLocale = config('app.locale_default_frontend') ?: config('app.fallback_locale') ?: 'vi';
        $fallbackTrans = $locale !== $defaultLocale ? $translations->firstWhere('locale', $defaultLocale) : null;

        $catTitle = trim((string) ($trans?->title ?: $fallbackTrans?->title ?: $activeCategory->title ?: ''));
        $catDesc = trim((string) strip_tags((string) ($trans?->description ?: $fallbackTrans?->description ?: $activeCategory->description ?: '')));

        $brandSuffix = $isEn ? 'Thanh Khang' : 'Thành Khang';
        $title = $resolved['seo_meta_title']
            ?? $resolved['title']
            ?? trim((string) ($trans?->seo_meta_title ?: ($catTitle !== '' ? "{$catTitle} | {$brandSuffix}" : $brandSuffix)));
        $description = $resolved['seo_meta_description']
            ?? $resolved['description']
            ?? trim((string) ($trans?->seo_meta_description ?: ($catDesc !== '' ? $catDesc : ($global['seo_meta_description'] ?? ''))));
        $keywords = trim((string) ($trans?->seo_meta_keywords ?: ($global['seo_meta_keywords'] ?? ''))) ?: null;
        $robots = $resolved['seo_meta_robots']
            ?? (trim((string) ($trans?->seo_meta_robots ?: ($global['seo_meta_robots'] ?? ''))) ?: 'index, follow');
        $canonical = $resolved['seo_canonical'] ?? $canonicalUrl;

        $rawImage = $trans?->seo_image ?? ($activeCategory->image['path'] ?? null) ?? ($global['seo_image'] ?? null);
        $resolvedImage = Config::resolveMediaSettingUrl($rawImage);
        $image = $resolvedImage !== '' ? $this->normalizeLocalAssetUrl($resolvedImage) : null;

        $breadcrumbItems = [
            [
                '@type' => 'ListItem',
                'position' => 1,
                'name' => $isEn ? 'Home' : 'Trang chủ',
                'item' => url($isEn ? '/en' : '/'),
            ],
            [
                '@type' => 'ListItem',
                'position' => 2,
                'name' => $isEn ? 'Products' : 'Sản phẩm',
                'item' => url($isEn ? '/en/products' : '/san-pham'),
            ],
        ];

        $pos = 3;
        if ($parentCategory instanceof ProductCategory && (int) $parentCategory->id !== (int) $activeCategory->id) {
            $parentTrans = ($parentCategory->relationLoaded('translations') ? $parentCategory->translations : $parentCategory->translations()->get())
                ->firstWhere('locale', $locale);
            $parentTitle = trim((string) ($parentTrans?->title ?: $parentCategory->title ?: ''));
            $parentUrl = $parentCategory->resolveCanonicalUrl($locale, true) ?: url($isEn ? '/en/products' : '/san-pham');
            if ($parentTitle !== '') {
                $breadcrumbItems[] = [
                    '@type' => 'ListItem',
                    'position' => $pos++,
                    'name' => $parentTitle,
                    'item' => $parentUrl,
                ];
            }
        }

        if ($catTitle !== '') {
            $breadcrumbItems[] = [
                '@type' => 'ListItem',
                'position' => $pos,
                'name' => $catTitle,
                'item' => $canonical,
            ];
        }

        $schemas = [
            [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => $breadcrumbItems,
            ],
        ];

        if (!empty($trans?->seo_schemas)) {
            $customSchemas = is_string($trans->seo_schemas)
                ? json_decode($trans->seo_schemas, true)
                : $trans->seo_schemas;
            if (is_array($customSchemas) && !empty($customSchemas)) {
                $schemas = array_merge($schemas, $customSchemas);
            }
        }

        return [
            'title' => $title,
            'description' => $description,
            'keywords' => $keywords,
            'image' => $image,
            'robots' => $robots,
            'canonical' => $canonical,
            'seo_meta_title' => $title,
            'seo_meta_description' => $description,
            'seo_meta_keywords' => $keywords,
            'seo_image' => $image,
            'seo_meta_robots' => $robots,
            'seo_canonical' => $canonical,
            'seo_schemas' => $schemas,
            'alternate_urls' => $alternateUrls,
        ];
    }

    protected function renderCategoryCatalog(Request $request, ProductCategory $activeCategory, ?ProductCategory $parentCategory = null)
    {
        $locale = current_locale();
        $data = $this->getCachedCatalogData($locale);
        $allProducts = is_array($data['products'] ?? null)
            ? $data['products']
            : ($data['products'] instanceof \Illuminate\Support\Collection ? $data['products']->values()->all() : []);

        $paginated = $this->buildServerPaginatedCatalog($request, $allProducts, $activeCategory, $locale);
        $searchKeyword = $paginated['initialSearch'];

        $seoData = $this->resolveCategorySeo($activeCategory, $parentCategory, $locale);
        $alternateUrls = $seoData['alternate_urls'] ?? $this->resolveCategoryAlternateUrls($activeCategory);

        if ($searchKeyword !== '') {
            $seoData['robots'] = 'noindex, follow';
            $seoData['seo_meta_robots'] = 'noindex, follow';
        }

        $payload = [
            'products' => $paginated['products'],
            'pagination' => $paginated['pagination'],
            'heroBanner' => $data['heroBanner'] ?? null,
            'seo' => $seoData,
            'alternate_urls' => $alternateUrls,
            'activeCategory' => $this->formatActiveCategoryProp($activeCategory, $locale),
            'activeParentCategory' => $this->formatActiveCategoryProp($parentCategory, $locale),
            'searchMatchedIds' => $paginated['searchMatchedIds'],
            'initialSearch' => $searchKeyword,
            'initialSort' => $paginated['initialSort'],
            'initialPage' => $paginated['initialPage'],
        ];

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return Inertia::render('Product/Index', $payload)
            ->withViewData([
                'seo' => $seoData,
                'alternate_urls' => $alternateUrls,
            ]);
    }

    public function index(Request $request)
    {
        try {
            $locale = current_locale();
            $isEn = $locale === 'en';

            $searchKeyword = trim((string) (
                $request->query('search')
                ?? $request->query('keyword')
                ?? $request->query('q')
                ?? ''
            ));
            $categoriesMultiParam = trim((string) $request->query('categories', ''));
            $categoryParam = trim((string) $request->query('category', ''));
            $subcategoryParam = trim((string) $request->query('subcategory', ''));

            // 1-hop 301 redirect from legacy query-param category/subcategory URLs to canonical static URLs
            if (
                !$request->wantsJson()
                && $searchKeyword === ''
                && $categoriesMultiParam === ''
                && !str_contains($categoryParam, ',')
                && ($subcategoryParam !== '' || ($categoryParam !== '' && strtolower($categoryParam) !== 'all'))
            ) {
                $targetCategory = null;
                if ($subcategoryParam !== '') {
                    $rootHint = ($categoryParam !== '' && strtolower($categoryParam) !== 'all')
                        ? ProductCategory::findActiveBySlug($categoryParam, $locale, null, true)
                        : null;
                    $targetCategory = ProductCategory::findActiveBySlug($subcategoryParam, $locale, $rootHint);
                } elseif ($categoryParam !== '') {
                    $targetCategory = ProductCategory::findActiveBySlug($categoryParam, $locale);
                }

                if ($targetCategory instanceof ProductCategory) {
                    $canonicalUrl = $targetCategory->resolveCanonicalUrl($locale, true);
                    if ($canonicalUrl !== null) {
                        return redirect()->to($this->appendPreservedCatalogQuery($canonicalUrl, $request), 301);
                    }
                }
            }

            $data = $this->getCachedCatalogData($locale);
            $allProducts = is_array($data['products'] ?? null)
                ? $data['products']
                : ($data['products'] instanceof \Illuminate\Support\Collection ? $data['products']->values()->all() : []);
            $paginated = $this->buildServerPaginatedCatalog($request, $allProducts, null, $locale);

            $seoData = $this->resolveCatalogSeo($locale, fn(?string $url): ?string => $this->normalizeLocalAssetUrl($url));
            $canonicalIndexUrl = url($isEn ? '/en/products' : '/san-pham');
            $alternateUrls = [
                'vi' => url('/san-pham'),
                'en' => url('/en/products'),
            ];
            $seoData['canonical'] = $seoData['canonical'] ?: $canonicalIndexUrl;
            $seoData['seo_canonical'] = $seoData['seo_canonical'] ?: $canonicalIndexUrl;
            $seoData['alternate_urls'] = $alternateUrls;

            if ($searchKeyword !== '' || $categoriesMultiParam !== '') {
                $seoData['canonical'] = $canonicalIndexUrl;
                $seoData['seo_canonical'] = $canonicalIndexUrl;
                $seoData['robots'] = 'noindex, follow';
                $seoData['seo_meta_robots'] = 'noindex, follow';
            }

            $payload = [
                'products' => $paginated['products'],
                'pagination' => $paginated['pagination'],
                'heroBanner' => $data['heroBanner'] ?? null,
                'seo' => $seoData,
                'alternate_urls' => $alternateUrls,
                'activeCategory' => null,
                'activeParentCategory' => null,
                'searchMatchedIds' => $paginated['searchMatchedIds'],
                'initialSearch' => $paginated['initialSearch'],
                'initialSort' => $paginated['initialSort'],
                'initialPage' => $paginated['initialPage'],
            ];

            if (request()->wantsJson()) {
                return response()->json($payload);
            }

            return Inertia::render('Product/Index', $payload)
                ->withViewData([
                    'seo' => $seoData,
                    'alternate_urls' => $alternateUrls,
                ]);
        } catch (\Throwable $th) {
            report($th);
            return abort(500);
        }
    }

    public function resolveSlug(Request $request, $slug)
    {
        try {
            $locale = current_locale();
            $cleanSlug = trim(urldecode((string) $slug));

            if ($cleanSlug === '') {
                return abort(404);
            }

            // 1. Numeric ID always delegates to product detail (301 to canonical product slug)
            if (is_numeric($cleanSlug)) {
                return $this->show($request, $slug);
            }

            // 2. Legacy root category aliases -> 1-hop 301 to new canonical static root URL
            if (ProductCategory::isReservedLegacySlug($cleanSlug, $locale) || ProductCategory::isReservedLegacySlug($cleanSlug)) {
                $legacyTarget = ProductCategory::findActiveBySlug($cleanSlug, $locale, null, true)
                    ?: ProductCategory::findActiveBySlug($cleanSlug, $locale);
                if ($legacyTarget instanceof ProductCategory) {
                    $canonicalUrl = $legacyTarget->resolveCanonicalUrl($locale, true);
                    if ($canonicalUrl !== null && !$request->wantsJson()) {
                        return redirect()->to($this->appendPreservedCatalogQuery($canonicalUrl, $request), 301);
                    }
                    if ($canonicalUrl !== null) {
                        return $this->renderCategoryCatalog($request, $legacyTarget, null);
                    }
                }
            }

            // 3. Active root category matching single segment
            $rootCategory = ProductCategory::findActiveBySlug($cleanSlug, $locale, null, true);
            if ($rootCategory instanceof ProductCategory) {
                $canonicalUrl = $rootCategory->resolveCanonicalUrl($locale, true);
                if ($canonicalUrl !== null) {
                    $canonicalPath = trim((string) parse_url($canonicalUrl, PHP_URL_PATH), '/');
                    if ($canonicalPath !== trim($request->path(), '/') && !$request->wantsJson()) {
                        return redirect()->to($this->appendPreservedCatalogQuery($canonicalUrl, $request), 301);
                    }
                }
                return $this->renderCategoryCatalog($request, $rootCategory, null);
            }

            // 4. Active Product matching single segment (preserves all existing PDP URLs)
            $productExists = Product::query()
                ->where('status', Product::STATUS_ACTIVE)
                ->whereSlug($cleanSlug)
                ->exists();
            if ($productExists) {
                return $this->show($request, $slug);
            }

            // 5. Active non-root category visited at 1-segment URL -> 1-hop 301 to canonical 2-segment URL
            $subCategory = ProductCategory::findActiveBySlug($cleanSlug, $locale);
            if ($subCategory instanceof ProductCategory) {
                $canonicalUrl = $subCategory->resolveCanonicalUrl($locale, true);
                if ($canonicalUrl !== null && !$request->wantsJson()) {
                    return redirect()->to($this->appendPreservedCatalogQuery($canonicalUrl, $request), 301);
                }
                $root = $subCategory->resolveRootCategory();
                return $this->renderCategoryCatalog(
                    $request,
                    $subCategory,
                    (int) $root->id !== (int) $subCategory->id ? $root : null
                );
            }

            // 6. Delegate to show() (handles inactive/404 fallback)
            return $this->show($request, $slug);
        } catch (HttpException $e) {
            throw $e;
        } catch (\Throwable $th) {
            report($th);
            return abort(404);
        }
    }

    public function subcategory(Request $request, $category, $subcategory)
    {
        try {
            $locale = current_locale();
            $cleanCategory = trim(urldecode((string) $category));
            $cleanSubcategory = trim(urldecode((string) $subcategory));

            if ($cleanCategory === '' || $cleanSubcategory === '') {
                return abort(404);
            }

            $rootHint = ProductCategory::findActiveBySlug($cleanCategory, $locale, null, true);
            $subCategory = ProductCategory::findActiveBySlug($cleanSubcategory, $locale, $rootHint);

            if (!$subCategory instanceof ProductCategory) {
                return abort(404);
            }

            $canonicalUrl = $subCategory->resolveCanonicalUrl($locale, true);
            if ($canonicalUrl === null) {
                return abort(404);
            }

            $canonicalPath = trim((string) parse_url($canonicalUrl, PHP_URL_PATH), '/');
            if ($canonicalPath !== trim($request->path(), '/') && !$request->wantsJson()) {
                return redirect()->to($this->appendPreservedCatalogQuery($canonicalUrl, $request), 301);
            }

            $root = $subCategory->resolveRootCategory();
            $parentForSeo = (int) $root->id !== (int) $subCategory->id ? $root : null;

            return $this->renderCategoryCatalog($request, $subCategory, $parentForSeo);
        } catch (HttpException $e) {
            throw $e;
        } catch (\Throwable $th) {
            report($th);
            return abort(404);
        }
    }

    protected function resolveCatalogSeo(string $locale, callable $normalizeLocalAssetUrl): array
    {
        $isEn = $locale === 'en';
        $resolverData = [];
        if (class_exists(\App\Services\SeoResolver::class) && method_exists(\App\Services\SeoResolver::class, 'forStaticPage')) {
            $resolverData = \App\Services\SeoResolver::forStaticPage('products', $locale);
        }

        $metaPage = null;
        try {
            if (Schema::hasTable('meta_pages')) {
                $candidateUrls = $isEn
                    ? ['/en/products', 'en/products']
                    : ['/san-pham', 'san-pham'];
                $metaPage = MetaPage::whereIn('url', $candidateUrls)->first();
            }
        } catch (\Throwable $e) {
            $metaPage = null;
        }

        $global = [];
        try {
            if (Schema::hasTable('settings')) {
                $global = Config::getGeneralSettings($locale);
            }
        } catch (\Throwable $e) {
            $global = [];
        }

        $pick = static function (...$values): ?string {
            foreach ($values as $value) {
                if (is_string($value) && trim($value) !== '') {
                    return trim($value);
                }
            }
            return null;
        };

        $title = $pick(
            $resolverData['seo_meta_title'] ?? null,
            $metaPage?->seo_meta_title,
            $isEn ? ($global['seo_meta_title_en'] ?? null) : null,
            $global['seo_meta_title'] ?? null,
            $global['general_site_name'] ?? null
        );
        $description = $pick(
            $resolverData['seo_meta_description'] ?? null,
            $metaPage?->seo_meta_description,
            $isEn ? ($global['seo_meta_description_en'] ?? null) : null,
            $global['seo_meta_description'] ?? null,
            $global['general_description'] ?? null
        );
        $keywords = $pick(
            $metaPage?->seo_meta_keywords,
            $isEn ? ($global['seo_meta_keywords_en'] ?? null) : null,
            $global['seo_meta_keywords'] ?? null
        );
        $robots = $pick($resolverData['seo_meta_robots'] ?? null, $metaPage?->seo_meta_robots, $global['seo_meta_robots'] ?? null);
        $canonical = $pick($resolverData['seo_canonical'] ?? null, $metaPage?->seo_canonical, $global['seo_canonical'] ?? null, url($isEn ? '/en/products' : '/san-pham'));

        $rawImage = $metaPage?->seo_image ?? ($global['seo_image'] ?? null);
        $resolvedImage = Config::resolveMediaSettingUrl($rawImage);
        $image = $resolvedImage !== '' ? $normalizeLocalAssetUrl($resolvedImage) : null;

        $schemas = [
            [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    [
                        '@type' => 'ListItem',
                        'position' => 1,
                        'name' => $isEn ? 'Home' : 'Trang chủ',
                        'item' => url($isEn ? '/en' : '/'),
                    ],
                    [
                        '@type' => 'ListItem',
                        'position' => 2,
                        'name' => $isEn ? 'Products' : 'Sản phẩm',
                        'item' => url($isEn ? '/en/products' : '/san-pham'),
                    ],
                ],
            ],
        ];

        if (!empty($metaPage?->seo_schemas)) {
            $metaSchemas = is_string($metaPage->seo_schemas)
                ? json_decode($metaPage->seo_schemas, true)
                : $metaPage->seo_schemas;
            if (is_array($metaSchemas) && !empty($metaSchemas)) {
                $schemas = $metaSchemas;
            }
        }

        return [
            'title' => $title,
            'description' => $description,
            'keywords' => $keywords,
            'image' => $image,
            'robots' => $robots,
            'canonical' => $canonical,
            'seo_meta_title' => $title,
            'seo_meta_description' => $description,
            'seo_meta_keywords' => $keywords,
            'seo_image' => $image,
            'seo_meta_robots' => $robots,
            'seo_canonical' => $canonical,
            'seo_schemas' => $schemas,
        ];
    }

    protected function resolveProductAlternateUrls(Product $product): array
    {
        $translations = $product->relationLoaded('translations')
            ? $product->translations
            : $product->translations()->get();

        $defaultLocale = config('app.locale_default_frontend') ?: config('app.fallback_locale') ?: 'vi';
        $fallbackTrans = $translations->firstWhere('locale', $defaultLocale);
        $fallbackSlug = trim((string) ($fallbackTrans?->seo_slug ?: $fallbackTrans?->slug ?: $product->seo_slug ?: $product->slug ?: ''));

        $slugFor = static function (string $loc) use ($translations, $fallbackSlug): string {
            $trans = $translations->firstWhere('locale', $loc);
            $s = trim((string) ($trans?->seo_slug ?: $trans?->slug ?: ''));
            return $s !== '' ? $s : $fallbackSlug;
        };

        $viSlug = $slugFor('vi');
        $enSlug = $slugFor('en');

        return [
            'slugs' => [
                'vi' => $viSlug,
                'en' => $enSlug,
            ],
            'urls' => [
                'vi' => $viSlug !== ''
                    ? (Route::has('vi.products.show') ? route('vi.products.show', ['slug' => $viSlug]) : url('/san-pham/' . $viSlug))
                    : url('/san-pham'),
                'en' => $enSlug !== ''
                    ? (Route::has('en.products.show') ? route('en.products.show', ['slug' => $enSlug]) : url('/en/products/' . $enSlug))
                    : url('/en/products'),
            ],
        ];
    }

    public function show(Request $request, $slug)
    {
        try {
            $locale = current_locale();
            $cleanSlug = trim(urldecode((string) $slug));

            if (is_numeric($cleanSlug) && !request()->wantsJson()) {
                $productById = Product::query()
                    ->where('status', Product::STATUS_ACTIVE)
                    ->where('id', (int) $cleanSlug)
                    ->first();

                if ($productById) {
                    $alternateMeta = $this->resolveProductAlternateUrls($productById);
                    $canonicalSlug = $alternateMeta['slugs'][$locale] ?? '';
                    if ($canonicalSlug !== '' && $canonicalSlug !== $cleanSlug) {
                        $canonicalUrl = $alternateMeta['urls'][$locale]
                            ?? url(($locale === 'en' ? '/en/products/' : '/san-pham/') . $canonicalSlug);

                        return redirect()->to($canonicalUrl, 301);
                    }
                }
            }

            $cacheKey = 'product_show_' . $cleanSlug . '_' . $locale;

            $productModel = null;
            $cached = Cache::remember($cacheKey, 3600, function () use ($cleanSlug, $locale, &$productModel) {
                $product = Product::query()
                    ->active()
                    ->whereSlug($cleanSlug)
                    ->first();

                if (!$product && is_numeric($cleanSlug)) {
                    $product = Product::query()
                        ->active()
                        ->where('id', (int) $cleanSlug)
                        ->first();
                }

                if (!$product) {
                    $product = Product::query()
                        ->where('status', Product::STATUS_ACTIVE)
                        ->whereSlug($cleanSlug)
                        ->first();
                }

                if (!$product) {
                    return null;
                }

                $productModel = $product;
                $alternateMeta = $this->resolveProductAlternateUrls($product);

                $details = $product->transformDetails();
                $details['material'] = $product->material ?? null;
                $details['print_technology'] = $product->print_technology ?? null;
                $details['lead_time'] = $product->lead_time ?? null;

                return [
                    'product' => $details,
                    'related_products' => $product->related(['limit' => 8]),
                    'seo' => $product->transformSeo(),
                    'canonical_slug' => $alternateMeta['slugs'][$locale] ?? '',
                    'alternate_urls' => $alternateMeta['urls'],
                ];
            });

            if (!$cached) {
                Cache::forget($cacheKey);
                return abort(404);
            }

            $details = $cached['product'] ?? [];
            $seo = is_array($cached['seo'] ?? null) ? $cached['seo'] : [];
            $canonicalSlug = trim((string) ($cached['canonical_slug'] ?? ''));
            $alternateUrls = is_array($cached['alternate_urls'] ?? null) ? $cached['alternate_urls'] : null;

            if (($alternateUrls === null || $canonicalSlug === '') && !empty($details['id'])) {
                if ($productModel === null) {
                    $productModel = Product::query()->with(['categories', 'translations'])->find((int) $details['id']);
                }
                if ($productModel instanceof Product) {
                    $alternateMeta = $this->resolveProductAlternateUrls($productModel);
                    $canonicalSlug = $alternateMeta['slugs'][$locale] ?? '';
                    $alternateUrls = $alternateMeta['urls'];
                }
            }

            if ($canonicalSlug !== '' && $canonicalSlug !== $cleanSlug && !request()->wantsJson()) {
                $canonicalUrl = $alternateUrls[$locale]
                    ?? (Route::has($locale . '.products.show')
                        ? route($locale . '.products.show', ['slug' => $canonicalSlug])
                        : url(($locale === 'en' ? '/en/products/' : '/san-pham/') . $canonicalSlug));

                return redirect()->to($canonicalUrl, 301);
            }

            if ($alternateUrls !== null) {
                $seo['alternate_urls'] = $alternateUrls;
            }

            $productUrl = url()->current();
            $productImages = [];
            if (!empty($details['images']) && is_iterable($details['images'])) {
                foreach ($details['images'] as $img) {
                    $imgUrl = is_array($img) ? ($img['url'] ?? $img['path'] ?? null) : $img;
                    if ($imgUrl) {
                        $productImages[] = \Illuminate\Support\Str::startsWith($imgUrl, ['http://', 'https://']) ? $imgUrl : url($imgUrl);
                    }
                }
            }
            if (empty($productImages) && !empty($details['image']['url'])) {
                $mainImgUrl = $details['image']['url'];
                $productImages[] = \Illuminate\Support\Str::startsWith($mainImgUrl, ['http://', 'https://']) ? $mainImgUrl : url($mainImgUrl);
            }

            $generalSettings = Schema::hasTable('settings')
                ? Config::getGeneralSettings($locale)
                : [];
            $brandName = trim((string) (
                $generalSettings['general_business_name']
                ?? $generalSettings['general_site_name']
                ?? config('app.name')
                ?? ($locale === 'en' ? 'Thanh Khang' : 'Thành Khang')
            ));

            $rawPrice = $details['price'] ?? null;
            $hasPrice = $rawPrice !== null && is_numeric($rawPrice) && (float) $rawPrice > 0;
            $formattedPrice = null;
            if ($hasPrice) {
                $floatPrice = (float) $rawPrice;
                $formattedPrice = fmod($floatPrice, 1.0) === 0.0
                    ? (string) (int) round($floatPrice)
                    : rtrim(rtrim(number_format($floatPrice, 2, '.', ''), '0'), '.');
            }

            $sku = isset($details['sku']) && is_string($details['sku']) && trim($details['sku']) !== ''
                ? trim($details['sku'])
                : null;

            $rawDesc = $details['description'] ?? $seo['seo_meta_description'] ?? null;
            $cleanDesc = $rawDesc
                ? trim((string) preg_replace(
                    '/\s+/',
                    ' ',
                    str_replace("\u{00A0}", ' ', html_entity_decode(strip_tags((string) $rawDesc), ENT_QUOTES | ENT_HTML5, 'UTF-8'))
                ))
                : '';
            $productSchema = [
                '@context' => 'https://schema.org',
                '@type' => 'Product',
                'name' => $details['title'] ?? null,
                'image' => $productImages,
                'description' => $cleanDesc,
            ];

            if ($brandName !== '') {
                $productSchema['brand'] = [
                    '@type' => 'Brand',
                    'name' => $brandName,
                ];
            }

            if ($sku !== null) {
                $productSchema['sku'] = $sku;
            }

            $showPriceStock = (bool) ($generalSettings['product_show_price_stock'] ?? false);
            $isPreorder = array_key_exists('is_preorder', $details)
                ? (bool) $details['is_preorder']
                : (!((bool) ($details['is_stock'] ?? false))
                    || (isset($details['stock_quantity']) && $details['stock_quantity'] !== null && (int) $details['stock_quantity'] <= 0));

            if ($showPriceStock && $hasPrice && $formattedPrice !== null) {
                $offerSchema = [
                    '@type' => 'Offer',
                    'url' => $productUrl,
                    'priceCurrency' => 'VND',
                    'price' => $formattedPrice,
                    'itemCondition' => 'https://schema.org/NewCondition',
                    'availability' => $isPreorder
                        ? 'https://schema.org/PreOrder'
                        : 'https://schema.org/InStock',
                ];
                if ($brandName !== '') {
                    $offerSchema['seller'] = [
                        '@type' => 'Organization',
                        'name' => $brandName,
                    ];
                }
                $productSchema['offers'] = $offerSchema;
            }

            $isEn = $locale === 'en';
            $breadcrumbSchema = [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    [
                        '@type' => 'ListItem',
                        'position' => 1,
                        'name' => $isEn ? 'Home' : 'Trang chủ',
                        'item' => url($isEn ? '/en' : '/'),
                    ],
                    [
                        '@type' => 'ListItem',
                        'position' => 2,
                        'name' => $isEn ? 'Products' : 'Sản phẩm',
                        'item' => url($isEn ? '/en/products' : '/san-pham'),
                    ],
                    [
                        '@type' => 'ListItem',
                        'position' => 3,
                        'name' => $details['title'] ?? null,
                        'item' => $productUrl,
                    ],
                ],
            ];

            $existingSchemas = $seo['seo_schemas'] ?? [];
            if (is_string($existingSchemas)) {
                $existingSchemas = json_decode($existingSchemas, true) ?: [];
            }
            if (!is_array($existingSchemas)) {
                $existingSchemas = [];
            }

            $seo['seo_schemas'] = array_merge($existingSchemas, [$productSchema, $breadcrumbSchema]);

            if ($productModel === null && !empty($details['id'])) {
                $productModel = Product::query()->with('categories')->find((int) $details['id']);
            }
            if ($productModel instanceof Product) {
                app(AnalyticsTracker::class)->trackProductView($request, $productModel);
            }
            $faqs = $productModel instanceof Product
                ? $this->resolveProductFaqs($productModel, $locale)
                : [];

            $pdpDefaults = Schema::hasTable('settings')
                ? Config::getProductDetailDefaults($locale)
                : [
                    'brand' => null,
                    'origin' => null,
                    'warranty' => null,
                    'condition' => null,
                    'stock_status' => null,
                    'technical_support' => null,
                    'show_price_stock' => false,
                    'preorder_badge_text' => $isEn ? 'Pre-order' : 'Hàng đặt trước',
                ];

            $data = [
                'product' => $details,
                'related_products' => $cached['related_products'] ?? [],
                'faqs' => $faqs,
                'pdpDefaults' => $pdpDefaults,
                'seo' => $seo,
                'alternate_urls' => $alternateUrls,
            ];

            if (request()->wantsJson()) {
                return response()->json($data);
            }

            return Inertia::render('Product/Show', $data)
                ->withViewData([
                    'seo' => $data['seo'] ?? null,
                    'alternate_urls' => $alternateUrls,
                ]);
        } catch (HttpException $e) {
            throw $e;
        } catch (\Throwable $th) {
            report($th);
            return abort(404);
        }
    }

    protected function collectProductCategoryIds(Product $product): array
    {
        $initialIds = [];

        if (!empty($product->category_id) && is_numeric($product->category_id)) {
            $initialIds[] = (int) $product->category_id;
        }

        $categories = $product->relationLoaded('categories')
            ? $product->categories
            : $product->categories()->get(['product_categories.id', 'product_categories.parent_id']);

        foreach ($categories as $cat) {
            if (!empty($cat->id)) {
                $initialIds[] = (int) $cat->id;
            }
            if (!empty($cat->parent_id) && (int) $cat->parent_id > 0) {
                $initialIds[] = (int) $cat->parent_id;
            }
        }

        $allIds = array_values(array_unique(array_filter($initialIds, static fn(int $id): bool => $id > 0)));
        if (empty($allIds) || !Schema::hasTable('product_categories')) {
            return $allIds;
        }

        $parentLookup = ProductCategory::query()
            ->pluck('parent_id', 'id')
            ->all();

        $queue = $allIds;
        $visited = array_fill_keys($allIds, true);

        while (!empty($queue)) {
            $currentId = array_shift($queue);
            $parentId = isset($parentLookup[$currentId]) ? (int) $parentLookup[$currentId] : 0;
            if ($parentId > 0 && !isset($visited[$parentId])) {
                $visited[$parentId] = true;
                $allIds[] = $parentId;
                $queue[] = $parentId;
            }
        }

        return $allIds;
    }

    protected function resolveProductFaqs(Product $product, string $locale): array
    {
        $productOwnFaqs = method_exists($product, 'resolveProductQuestions')
            ? $product->resolveProductQuestions($locale)
            : [];

        $categoryFaqs = [];
        try {
            if (
                Schema::hasTable('posts')
                && Schema::hasTable('post_translations')
                && Schema::hasTable('post_product_categories')
            ) {
                $categoryIds = $this->collectProductCategoryIds($product);
                if (!empty($categoryIds)) {
                    $defaultLocale = config('app.locale_default_frontend') ?: config('app.fallback_locale') ?: 'vi';
                    $useFallback = (bool) config('app.use_default_locale', true);

                    $categoryFaqs = Post::query()
                        ->where('type', Post::TYPE_PRODUCT_FAQ)
                        ->where('status', Post::STATUS_ACTIVE)
                        ->where(function ($query) {
                            $query->whereNull('published_at')
                                ->orWhere('published_at', '<=', now());
                        })
                        ->whereHas('faqProductCategories', function ($query) use ($categoryIds) {
                            $query->whereIn('product_categories.id', $categoryIds);
                        })
                        ->whereHas('translations', function ($query) use ($locale, $defaultLocale, $useFallback) {
                            $query->where('locale', $locale);
                            if ($useFallback && $defaultLocale !== $locale) {
                                $query->orWhere('locale', $defaultLocale);
                            }
                        })
                        ->orderByPosition()
                        ->orderBy('id', 'asc')
                        ->with('translations')
                        ->get()
                        ->map(function (Post $faqPost) use ($locale, $defaultLocale) {
                            $translations = $faqPost->relationLoaded('translations')
                                ? $faqPost->translations
                                : $faqPost->translations()->get();
                            $trans = $translations->firstWhere('locale', $locale);
                            $fallbackTrans = $locale !== $defaultLocale ? $translations->firstWhere('locale', $defaultLocale) : null;

                            $question = trim((string) ($trans?->title ?: $fallbackTrans?->title ?: $faqPost->title ?: ''));
                            $rawAnswer = $trans?->content
                                ?: ($trans?->description
                                ?: ($fallbackTrans?->content
                                ?: ($fallbackTrans?->description
                                ?: ($faqPost->content ?: ($faqPost->description ?: '')))));
                            $cleanAnswer = Post::formatFaqAnswer((string) $rawAnswer);
                            $answer = $cleanAnswer !== '' ? $cleanAnswer : trim((string) $rawAnswer);

                            if ($question === '' || $answer === '') {
                                return null;
                            }

                            return [
                                'id' => $faqPost->id,
                                'question' => $question,
                                'answer' => $answer,
                            ];
                        })
                        ->filter()
                        ->values()
                        ->all();
                }
            }
        } catch (\Throwable $e) {
            $categoryFaqs = [];
        }

        // Merge product-level FAQs ahead of category-level FAQs (deduplicated by question text)
        $seen = [];
        $merged = [];
        foreach (array_merge($productOwnFaqs, $categoryFaqs) as $faq) {
            $qKey = mb_strtolower(trim((string) ($faq['question'] ?? '')));
            if ($qKey === '' || isset($seen[$qKey])) {
                continue;
            }
            $seen[$qKey] = true;
            $merged[] = $faq;
        }

        return $merged;
    }
}
