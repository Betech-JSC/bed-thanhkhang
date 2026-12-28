<?php

namespace App\Http\Controllers\Frontend;

use App\Models\Config;
use App\Models\Post\Post;
use App\Services\SeoResolver;
use Inertia\Inertia;
use Illuminate\Routing\Controller;
use App\Models\Post\PostCategory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use JamstackVietnam\MetaPage\Models\MetaPage;
use JamstackVietnam\Slider\Models\Slider;

class PostController extends Controller
{
    public $model = Post::class;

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

        $sanitizeLink = static function ($value): ?string {
            if (!is_string($value)) {
                return null;
            }
            $trimmed = trim($value);
            return ($trimmed === '' || $trimmed === '#') ? null : $trimmed;
        };

        $img = is_array($rawBanner['image'] ?? null) ? $rawBanner['image'] : [];
        $imgMobile = is_array($rawBanner['image_mobile'] ?? null) ? $rawBanner['image_mobile'] : [];
        $fallbackAlt = trim((string) preg_replace(
            '/\s+/',
            ' ',
            str_replace("\u{00A0}", ' ', html_entity_decode(strip_tags((string) ($rawBanner['title'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'))
        ));
        $desktopUrl = $this->normalizeLocalAssetUrl($img['url'] ?? null);
        $mobileUrl = $this->normalizeLocalAssetUrl($imgMobile['url'] ?? null) ?? $desktopUrl;
        $link = $sanitizeLink($rawBanner['link'] ?? null);

        return [
            'id' => $rawBanner['id'] ?? null,
            'subtitle' => $rawBanner['subtitle'] ?? null,
            'title' => $rawBanner['title'] ?? '',
            'description' => $rawBanner['description'] ?? null,
            'primary_cta_text' => $rawBanner['primary_cta_text'] ?? null,
            'primary_cta_link' => $sanitizeLink($rawBanner['primary_cta_link'] ?? null) ?? $link,
            'secondary_cta_text' => $rawBanner['secondary_cta_text'] ?? null,
            'secondary_cta_link' => $sanitizeLink($rawBanner['secondary_cta_link'] ?? null),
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

    protected function slimPostCard(array $post): array
    {
        $slimCat = static function ($cat): ?array {
            if (!is_array($cat) || empty($cat)) {
                return null;
            }
            return [
                'id' => $cat['id'] ?? null,
                'title' => $cat['title'] ?? null,
                'slug' => $cat['slug'] ?? null,
                'url' => $cat['url'] ?? null,
            ];
        };

        $slimCategories = [];
        if (isset($post['categories']) && is_iterable($post['categories'])) {
            foreach ($post['categories'] as $cat) {
                $mapped = $slimCat(is_array($cat) ? $cat : (array) $cat);
                if ($mapped !== null) {
                    $slimCategories[] = $mapped;
                }
            }
        }

        $img = is_array($post['image'] ?? null) ? $post['image'] : [];
        $image = [
            'url' => $this->normalizeLocalAssetUrl($img['url'] ?? null),
            'alt' => $img['alt'] ?? ($post['title'] ?? ''),
        ];
        if (!empty($img['srcset'])) {
            $image['srcset'] = $img['srcset'];
        }

        $desc = isset($post['description']) && is_string($post['description'])
            ? trim($post['description'])
            : null;

        return [
            'id' => $post['id'] ?? null,
            'title' => $post['title'] ?? '',
            'slug' => $post['slug'] ?? null,
            'published_at' => $post['published_at'] ?? null,
            'description' => $desc,
            'url' => $post['url'] ?? null,
            'is_featured' => (bool) ($post['is_featured'] ?? false),
            'image' => $image,
            'category' => $slimCat(is_array($post['category'] ?? null) ? $post['category'] : null),
            'categories' => $slimCategories,
        ];
    }

    public function index()
    {
        try {
            $locale = current_locale();
            $data = Cache::remember('posts_index_' . $locale, 3600, function () {
                $posts = Post::query()
                    ->active()
                    ->activeCategories()
                    ->wherePosts()
                    ->orderBy('id', 'desc')
                    ->get()
                    ->map(fn($item) => $this->slimPostCard(array_merge(
                        $item->transform(),
                        ['is_featured' => (bool) $item->is_featured]
                    )))
                    ->values()
                    ->all();

                $heroBanner = null;
                try {
                    if (Schema::hasTable('sliders')) {
                        $heroBanner = $this->normalizeSliderBanner(Slider::getByPosition('BANNER_POST_HERO'));
                    }
                } catch (\Throwable $e) {
                    $heroBanner = null;
                }

                return [
                    'posts' => $posts,
                    'courses' => [],
                    'heroBanner' => $heroBanner,
                ];
            });

            $allPosts = is_array($data['posts'] ?? null)
                ? $data['posts']
                : ($data['posts'] instanceof \Illuminate\Support\Collection ? $data['posts']->values()->all() : []);
            $perPage = 6;
            $total = count($allPosts);
            $lastPage = max(1, (int) ceil($total / $perPage));
            $requestedPage = max(1, (int) request()->query('page', 1));
            $currentPage = $total > 0 ? min($requestedPage, $lastPage) : 1;
            $offset = ($currentPage - 1) * $perPage;

            $pagination = [
                'current_page' => $currentPage,
                'last_page' => $lastPage,
                'per_page' => $perPage,
                'total' => $total,
                'from' => $total > 0 ? $offset + 1 : 0,
                'to' => $total > 0 ? min($offset + $perPage, $total) : 0,
            ];

            $seo = $this->resolvePostsSeo($locale);
            $payload = array_merge($data, [
                'pagination' => $pagination,
                'initialPage' => $currentPage,
                'seo' => $seo,
            ]);

            if (request()->wantsJson()) {
                return response()->json($payload);
            }

            return Inertia::render('Posts/Index', $payload)
                ->withViewData(['seo' => $seo]);
        } catch (\Throwable $th) {
            report($th);
            if (request()->wantsJson()) {
                return response()->json(['error' => 'Something went wrong.'], 500);
            }
            return abort(500);
        }
    }

    protected function resolvePostsSeo(string $locale): array
    {
        $seo = SeoResolver::forStaticPage('posts', $locale);

        if (empty($seo['seo_image'])) {
            $global = [];
            try {
                if (Schema::hasTable('settings')) {
                    $global = Config::getGeneralSettings($locale);
                }
            } catch (\Throwable $e) {
                $global = [];
            }

            foreach ([$global['seo_image'] ?? null, $global['general_logo'] ?? null, $global['logo'] ?? null] as $rawCandidate) {
                $resolvedUrl = Config::resolveMediaSettingUrl($rawCandidate);
                if ($resolvedUrl === '') {
                    continue;
                }
                $parsedPath = parse_url($resolvedUrl, PHP_URL_PATH);
                $normalizedPath = is_string($parsedPath) ? '/' . ltrim($parsedPath, '/') : $resolvedUrl;
                if ($normalizedPath === '/storage/images/logo.png' && !file_exists(public_path('storage/images/logo.png'))) {
                    continue;
                }
                $seo['image'] = $resolvedUrl;
                $seo['seo_image'] = $resolvedUrl;
                break;
            }

            if (empty($seo['seo_image'])) {
                if (file_exists(public_path('assets/images/logo/logo-thanhkhang.webp'))) {
                    $seo['image'] = '/assets/images/logo/logo-thanhkhang.webp';
                    $seo['seo_image'] = '/assets/images/logo/logo-thanhkhang.webp';
                } elseif (file_exists(public_path('assets/images/logo/logo-thanhkhang.png'))) {
                    $seo['image'] = '/assets/images/logo/logo-thanhkhang.png';
                    $seo['seo_image'] = '/assets/images/logo/logo-thanhkhang.png';
                }
            }
        }

        return $seo;
    }

    protected function resolvePostAlternateUrls(Post $post): array
    {
        $translations = $post->relationLoaded('translations')
            ? $post->translations
            : $post->translations()->get();

        $defaultLocale = config('app.locale_default_frontend') ?: config('app.fallback_locale') ?: 'vi';
        $fallbackTrans = $translations->firstWhere('locale', $defaultLocale);
        $fallbackSlug = trim((string) ($fallbackTrans?->seo_slug ?: $fallbackTrans?->slug ?: $post->seo_slug ?: $post->slug ?: ''));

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
                    ? (Route::has('vi.posts.show') ? route('vi.posts.show', ['slug' => $viSlug]) : url('/tin-tuc/' . $viSlug))
                    : url('/tin-tuc'),
                'en' => $enSlug !== ''
                    ? (Route::has('en.posts.show') ? route('en.posts.show', ['slug' => $enSlug]) : url('/en/posts/' . $enSlug))
                    : url('/en/posts'),
            ],
        ];
    }

    public function show($slug)
    {
        try {
            $cleanSlug = trim(urldecode((string) $slug));
            $post = $this->model::query()
                ->active()
                ->whereSlug($cleanSlug)
                ->firstOrFail();

            $locale = current_locale();
            $alternateMeta = $this->resolvePostAlternateUrls($post);
            $canonicalSlug = $alternateMeta['slugs'][$locale] ?? '';
            $alternateUrls = $alternateMeta['urls'];

            if ($canonicalSlug !== '' && $canonicalSlug !== $cleanSlug && !request()->wantsJson()) {
                $canonicalUrl = $alternateUrls[$locale]
                    ?? url(($locale === 'en' ? '/en/posts/' : '/tin-tuc/') . $canonicalSlug);

                return redirect()->to($canonicalUrl, 301);
            }

            $post->increment('view_count');

            $data = Cache::remember('post_show_' . $cleanSlug . '_' . $locale, 3600, function () use ($post) {
                $relatedPosts = collect($post->related(['limit' => 3]))
                    ->map(fn($item) => $this->slimPostCard(is_array($item) ? $item : (array) $item))
                    ->values();

                if ($relatedPosts->count() < 3) {
                    $excludeIds = $relatedPosts
                        ->pluck('id')
                        ->push($post->id)
                        ->filter()
                        ->unique()
                        ->values()
                        ->all();

                    $topUpPosts = Post::query()
                        ->active()
                        ->wherePosts()
                        ->whereNotIn('id', $excludeIds)
                        ->orderByDesc('id')
                        ->take(3 - $relatedPosts->count())
                        ->get()
                        ->map(fn($item) => $this->slimPostCard($item->transform()));

                    $relatedPosts = $relatedPosts->concat($topUpPosts)->values();
                }

                $popularPosts = Post::query()
                    ->active()
                    ->wherePosts()
                    ->where('id', '<>', $post->id)
                    ->orderByDesc('view_count')
                    ->orderByDesc('id')
                    ->take(3)
                    ->get()
                    ->map(fn($item) => $this->slimPostCard($item->transform()))
                    ->values();

                return [
                    'post' => $post->transformDetails(),
                    'related_posts' => $relatedPosts->all(),
                    'popular_posts' => $popularPosts->all(),
                    'seo' => $post->transformSeo()
                ];
            });

            if (is_array($data['seo'] ?? null)) {
                $data['seo']['alternate_urls'] = $alternateUrls;
                $data['seo']['seo_schemas'] = $this->buildArticleSchemas(
                    $post,
                    is_array($data['post'] ?? null) ? $data['post'] : [],
                    $data['seo'],
                    $locale
                );
            }
            $data['alternate_urls'] = $alternateUrls;

            if (request()->wantsJson()) {
                return response()->json($data);
            }

            return Inertia::render('Posts/Show', $data)
                ->withViewData([
                    'seo' => $data['seo'],
                    'alternate_urls' => $alternateUrls,
                ]);
        } catch (\Throwable $th) {
            report($th);
            if (request()->wantsJson()) {
                return response()->json(['error' => 'Something went wrong.'], 500);
            }
            abort(404);
        }
    }

    protected function buildArticleSchemas(Post $post, array $postDetails, array $seo, string $locale): array
    {
        $isEn = $locale === 'en';
        $appUrl = rtrim((string) (config('app.url') ?: request()->getSchemeAndHttpHost()), '/');
        $articleUrl = url()->current();

        $global = [];
        try {
            if (Schema::hasTable('settings')) {
                $global = Config::getGeneralSettings($locale);
            }
        } catch (\Throwable $e) {
            $global = [];
        }

        $businessName = trim((string) ($global['general_business_name'] ?? $global['company_name'] ?? ($isEn ? 'Thanh Khang Technical Services Co., Ltd' : 'Công ty TNHH Dịch vụ Kỹ thuật Thành Khang')));
        $rawLogo = $global['general_logo'] ?? $global['logo'] ?? null;
        $logoUrl = Config::resolveMediaSettingUrl($rawLogo);
        if ($logoUrl !== '' && !str_starts_with($logoUrl, 'http://') && !str_starts_with($logoUrl, 'https://')) {
            $logoUrl = $appUrl . '/' . ltrim($logoUrl, '/');
        }

        $coverUrl = $postDetails['image']['url'] ?? $seo['seo_image'] ?? null;
        if (is_string($coverUrl) && $coverUrl !== '' && !str_starts_with($coverUrl, 'http://') && !str_starts_with($coverUrl, 'https://')) {
            $coverUrl = $appUrl . '/' . ltrim($coverUrl, '/');
        }

        $headline = SeoResolver::cleanText((string) ($postDetails['title'] ?? $post->title ?? $seo['seo_meta_title'] ?? ''));
        $description = SeoResolver::cleanText((string) ($seo['seo_meta_description'] ?? $postDetails['description'] ?? ''));

        $publishedAt = $post->published_at ?? $post->created_at;
        $modifiedAt = $post->updated_at ?? $publishedAt;
        $datePublished = null;
        $dateModified = null;
        try {
            if ($publishedAt) {
                $datePublished = \Carbon\Carbon::parse($publishedAt)->toAtomString();
            }
            if ($modifiedAt) {
                $dateModified = \Carbon\Carbon::parse($modifiedAt)->toAtomString();
            }
        } catch (\Throwable $e) {
            // Ignore invalid date
        }

        $authorName = trim((string) ($postDetails['author_name'] ?? $postDetails['author'] ?? $post->author_name ?? $post->author ?? ''));
        $authorSchema = $authorName !== ''
            ? [
                '@type' => 'Person',
                'name' => $authorName,
            ]
            : [
                '@type' => 'Organization',
                'name' => $businessName,
                'url' => $appUrl,
            ];

        $publisherSchema = [
            '@type' => 'Organization',
            'name' => $businessName,
            'url' => $appUrl,
        ];
        if ($logoUrl !== '') {
            $publisherSchema['logo'] = [
                '@type' => 'ImageObject',
                'url' => $logoUrl,
            ];
        }

        $articleSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $headline,
            'description' => $description,
            'url' => $articleUrl,
            'inLanguage' => $isEn ? 'en' : 'vi',
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id' => $articleUrl,
            ],
            'author' => $authorSchema,
            'publisher' => $publisherSchema,
        ];

        if (is_string($coverUrl) && $coverUrl !== '') {
            $articleSchema['image'] = [$coverUrl];
        }
        if ($datePublished !== null) {
            $articleSchema['datePublished'] = $datePublished;
        }
        if ($dateModified !== null) {
            $articleSchema['dateModified'] = $dateModified;
        }

        $reviewerName = trim((string) ($postDetails['reviewer_name'] ?? ($post->reviewer_name ?? '')));
        if ($reviewerName !== '') {
            $articleSchema['reviewedBy'] = [
                '@type' => 'Person',
                'name' => $reviewerName,
            ];
        }

        $breadcrumbSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                [
                    '@type' => 'ListItem',
                    'position' => 1,
                    'name' => $isEn ? 'Home' : 'Trang chủ',
                    'item' => $isEn ? $appUrl . '/en' : $appUrl,
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => $isEn ? 'News & Blog' : 'Tin tức',
                    'item' => $appUrl . ($isEn ? '/en/posts' : '/tin-tuc'),
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 3,
                    'name' => $headline ?: ($isEn ? 'Article' : 'Bài viết'),
                    'item' => $articleUrl,
                ],
            ],
        ];

        $existing = $seo['seo_schemas'] ?? [];
        if (is_string($existing)) {
            $existing = json_decode($existing, true) ?: [];
        }
        if (!is_array($existing)) {
            $existing = [];
        }

        $filtered = array_values(array_filter($existing, static function ($schema): bool {
            if (!is_array($schema)) {
                return false;
            }
            $type = $schema['@type'] ?? null;
            return !in_array($type, ['Article', 'BlogPosting', 'NewsArticle', 'BreadcrumbList'], true);
        }));

        return array_merge($filtered, [$articleSchema, $breadcrumbSchema]);
    }

    public function relatedPosts($postId)
    {
        $items = Cache::remember('related_posts_' . $postId . '_' . app()->getLocale(), 3600, function () use ($postId) {
            $post = Post::query()
                ->setEagerLoads([])
                ->with('relatedPosts', 'categories')
                ->find($postId);

            if (!$post) return [];

            $items = $post->relatedPosts()
                ->activeLocale()
                ->get()
                ->map(fn($item) => $this->slimPostCard($item->transform()));

            if ($items->count() == 0) {
                $category = $post->categories
                    ->where('status', PostCategory::STATUS_ACTIVE)
                    ->values()
                    ->first();

                $items = Post::query()
                    ->activeLocale()
                    ->whereHas('categories', function ($query) use ($category) {
                        $query->where('post_categories.id', $category?->id);
                    })
                    ->orderBy('id', 'desc')
                    ->take(8)
                    ->get()
                    ->map(fn($item) => $this->slimPostCard($item->transform()));
            }
            return $items;
        });

        return response()->json([
            'success' => true,
            'data' => $items,
            'message' => 'OK',
        ], 200);
    }
}
