<?php

namespace App\Http\Middleware;

use App\Models\Config;
use App\Models\Keyword;
use App\Models\Post\Post;
use Inertia\Middleware;
use Illuminate\Http\Request;
use App\Models\Policy\Policy;
use App\Models\User;
use App\Models\Product\ProductCategory;
use JamstackVietnam\MetaPage\Models\MetaPage;
use JamstackVietnam\Slider\Models\Slider;
use Illuminate\Support\Facades\Auth;


use Illuminate\Contracts\View\Factory as ViewFactory;

class HandleInertiaFrontendRequests extends Middleware
{
    protected $rootView = 'frontend::app';
    protected const FEATURED_POSITION_POST_CATEGORIES = 1;
    protected const MENU_POSITION_POST_CATEGORIES = 2;

    protected $viewFactory;

    public function __construct(ViewFactory $viewFactory)
    {
        $this->viewFactory = $viewFactory;
    }

    public function share(Request $request)
    {
        $relativeUrl = $request->path() !== '/' ? '/' . ltrim($request->path(), '/') : '/';
        try {
            $metaPage = \Illuminate\Support\Facades\Schema::hasTable('meta_pages')
                ? MetaPage::where('url', $relativeUrl ?: '/')->first()
                : null;
        } catch (\Throwable $e) {
            $metaPage = null;
        }

        $locale = current_locale();
        $defaultLayoutData = [
            'policies' => [],
            'product_categories' => [],
            'popular_keywords' => [],
            'globalCtaBanner' => null,
        ];
        try {
            $layoutData = \Illuminate\Support\Facades\Cache::remember('inertia_layout_shared_data_' . $locale, 3600, function () use ($defaultLayoutData) {
                try {
                    $policies = Policy::query()
                        ->active()
                        ->sortByPosition()
                        ->get()
                        ->map(fn($item) => method_exists($item, 'transformNav') ? $item->transformNav() : $item->transform())
                        ->values()
                        ->all();

                    $productCategories = ProductCategory::query()
                        ->active()
                        ->whereParent()
                        ->sortByPosition()
                        ->with(['children', 'nodes'])
                        ->get()
                        ->map(fn($item) => $item->transform())
                        ->values()
                        ->all();

                    $popularKeywords = [];
                    try {
                        if (\Illuminate\Support\Facades\Schema::hasTable('settings')) {
                            $popularKeywords = Config::getKeywords()
                                ->filter(fn($kw) => is_string($kw) && trim($kw) !== '')
                                ->map(fn($kw) => trim($kw))
                                ->unique()
                                ->values()
                                ->all();
                        }
                        if (empty($popularKeywords) && \Illuminate\Support\Facades\Schema::hasTable('keywords')) {
                            $popularKeywords = Keyword::query()
                                ->orderByDesc('search_count')
                                ->orderByDesc('updated_at')
                                ->limit(8)
                                ->pluck('keyword')
                                ->filter(fn($kw) => is_string($kw) && trim($kw) !== '')
                                ->map(fn($kw) => trim($kw))
                                ->unique()
                                ->values()
                                ->all();
                        }
                    } catch (\Throwable $e) {
                        $popularKeywords = [];
                    }

                    $globalCtaBanner = Slider::getByPosition('BANNER_GLOBAL_CTA');

                    return [
                        'policies' => $policies,
                        'product_categories' => $productCategories,
                        'popular_keywords' => $popularKeywords,
                        'globalCtaBanner' => $globalCtaBanner,
                    ];
                } catch (\Throwable $e) {
                    return $defaultLayoutData;
                }
            });
        } catch (\Throwable $e) {
            $layoutData = $defaultLayoutData;
        }

        try {
            $global = cache_response(
                'global_settings_' . $locale,
                function () use ($locale) {
                    if (method_exists(Config::class, 'getGeneralSettings')) {
                        return Config::getGeneralSettings($locale);
                    }

                    return \Illuminate\Support\Facades\Schema::hasTable('settings')
                        ? settings()
                            ->group('general')
                            ->all()
                        : [];
                },
                'settings',
            );
            if (method_exists(Config::class, 'normalizeGeneralSettings')) {
                $global = Config::normalizeGeneralSettings(is_array($global) ? $global : [], $locale);
            } else {
                $global = is_array($global) ? $global : [];
            }
        } catch (\Throwable $e) {
            $global = [];
        }

        $user = null;

        if (Auth::guard('user')->user()) {
            $user = User::query()
                ->where('id', Auth::guard('user')->user()->id)
                ->firstOrFail()
                ->transformDetails();
        }




        $isEn = $locale === 'en';
        $menus = [];
        $menuCandidates = $isEn
            ? [
                $global['menus_en'] ?? null,
                $global['header_menus_en'] ?? null,
                $global['menus'] ?? null,
                $global['header_menus'] ?? null,
            ]
            : [
                $global['menus'] ?? null,
                $global['header_menus'] ?? null,
            ];

        foreach ($menuCandidates as $rawMenu) {
            $parsed = null;
            if (is_string($rawMenu) && trim($rawMenu) !== '') {
                $decoded = json_decode($rawMenu, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $parsed = $decoded;
                }
            } elseif (is_array($rawMenu)) {
                $parsed = $rawMenu;
            }

            if (is_array($parsed) && count($parsed) > 0 && is_array(reset($parsed))) {
                $menus = array_values($parsed);
                break;
            }
        }

        if (empty($menus)) {
            $menus = [
                [
                    'title' => $isEn ? 'ABOUT US' : 'VỀ CHÚNG TÔI',
                    'href' => $isEn ? '/en/about-us' : '/gioi-thieu',
                    'route_name' => 'histories.index',
                    'type' => 'about',
                    'hasDropdown' => false,
                ],
                [
                    'title' => $isEn ? 'PRODUCTS' : 'SẢN PHẨM',
                    'href' => $isEn ? '/en/products' : '/san-pham',
                    'route_name' => 'products.index',
                    'type' => 'products',
                    'hasDropdown' => true,
                ],
                [
                    'title' => $isEn ? 'DOCUMENTS' : 'TÀI LIỆU',
                    'href' => $isEn ? '/en/documents' : '/tai-lieu',
                    'route_name' => 'documents.index',
                    'type' => 'documents',
                    'hasDropdown' => false,
                ],
                [
                    'title' => $isEn ? 'NEWS' : 'TIN TỨC',
                    'href' => $isEn ? '/en/posts' : '/tin-tuc',
                    'route_name' => 'posts',
                    'type' => 'posts',
                    'hasDropdown' => false,
                ],
                [
                    'title' => $isEn ? 'CONTACT' : 'LIÊN HỆ',
                    'href' => $isEn ? '/en/contact' : '/lien-he',
                    'route_name' => 'contact',
                    'type' => 'contact',
                    'hasDropdown' => false,
                ],
            ];
        }

        $sharedProductCategories = ($layoutData['product_categories'] ?? []) instanceof \Illuminate\Support\Collection
            ? $layoutData['product_categories']->values()->all()
            : ($layoutData['product_categories'] ?? []);
        $sharedPolicies = ($layoutData['policies'] ?? []) instanceof \Illuminate\Support\Collection
            ? $layoutData['policies']->values()->all()
            : ($layoutData['policies'] ?? []);

        // Whitelist only keys actually consumed by Frontend components (excludes inject_*, opposite-locale *_en, home_about_*, about_story_*, duplicate aliases)
        $sharedGlobalKeys = [
            'general_logo',
            'general_business_name',
            'general_site_name',
            'copyright_name',
            'general_description',
            'general_phone',
            'hotline',
            'general_email',
            'general_tax_code',
            'general_address',
            'showroom_address',
            'general_working_hours',
            'general_facebook',
            'general_linkedin',
            'general_zalo',
            'general_tiktok',
            'footer_description',
            'footer_col1_title',
            'footer_col2_title',
            'footer_col3_title',
            'footer_address_label',
            'footer_showroom_label',
            'footer_copyright_text',
            'quote_popup_title',
            'quote_popup_subtitle',
            'quote_popup_assurances',
            'contact_form_title',
            'contact_form_description',
            'rfq_tab_quote',
            'rfq_tab_consult',
            'rfq_submit_label',
            'rfq_file_label',
            'rfq_file_hint',
            'rfq_success_title',
            'rfq_success_message',
            'home_contact_commitment_1',
            'home_contact_commitment_2',
            'home_contact_commitment_3',
            'home_contact_commitment_4',
            'product_show_price_stock',
            'product_preorder_badge_text',
            'post_sidebar_cta_title',
            'post_sidebar_cta_desc',
            'post_sidebar_cta_btn',
            'seo_meta_title',
            'seo_meta_description',
            'seo_meta_keywords',
            'seo_meta_robots',
            'seo_image',
        ];

        $sharedGlobal = [];
        foreach ($sharedGlobalKeys as $gKey) {
            if (array_key_exists($gKey, $global) && $global[$gKey] !== null && $global[$gKey] !== '') {
                $sharedGlobal[$gKey] = $global[$gKey];
            }
        }

        $share = array_merge(parent::share($request), [
            'global' => $sharedGlobal,
            'configs' => [
                'menus' => $menus,
                'policies' => $sharedPolicies,
            ],
            'globalCtaBanner' => $layoutData['globalCtaBanner'] ?? null,
            'product_categories' => $sharedProductCategories,
            'popular_keywords' => $layoutData['popular_keywords'] ?? [],
            'locale' => [
                'current' => current_locale(),
                'default' => config('app.locale'),
                'list' => config('app.locales'),
            ],
            'route' => [
                'url' => $request->url(),
                'path' => $request->path(),
                'name' => optional($request->route())->getName(),
                'query' => $request->query(),
                'params' => optional($request->route())->parameters() ?? [],
            ],
            'auth' => [
                'user' => $user ?? null,
            ],
            'flash' => [
                'success' => fn() => session('success'),
                'error' => fn() => session('error'),
            ],
        ]);

        if (!$metaPage) {
            $route = $request->route();
            if ($route) {
                $routeName = $route->getName();
                $slug = $route->parameter('slug');

                if ($slug) {
                    $locale = current_locale();

                    if (str_contains($routeName, 'projects.show')) {
                        $metaPage = \Illuminate\Support\Facades\Cache::get('project_show_' . $slug . '_' . $locale)['seo'] ?? null;
                        if (!$metaPage) {
                            $post = Post::active()->where('type', Post::TYPE_PROJECT)->whereSlug($slug)->first();
                            if ($post) $metaPage = $post->transformSeo();
                        }
                    } elseif (str_contains($routeName, 'posts.show')) {
                        $metaPage = \Illuminate\Support\Facades\Cache::get('post_show_' . $slug . '_' . $locale)['seo'] ?? null;
                        if (!$metaPage) {
                            $post = Post::active()->where('type', Post::TYPE_POST)->whereSlug($slug)->first();
                            if ($post) $metaPage = $post->transformSeo();
                        }
                    } elseif (str_contains($routeName, 'prizes.show')) {
                        $metaPage = \Illuminate\Support\Facades\Cache::get('prize_show_' . $slug . '_' . $locale)['seo'] ?? null;
                        if (!$metaPage) {
                            $post = Post::active()->where('type', Post::TYPE_PRIZE)->whereSlug($slug)->first();
                            if ($post) $metaPage = $post->transformSeo();
                        }
                    } elseif (str_contains($routeName, 'products.show')) {
                        $metaPage = \Illuminate\Support\Facades\Cache::get('product_show_' . $slug . '_' . $locale)['seo'] ?? null;
                        if (!$metaPage) {
                            $product = \App\Models\Product\Product::active()->whereSlug($slug)->first();
                            if ($product) $metaPage = $product->transformSeo();
                        }
                    } elseif (str_contains($routeName, 'policies.show')) {
                        $policy = Policy::active()->whereSlug($slug)->first();
                        if ($policy) $metaPage = $policy->transformSeo();
                    }
                } elseif (str_contains((string) $routeName, 'documents.library')) {
                    try {
                        if (\Illuminate\Support\Facades\Schema::hasTable('meta_pages')) {
                            $candidateUrls = current_locale() === 'en'
                                ? ['/en/documents/library', 'en/documents/library']
                                : ['/tai-lieu/thu-vien', 'tai-lieu/thu-vien'];
                            $metaPage = MetaPage::whereIn('url', $candidateUrls)->first();
                        }
                    } catch (\Throwable $e) {
                        $metaPage = null;
                    }
                }
            }
        }

        if ($metaPage) {
            $share['seo'] = $metaPage;
            $this->viewFactory->share('seo', $metaPage);
        }

        return $share;
    }
}
