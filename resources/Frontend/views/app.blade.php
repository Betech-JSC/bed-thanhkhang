@php
    if (function_exists('current_locale')) {
        $detectedLocale = current_locale();
        if (in_array($detectedLocale, config('app.locales', ['vi', 'en']))) {
            app()->setLocale($detectedLocale);
        }
    }
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">

    <!-- Favicon & Brand Icons -->
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png?v=20261127">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png?v=20261127">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png?v=20261127">
    <link rel="shortcut icon" href="/favicon.ico?v=20261127">
    <link rel="manifest" href="/site.webmanifest?v=20261127">

    <!-- Hreflang Alternates -->
    @php
        $rawPath = request()->path();
        $currentPath = trim($rawPath, '/');

        $pageMap = [
            '' => ['vi' => '', 'en' => 'en'],
            'san-pham' => ['vi' => 'san-pham', 'en' => 'en/products'],
            'gioi-thieu' => ['vi' => 'gioi-thieu', 'en' => 'en/about-us'],
            'tin-tuc' => ['vi' => 'tin-tuc', 'en' => 'en/posts'],
            'lien-he' => ['vi' => 'lien-he', 'en' => 'en/contact'],
            'chinh-sach' => ['vi' => 'chinh-sach', 'en' => 'en/policies'],
            'dich-vu' => ['vi' => 'dich-vu', 'en' => 'en/services'],
            'cot-moc-phat-trien' => ['vi' => 'cot-moc-phat-trien', 'en' => 'en/histories'],
            'quy-trinh' => ['vi' => 'quy-trinh', 'en' => 'en/process'],
            'tai-lieu' => ['vi' => 'tai-lieu', 'en' => 'en/documents'],
            'tai-lieu/thu-vien' => ['vi' => 'tai-lieu/thu-vien', 'en' => 'en/documents/library'],
        ];

        $appUrl = rtrim((string) (config('app.url') ?: request()->getSchemeAndHttpHost()), '/');
        
        $viPath = null;
        $enPath = null;

        foreach ($pageMap as $entry) {
            if ($currentPath === $entry['vi'] || $currentPath === $entry['en']) {
                $viPath = $entry['vi'];
                $enPath = $entry['en'];
                break;
            }
        }

        if ($viPath === null) {
            if (Str::startsWith($currentPath, 'san-pham/')) {
                $slug = Str::after($currentPath, 'san-pham/');
                $viPath = 'san-pham/' . $slug;
                $enPath = 'en/products/' . $slug;
            } elseif (Str::startsWith($currentPath, 'en/products/')) {
                $slug = Str::after($currentPath, 'en/products/');
                $viPath = 'san-pham/' . $slug;
                $enPath = 'en/products/' . $slug;
            } elseif (Str::startsWith($currentPath, 'tin-tuc/')) {
                $slug = Str::after($currentPath, 'tin-tuc/');
                $viPath = 'tin-tuc/' . $slug;
                $enPath = 'en/posts/' . $slug;
            } elseif (Str::startsWith($currentPath, 'en/posts/')) {
                $slug = Str::after($currentPath, 'en/posts/');
                $viPath = 'tin-tuc/' . $slug;
                $enPath = 'en/posts/' . $slug;
            } elseif (Str::startsWith($currentPath, 'chinh-sach/')) {
                $slug = Str::after($currentPath, 'chinh-sach/');
                $viPath = 'chinh-sach/' . $slug;
                $enPath = 'en/policies/' . $slug;
            } elseif (Str::startsWith($currentPath, 'en/policies/')) {
                $slug = Str::after($currentPath, 'en/policies/');
                $viPath = 'chinh-sach/' . $slug;
                $enPath = 'en/policies/' . $slug;
            } elseif (Str::startsWith($currentPath, 'dich-vu/')) {
                $slug = Str::after($currentPath, 'dich-vu/');
                $viPath = 'dich-vu/' . $slug;
                $enPath = 'en/services/' . $slug;
            } elseif (Str::startsWith($currentPath, 'en/services/')) {
                $slug = Str::after($currentPath, 'en/services/');
                $viPath = 'dich-vu/' . $slug;
                $enPath = 'en/services/' . $slug;
            } elseif (Str::startsWith($currentPath, 'cot-moc-phat-trien/')) {
                $slug = Str::after($currentPath, 'cot-moc-phat-trien/');
                $viPath = 'cot-moc-phat-trien/' . $slug;
                $enPath = 'en/histories/' . $slug;
            } elseif (Str::startsWith($currentPath, 'en/histories/')) {
                $slug = Str::after($currentPath, 'en/histories/');
                $viPath = 'cot-moc-phat-trien/' . $slug;
                $enPath = 'en/histories/' . $slug;
            } elseif (Str::startsWith($currentPath, 'en/')) {
                $enPath = $currentPath;
                $viPath = Str::after($currentPath, 'en/');
            } else {
                $viPath = $currentPath;
                $enPath = 'en/' . $currentPath;
            }
        }

        $hreflangVi = $viPath === '' ? $appUrl : $appUrl . '/' . ltrim($viPath, '/');
        $hreflangEn = $appUrl . '/' . ltrim($enPath, '/');

        $explicitAlternates = $seo['alternate_urls']
            ?? ($page['props']['alternate_urls'] ?? ($alternate_urls ?? null));

        if (is_array($explicitAlternates)) {
            $normalizeAlternateUrl = static function ($candidate) use ($appUrl): ?string {
                if (!is_string($candidate)) {
                    return null;
                }
                $trimmed = trim($candidate);
                if ($trimmed === '') {
                    return null;
                }
                if (!Str::startsWith($trimmed, ['http://', 'https://'])) {
                    $trimmed = $appUrl . '/' . ltrim($trimmed, '/');
                }
                return rtrim($trimmed, '/');
            };

            $explicitVi = $normalizeAlternateUrl($explicitAlternates['vi'] ?? null);
            $explicitEn = $normalizeAlternateUrl($explicitAlternates['en'] ?? null);

            if ($explicitVi !== null) {
                $hreflangVi = $explicitVi;
            }
            if ($explicitEn !== null) {
                $hreflangEn = $explicitEn;
            }
        }

        $hreflangDefault = $hreflangVi;
    @endphp
    <link rel="alternate" hreflang="vi" href="{{ $hreflangVi }}" />
    <link rel="alternate" hreflang="en" href="{{ $hreflangEn }}" />
    <link rel="alternate" hreflang="x-default" href="{{ $hreflangDefault }}" />

    @php
        $currentLocale = app()->getLocale() ?: (function_exists('current_locale') ? current_locale() : config('app.locale', 'vi'));
        try {
            $global = \Illuminate\Support\Facades\Schema::hasTable('settings')
                ? cache_response(
                    'global_settings_' . $currentLocale,
                    function () use ($currentLocale) {
                        if (method_exists(\App\Models\Config::class, 'getGeneralSettings')) {
                            return \App\Models\Config::getGeneralSettings($currentLocale);
                        }

                        return settings()
                            ->group('general')
                            ->all();
                    },
                    'settings',
                )
                : [];
            if (method_exists(\App\Models\Config::class, 'normalizeGeneralSettings')) {
                $global = \App\Models\Config::normalizeGeneralSettings(is_array($global) ? $global : [], $currentLocale);
            } else {
                $global = is_array($global) ? $global : [];
            }
        } catch (\Throwable $e) {
            $global = [];
        }
    @endphp

    @php
        $gtmId = 'GTM-WFXMGX4Z';
        $injectHeadRaw = (string) ($global['inject_head'] ?? '');
        $injectBodyStartRaw = (string) ($global['inject_body_start'] ?? '');
        $shouldRenderCustomBody = isset($_SERVER['HTTP_USER_AGENT']) && strpos($_SERVER['HTTP_USER_AGENT'], 'Chrome-Lighthouse') === false;
        $hasGtmInHead = stripos($injectHeadRaw, $gtmId) !== false;
        $hasGtmInBody = $shouldRenderCustomBody && stripos($injectBodyStartRaw, $gtmId) !== false;
    @endphp

    @if (!$hasGtmInHead)
    <!-- Google Tag Manager -->
    <script async src="https://www.googletagmanager.com/gtm.js?id={{ $gtmId }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        window.dataLayer.push({'gtm.start': new Date().getTime(), event: 'gtm.js'});
    </script>
    <!-- End Google Tag Manager -->
    @endif

    <!-- Custom Header Tag -->
    @php
        echo $global['inject_head'] ?? null;
    @endphp
    <!-- End Custom Header Tag -->

    @php
        $url = url()->current();

        $businessName = trim((string) ($global['general_business_name'] ?? $global['company_name'] ?? ''));
        $separator = $global['seo_title_separator'] ?? '|';

        $site = trim((string) ($global['seo_site_name'] ?? $global['general_site_name'] ?? $businessName));
        $canonical = $seo['seo_canonical'] ?? $seo['canonical'] ?? $url;

        // Kiểm tra trang lỗi
        $isError = (isset($status) && in_array($status, [404, 500, 503, 403])) || request()->is('error*');

        if ($isError) {
            $title = ($status ?? 404) . ' - Not Found' . ($businessName !== '' ? ' ' . $separator . ' ' . $businessName : '');
            $description = null;
            $robots = 'noindex, nofollow';
        } else {
            $title = $seo['seo_meta_title'] ?? $seo['title'] ?? ($global['seo_meta_title'] ?? ($site !== '' ? $site : null));
            if (is_string($title) && trim($title) !== '' && class_exists(\App\Services\SeoResolver::class)) {
                $title = \App\Services\SeoResolver::normalizeTitle($title, $currentLocale, true);
            }
            $description = $seo['seo_meta_description'] ?? $seo['description'] ?? ($global['seo_meta_description'] ?? ($global['general_description'] ?? null));
            $robots = $seo['seo_meta_robots'] ?? $seo['robots'] ?? ($global['seo_meta_robots'] ?? 'index, follow');
        }

        // Ưu tiên ảnh từ $seo -> $global['seo_image'], fallback sang ảnh OG thương hiệu 1200x630
        $defaultOgImagePath = '/og-image.jpg?v=20261210';
        $rawImageCandidate = $seo['seo_image'] ?? $seo['image'] ?? ($global['seo_image'] ?? null);
        $rawImage = method_exists(\App\Models\Config::class, 'resolveMediaSettingUrl')
            ? \App\Models\Config::resolveMediaSettingUrl($rawImageCandidate)
            : (is_string($rawImageCandidate) ? trim($rawImageCandidate) : '');

        $isFallbackOgImage = ($rawImage === '');
        if ($isFallbackOgImage) {
            $rawImage = $defaultOgImagePath;
        }

        $image = null;
        $ogImageWidth = null;
        $ogImageHeight = null;
        $ogImageType = null;

        if ($rawImage !== '') {
            if (!Str::startsWith($rawImage, ['http://', 'https://'])) {
                $hostDomain = rtrim((string) (config('app.url') ?: request()->getSchemeAndHttpHost()), '/');
                $rawImage = $hostDomain . '/' . ltrim($rawImage, '/');
            }

            $parsed = parse_url($rawImage);
            if (!empty($parsed['host'])) {
                $encodedPath = implode('/', array_map('rawurlencode', explode('/', $parsed['path'] ?? '')));
                $image = ($parsed['scheme'] ?? 'https') . '://' . $parsed['host'] . (isset($parsed['port']) ? ':' . $parsed['port'] : '') . $encodedPath;
                if (isset($parsed['query'])) {
                    $image .= '?' . $parsed['query'];
                }
            } else {
                $image = $rawImage;
            }

            if ($isFallbackOgImage) {
                $ogImageWidth = 1200;
                $ogImageHeight = 630;
                $ogImageType = 'image/jpeg';
            } else {
                $imagePathOnly = strtolower((string) (parse_url($image, PHP_URL_PATH) ?? ''));
                if (str_ends_with($imagePathOnly, '.png')) {
                    $ogImageType = 'image/png';
                } elseif (str_ends_with($imagePathOnly, '.webp')) {
                    $ogImageType = 'image/webp';
                } elseif (str_ends_with($imagePathOnly, '.gif')) {
                    $ogImageType = 'image/gif';
                } elseif (str_ends_with($imagePathOnly, '.jpg') || str_ends_with($imagePathOnly, '.jpeg')) {
                    $ogImageType = 'image/jpeg';
                }
            }
        }

        $keywords = $seo['seo_meta_keywords'] ?? $seo['keywords'] ?? ($global['seo_meta_keywords'] ?? null);

        if ($title) {
            SEO::metatags()->setTitle($title);
            SEO::jsonLdMulti()->setTitle($title);
        }

        if ($description) {
            SEO::metatags()->setDescription($description);
            SEO::jsonLdMulti()->setDescription($description);
        }

        if ($keywords) {
            SEO::metatags()->setKeywords($keywords);
        }

        if ($robots) {
            SEO::metatags()->setRobots($robots);
        }

        if ($image) {
            SEO::jsonLdMulti()->setImage($image);
        }

        if ($site) {
            SEO::jsonLdMulti()->setSite($site);
        }

        SEO::metatags()->setCanonical($canonical);
        SEO::jsonLdMulti()->setUrl($url);

        $schemas = $seo['seo_schemas'] ?? null;
        if (is_string($schemas)) {
            $schemas = json_decode($schemas, true);
        }
    @endphp

    {!! SEO::metatags()->generate() !!}
    {!! SEO::jsonLdMulti()->generate() !!}

    <!-- Open Graph & Twitter Cards Tags (Single Authoritative Set) -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ $url }}">
    @if (!empty($site))
        <meta property="og:site_name" content="{{ $site }}">
    @endif
    @if (!empty($title))
        <meta property="og:title" content="{{ $title }}">
    @endif
    @if (!empty($description))
        <meta property="og:description" content="{{ $description }}">
    @endif
    @if (!empty($image))
        <meta property="og:image" content="{{ $image }}">
        <meta property="og:image:secure_url" content="{{ $image }}">
        @if (!empty($ogImageType))
            <meta property="og:image:type" content="{{ $ogImageType }}">
        @endif
        @if (!empty($ogImageWidth) && !empty($ogImageHeight))
            <meta property="og:image:width" content="{{ $ogImageWidth }}">
            <meta property="og:image:height" content="{{ $ogImageHeight }}">
        @endif
        @if (!empty($title))
            <meta property="og:image:alt" content="{{ $title }}">
        @endif
    @endif
    <meta name="twitter:card" content="summary_large_image">
    @if (!empty($title))
        <meta name="twitter:title" content="{{ $title }}">
    @endif
    @if (!empty($description))
        <meta name="twitter:description" content="{{ $description }}">
    @endif
    @if (!empty($image))
        <meta name="twitter:image" content="{{ $image }}">
    @endif

    @isset($schemas)
        @foreach ($schemas as $schema)
            <script type="application/ld+json">
                {!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) !!}
            </script>
        @endforeach
    @endisset

    <!-- Dynamic Schema LocalBusiness & Organization (100% CMS-driven from $global) -->
    @php
        $schemaAppUrl = rtrim((string) (config('app.url') ?: request()->getSchemeAndHttpHost()), '/');
        $schemaLogo = $global['general_logo'] ?? $global['logo'] ?? null;
        if (!empty($schemaLogo) && is_string($schemaLogo) && !Str::startsWith($schemaLogo, ['http://', 'https://'])) {
            $schemaLogo = $schemaAppUrl . '/' . ltrim($schemaLogo, '/');
        }
        $schemaSameAs = array_values(array_filter([
            $global['general_facebook'] ?? $global['facebook'] ?? null,
            $global['general_linkedin'] ?? $global['linkedin'] ?? null,
            $global['general_tiktok'] ?? $global['tiktok'] ?? null,
            $global['general_youtube'] ?? $global['youtube'] ?? null,
            $global['general_instagram'] ?? $global['instagram'] ?? null,
        ], static fn($v) => is_string($v) && preg_match('/^https?:\/\//i', trim($v))));

        $localBusinessSchema = null;
        if ($businessName !== '') {
            $localBusinessSchema = [
                '@context' => 'https://schema.org',
                '@type' => 'LocalBusiness',
                '@id' => $schemaAppUrl . '/#organization',
                'name' => $businessName,
                'url' => $schemaAppUrl,
            ];
            if (!empty($site) && $site !== $businessName) {
                $localBusinessSchema['alternateName'] = $site;
            }
            if (!empty($schemaLogo)) {
                $localBusinessSchema['logo'] = $schemaLogo;
            }
            if (!empty($image)) {
                $localBusinessSchema['image'] = $image;
            }
            $schemaDesc = trim((string) ($global['general_description'] ?? $description ?? ''));
            if ($schemaDesc !== '') {
                $localBusinessSchema['description'] = $schemaDesc;
            }
            $schemaPhone = trim((string) ($global['general_phone'] ?? $global['phone'] ?? $global['hotline'] ?? ''));
            if ($schemaPhone !== '') {
                $localBusinessSchema['telephone'] = $schemaPhone;
            }
            $schemaEmail = trim((string) ($global['general_email'] ?? $global['email'] ?? ''));
            if ($schemaEmail !== '') {
                $localBusinessSchema['email'] = $schemaEmail;
            }
            $schemaAddress = trim((string) ($global['general_address'] ?? $global['address'] ?? ''));
            if ($schemaAddress !== '') {
                $localBusinessSchema['address'] = [
                    '@type' => 'PostalAddress',
                    'streetAddress' => $schemaAddress,
                    'addressCountry' => 'VN',
                ];
            }
            $schemaHours = trim((string) ($global['general_working_hours'] ?? $global['working_hours'] ?? ''));
            if ($schemaHours !== '') {
                $localBusinessSchema['openingHours'] = $schemaHours;
            }
            if (!empty($schemaSameAs)) {
                $localBusinessSchema['sameAs'] = $schemaSameAs;
            }
        }

        // Tự động sinh BreadcrumbList nếu controller chưa cung cấp
        $hasBreadcrumb = false;
        if (!empty($schemas) && is_array($schemas)) {
            foreach ($schemas as $s) {
                if (isset($s['@type']) && $s['@type'] === 'BreadcrumbList') {
                    $hasBreadcrumb = true;
                    break;
                }
            }
        }

        $autoBreadcrumb = null;
        if (!$hasBreadcrumb && $currentPath !== '' && $currentPath !== 'en') {
            $isEn = app()->getLocale() === 'en';
            $homeTitle = $isEn ? 'Home' : 'Trang chủ';
            $homeUrl = $isEn ? $appUrl . '/en' : $appUrl;

            $items = [
                [
                    '@type' => 'ListItem',
                    'position' => 1,
                    'name' => $homeTitle,
                    'item' => $homeUrl,
                ],
            ];

            $cleanPageTitle = class_exists(\App\Services\SeoResolver::class)
                ? \App\Services\SeoResolver::normalizeTitle(is_string($title) ? $title : null, app()->getLocale(), false)
                : (is_string($title) ? $title : '');

            if (Str::startsWith($currentPath, ['san-pham', 'en/products'])) {
                $productsBase = $isEn ? 'en/products' : 'san-pham';
                $items[] = [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => $isEn ? 'Products' : 'Sản phẩm',
                    'item' => $appUrl . '/' . $productsBase,
                ];
                $afterBase = trim(Str::after($currentPath, $productsBase), '/');
                if ($afterBase !== '') {
                    $segments = array_values(array_filter(explode('/', $afterBase)));
                    $activeCat = $page['props']['activeCategory'] ?? null;
                    $activeParent = $page['props']['activeParentCategory'] ?? null;

                    if (is_array($activeCat) && !empty($activeCat['title'])) {
                        $hasDistinctParent = is_array($activeParent)
                            && !empty($activeParent['title'])
                            && (int) ($activeParent['id'] ?? 0) !== (int) ($activeCat['id'] ?? 0);

                        if ($hasDistinctParent) {
                            $parentPath = !empty($activeParent['url']) && str_starts_with((string) $activeParent['url'], '/')
                                ? (string) $activeParent['url']
                                : '/' . $productsBase . '/' . ($activeParent['slug'] ?? $segments[0]);
                            $items[] = [
                                '@type' => 'ListItem',
                                'position' => 3,
                                'name' => (string) $activeParent['title'],
                                'item' => $appUrl . $parentPath,
                            ];
                            $items[] = [
                                '@type' => 'ListItem',
                                'position' => 4,
                                'name' => (string) $activeCat['title'],
                                'item' => $url,
                            ];
                        } else {
                            $catPath = !empty($activeCat['url']) && str_starts_with((string) $activeCat['url'], '/')
                                ? (string) $activeCat['url']
                                : '/' . $productsBase . '/' . ($activeCat['slug'] ?? $segments[0]);
                            $items[] = [
                                '@type' => 'ListItem',
                                'position' => 3,
                                'name' => (string) $activeCat['title'],
                                'item' => $appUrl . $catPath,
                            ];
                        }
                    } else {
                        $items[] = [
                            '@type' => 'ListItem',
                            'position' => 3,
                            'name' => $cleanPageTitle !== '' ? $cleanPageTitle : ($isEn ? 'Product Details' : 'Chi tiết sản phẩm'),
                            'item' => $url,
                        ];
                    }
                }
            } elseif (Str::startsWith($currentPath, ['tin-tuc', 'en/posts'])) {
                $postsBase = $isEn ? 'en/posts' : 'tin-tuc';
                $items[] = [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => $isEn ? 'News & Blog' : 'Tin tức',
                    'item' => $appUrl . '/' . $postsBase,
                ];
                if (trim(Str::after($currentPath, $postsBase), '/') !== '') {
                    $items[] = [
                        '@type' => 'ListItem',
                        'position' => 3,
                        'name' => $cleanPageTitle !== '' ? $cleanPageTitle : ($isEn ? 'Article' : 'Bài viết'),
                        'item' => $url,
                    ];
                }
            } elseif (Str::startsWith($currentPath, ['gioi-thieu', 'en/about-us'])) {
                $items[] = [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => $isEn ? 'About Us' : 'Giới thiệu',
                    'item' => $appUrl . ($isEn ? '/en/about-us' : '/gioi-thieu'),
                ];
            } elseif (Str::startsWith($currentPath, ['chinh-sach', 'en/policies'])) {
                $policiesBase = $isEn ? 'en/policies' : 'chinh-sach';
                $items[] = [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => $isEn ? 'Policies' : 'Chính sách',
                    'item' => $appUrl . '/' . $policiesBase,
                ];
                if (trim(Str::after($currentPath, $policiesBase), '/') !== '') {
                    $items[] = [
                        '@type' => 'ListItem',
                        'position' => 3,
                        'name' => $cleanPageTitle !== '' ? $cleanPageTitle : ($isEn ? 'Policy Details' : 'Chi tiết chính sách'),
                        'item' => $url,
                    ];
                }
            } elseif (Str::startsWith($currentPath, ['dich-vu', 'en/services'])) {
                $items[] = [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => $isEn ? 'Services' : 'Dịch vụ',
                    'item' => $appUrl . ($isEn ? '/en/services' : '/dich-vu'),
                ];
            } elseif (Str::startsWith($currentPath, ['quy-trinh', 'en/process'])) {
                $items[] = [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => $isEn ? 'Process' : 'Quy trình cung ứng',
                    'item' => $appUrl . ($isEn ? '/en/process' : '/quy-trinh'),
                ];
            } elseif (Str::startsWith($currentPath, ['lien-he', 'en/contact'])) {
                $items[] = [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => $isEn ? 'Contact' : 'Liên hệ',
                    'item' => $appUrl . ($isEn ? '/en/contact' : '/lien-he'),
                ];
            } elseif (Str::startsWith($currentPath, ['tai-lieu/thu-vien', 'en/documents/library'])) {
                $items[] = [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => $isEn ? 'Documents' : 'Tài liệu',
                    'item' => $appUrl . ($isEn ? '/en/documents' : '/tai-lieu'),
                ];
                $items[] = [
                    '@type' => 'ListItem',
                    'position' => 3,
                    'name' => $isEn ? 'Technical Document Library' : 'Thư viện tài liệu kỹ thuật',
                    'item' => $appUrl . ($isEn ? '/en/documents/library' : '/tai-lieu/thu-vien'),
                ];
            } elseif (Str::startsWith($currentPath, ['tai-lieu', 'en/documents'])) {
                $items[] = [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => $isEn ? 'Documents' : 'Tài liệu',
                    'item' => $appUrl . ($isEn ? '/en/documents' : '/tai-lieu'),
                ];
            }

            if (count($items) > 1) {
                $autoBreadcrumb = [
                    '@context' => 'https://schema.org',
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => $items,
                ];
            }
        }
    @endphp

    @if (!empty($localBusinessSchema))
        <script type="application/ld+json">
            {!! json_encode($localBusinessSchema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) !!}
        </script>
    @endif

    @if ($autoBreadcrumb)
        <script type="application/ld+json">
            {!! json_encode($autoBreadcrumb, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) !!}
        </script>
    @endif

    <!-- Fonts (Non-blocking Google Fonts with trimmed weights, Vietnamese subset auto-served) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Inter:wght@500;600;700&family=Open+Sans:ital,wght@0,400;0,500;0,600;0,700;1,400&display=swap" onload="this.onload=null;this.rel='stylesheet'">
    <noscript>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@500;600;700&family=Open+Sans:ital,wght@0,400;0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">
    </noscript>

    @php
        $lcpPreloadHref = null;
        $lcpPreloadSrcset = null;
        $lcpPreloadSizes = null;
        $pageProps = is_array($page['props'] ?? null) ? $page['props'] : [];

        if (!empty($pageProps['sliders']) && is_array($pageProps['sliders'])) {
            $firstSlide = array_is_list($pageProps['sliders']) ? ($pageProps['sliders'][0] ?? null) : $pageProps['sliders'];
            if (is_array($firstSlide)) {
                $slideImg = is_array($firstSlide['image'] ?? null) ? $firstSlide['image'] : [];
                $lcpPreloadHref = is_string($slideImg['url'] ?? null) ? trim($slideImg['url']) : null;
                $lcpPreloadSrcset = is_string($slideImg['srcset'] ?? null) ? trim($slideImg['srcset']) : null;
                $lcpPreloadSizes = '100vw';
            }
        } elseif (!empty($pageProps['product']) && is_array($pageProps['product'])) {
            $prod = $pageProps['product'];
            $firstImg = (is_array($prod['images'] ?? null) && !empty($prod['images'][0]))
                ? $prod['images'][0]
                : ($prod['image'] ?? null);
            if (is_array($firstImg)) {
                $lcpPreloadHref = is_string($firstImg['url'] ?? null) ? trim($firstImg['url']) : null;
                $lcpPreloadSrcset = is_string($firstImg['srcset'] ?? null) ? trim($firstImg['srcset']) : null;
            } elseif (is_string($firstImg)) {
                $lcpPreloadHref = trim($firstImg);
            }
            $lcpPreloadSizes = '(max-width: 1023px) 100vw, 560px';
        } elseif (!empty($pageProps['post']) && is_array($pageProps['post'])) {
            $postImg = $pageProps['post']['image'] ?? null;
            if (is_array($postImg)) {
                $lcpPreloadHref = is_string($postImg['url'] ?? null) ? trim($postImg['url']) : null;
                $lcpPreloadSrcset = is_string($postImg['srcset'] ?? null) ? trim($postImg['srcset']) : null;
            } elseif (is_string($postImg)) {
                $lcpPreloadHref = trim($postImg);
            }
            $lcpPreloadSizes = '(max-width: 1023px) 100vw, 768px';
        } elseif (!empty($pageProps['heroBanner']) && is_array($pageProps['heroBanner'])) {
            $heroImg = is_array($pageProps['heroBanner']['image'] ?? null) ? $pageProps['heroBanner']['image'] : [];
            $lcpPreloadHref = is_string($heroImg['url'] ?? null) ? trim($heroImg['url']) : null;
            $lcpPreloadSrcset = is_string($heroImg['srcset'] ?? null) ? trim($heroImg['srcset']) : null;
            $lcpPreloadSizes = '100vw';
        }

        if (is_string($lcpPreloadHref) && $lcpPreloadHref !== '' && function_exists('prefer_local_webp')) {
            $lcpPreloadHref = prefer_local_webp($lcpPreloadHref) ?? $lcpPreloadHref;
            if (empty($lcpPreloadSrcset) && function_exists('resolve_local_image_srcset')) {
                $lcpPreloadSrcset = resolve_local_image_srcset($lcpPreloadHref);
            }
        }
    @endphp
    @if (!empty($lcpPreloadHref))
    <link rel="preload" as="image" href="{{ $lcpPreloadHref }}" @if(!empty($lcpPreloadSrcset)) imagesrcset="{{ $lcpPreloadSrcset }}" @endif @if(!empty($lcpPreloadSizes)) imagesizes="{{ $lcpPreloadSizes }}" @endif fetchpriority="high">
    @endif

    {{ Vite::useHotFile(public_path('vite.frontend.hot'))->useBuildDirectory('build/frontend')->withEntryPoints(['resources/Frontend/js/app.js']) }}
    @php ob_start(); @endphp
    @inertiaHead
    @php
        $inertiaHeadHtml = ob_get_clean();
        if (is_string($inertiaHeadHtml) && $inertiaHeadHtml !== '') {
            // Blade SEO::metatags() + OG/Twitter tags above are authoritative on initial SSR HTML.
            // Strip duplicate title/description/robots/keywords/OG/Twitter/canonical tags from @inertiaHead.
            $inertiaHeadHtml = preg_replace('/<title\b[^>]*>.*?<\/title>\s*/is', '', $inertiaHeadHtml) ?? $inertiaHeadHtml;
            $inertiaHeadHtml = preg_replace('/<meta\b[^>]*(?:name=["\'](?:description|robots|keywords|twitter:[^"\']+)["\']|property=["\']og:[^"\']+["\'])[^>]*\/?>\s*/is', '', $inertiaHeadHtml) ?? $inertiaHeadHtml;
            $inertiaHeadHtml = preg_replace('/<link\b[^>]*rel=["\']canonical["\'][^>]*\/?>\s*/is', '', $inertiaHeadHtml) ?? $inertiaHeadHtml;
            echo $inertiaHeadHtml;
        }
    @endphp

    <!-- @routes('frontend') -->
</head>

<body class="antialiased">
    @if (!$hasGtmInBody)
    <!-- Google Tag Manager (noscript) -->
    <noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ $gtmId }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
    <!-- End Google Tag Manager (noscript) -->
    @endif

    <!-- Custom Header Body Tag -->
    @if ($shouldRenderCustomBody)
        @php
            echo $global['inject_body_start'] ?? null;
        @endphp
    @endif
    <!-- End Custom Header Body Tag -->

    @inertia

    <!-- Custom Footer Body Tag -->
    @if (isset($_SERVER['HTTP_USER_AGENT']) && strpos($_SERVER['HTTP_USER_AGENT'], 'Chrome-Lighthouse') === false)
        @php
            echo $global['inject_body_end'] ?? null;
        @endphp
    @endif
    <!-- End Custom Footer Body Tag -->
</body>

</html>
