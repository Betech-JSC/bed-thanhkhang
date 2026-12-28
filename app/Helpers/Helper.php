<?php

if (!function_exists('prefer_local_webp')) {
    /**
     * Resolve a local /assets/ or /images/ raster URL (.png/.jpg/.jpeg) to its
     * sibling optimized .webp file when present on disk. Original files remain untouched.
     */
    function prefer_local_webp(?string $url): ?string
    {
        if (!is_string($url)) {
            return $url;
        }

        $trimmed = trim($url);
        if ($trimmed === '') {
            return null;
        }

        // Normalize absolute URLs pointing to the local app host into relative paths
        $relative = $trimmed;
        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
            $parsedPath = parse_url($trimmed, PHP_URL_PATH);
            if (
                is_string($parsedPath) &&
                (str_starts_with($parsedPath, '/assets/') || str_starts_with($parsedPath, '/images/'))
            ) {
                $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
                $reqHost = function_exists('request') ? request()?->getHost() : null;
                $urlHost = parse_url($trimmed, PHP_URL_HOST);
                if (in_array($urlHost, array_filter([$appHost, $reqHost, 'localhost', '127.0.0.1']), true)) {
                    $query = parse_url($trimmed, PHP_URL_QUERY);
                    $relative = $parsedPath . ($query ? '?' . $query : '');
                } else {
                    return $trimmed;
                }
            } else {
                return $trimmed;
            }
        } elseif (str_starts_with($trimmed, 'assets/') || str_starts_with($trimmed, 'images/')) {
            $relative = '/' . $trimmed;
        }

        if (!str_starts_with($relative, '/assets/') && !str_starts_with($relative, '/images/')) {
            return $relative;
        }

        $parts = explode('?', $relative, 2);
        $pathOnly = $parts[0];
        $querySuffix = isset($parts[1]) ? '?' . $parts[1] : '';

        if (!preg_match('/\.(png|jpe?g)$/i', $pathOnly)) {
            return $relative;
        }

        static $webpExistsCache = [];
        $webpPath = preg_replace('/\.(png|jpe?g)$/i', '.webp', $pathOnly);
        if (!$webpPath) {
            return $relative;
        }

        if (!array_key_exists($webpPath, $webpExistsCache)) {
            $webpExistsCache[$webpPath] = function_exists('public_path')
                && is_file(public_path(ltrim($webpPath, '/')));
        }

        return $webpExistsCache[$webpPath] ? ($webpPath . $querySuffix) : $relative;
    }
}

if (!function_exists('resolve_local_image_srcset')) {
    /**
     * Build a responsive HTML srcset string for a local .webp asset using any
     * generated -{width}w.webp sibling variants present under public/.
     */
    function resolve_local_image_srcset(?string $url, array $candidateWidths = [240, 400, 600, 800, 1200]): ?string
    {
        if (!is_string($url) || trim($url) === '' || !function_exists('public_path')) {
            return null;
        }

        $resolved = prefer_local_webp($url);
        if (!is_string($resolved) || (!str_starts_with($resolved, '/assets/') && !str_starts_with($resolved, '/images/'))) {
            return null;
        }

        $pathOnly = explode('?', $resolved, 2)[0];
        if (!str_ends_with(strtolower($pathOnly), '.webp')) {
            return null;
        }

        static $srcsetCache = [];
        $cacheKey = $pathOnly . '|' . implode(',', $candidateWidths);
        if (array_key_exists($cacheKey, $srcsetCache)) {
            return $srcsetCache[$cacheKey];
        }

        $baseNoExt = substr($pathOnly, 0, -5);
        $entries = [];

        foreach ($candidateWidths as $w) {
            $wInt = (int) $w;
            if ($wInt <= 0) {
                continue;
            }
            $variantRel = $baseNoExt . '-' . $wInt . 'w.webp';
            if (is_file(public_path(ltrim($variantRel, '/')))) {
                $entries[$wInt] = $variantRel . ' ' . $wInt . 'w';
            }
        }

        if (empty($entries)) {
            return $srcsetCache[$cacheKey] = null;
        }

        $mainFull = public_path(ltrim($pathOnly, '/'));
        if (is_file($mainFull)) {
            $size = @getimagesize($mainFull);
            $nativeWidth = is_array($size) && !empty($size[0]) ? (int) $size[0] : 0;
            if ($nativeWidth > 0 && !isset($entries[$nativeWidth])) {
                $entries[$nativeWidth] = $pathOnly . ' ' . $nativeWidth . 'w';
            }
        }

        ksort($entries);

        return $srcsetCache[$cacheKey] = count($entries) >= 2 ? implode(', ', $entries) : null;
    }
}

if (!function_exists('resolve_drawing_display_url')) {
    /**
     * Resolve a large technical drawing/sheet .webp URL to its crisp 1200w
     * -display.webp sibling derivative for inline preview, preserving the
     * original full-resolution URL for fullscreen Lightbox zoom.
     */
    function resolve_drawing_display_url(?string $url): ?string
    {
        if (!is_string($url) || trim($url) === '' || !function_exists('public_path')) {
            return $url;
        }

        $normalized = prefer_local_webp($url) ?? trim($url);
        if (!str_starts_with($normalized, '/images/') && !str_starts_with($normalized, '/assets/')) {
            return $normalized;
        }

        $parts = explode('?', $normalized, 2);
        $pathOnly = $parts[0];
        $querySuffix = isset($parts[1]) ? '?' . $parts[1] : '';

        if (
            !str_ends_with(strtolower($pathOnly), '.webp')
            || str_ends_with(strtolower($pathOnly), '-display.webp')
        ) {
            return $normalized;
        }

        static $displayExistsCache = [];
        $displayPath = substr($pathOnly, 0, -5) . '-display.webp';

        if (!array_key_exists($displayPath, $displayExistsCache)) {
            $displayExistsCache[$displayPath] = is_file(public_path(ltrim($displayPath, '/')));
        }

        return $displayExistsCache[$displayPath] ? ($displayPath . $querySuffix) : $normalized;
    }
}
