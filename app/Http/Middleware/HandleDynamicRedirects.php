<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use JamstackVietnam\Redirect\Models\Redirect;

class HandleDynamicRedirects
{
    public const CACHE_KEY = 'dynamic_redirects_map_v1';

    public function handle(Request $request, Closure $next)
    {
        if (!in_array($request->method(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        $rawPath = '/' . ltrim($request->path(), '/');
        $normalizedPath = self::normalizePath($rawPath);

        // Skip backend, API, and static asset prefixes
        if (
            $normalizedPath === '/admin'
            || str_starts_with($normalizedPath, '/admin/')
            || str_starts_with($normalizedPath, '/api/')
            || str_starts_with($normalizedPath, '/build/')
            || str_starts_with($normalizedPath, '/assets/')
            || str_starts_with($normalizedPath, '/images/')
            || str_starts_with($normalizedPath, '/storage/')
        ) {
            return $next($request);
        }

        $map = self::getRedirectMap();
        if (empty($map)) {
            return $next($request);
        }

        $match = null;
        $queryString = $request->getQueryString();
        if ($queryString !== null && $queryString !== '') {
            $pathWithQuery = $normalizedPath . '?' . $queryString;
            $match = $map[$pathWithQuery] ?? null;
        }

        if ($match === null) {
            $match = $map[$normalizedPath] ?? null;
        }

        if ($match !== null && !empty($match['new_url'])) {
            $target = $match['new_url'];
            $statusCode = (int) ($match['status_code'] ?? 301);
            if (!in_array($statusCode, [301, 302, 307, 308], true)) {
                $statusCode = 301;
            }

            // Guard against self-redirect loops
            $targetPath = self::normalizePath((string) (parse_url($target, PHP_URL_PATH) ?? '/'));
            $targetQuery = (string) (parse_url($target, PHP_URL_QUERY) ?? '');
            $isSameTarget = $targetPath === $normalizedPath && $targetQuery === (string) ($queryString ?? '');
            $isExternal = (bool) preg_match('#^https?://#i', $target)
                && parse_url($target, PHP_URL_HOST) !== $request->getHost();

            if ($isExternal || !$isSameTarget) {
                return redirect()->to($target, $statusCode);
            }
        }

        return $next($request);
    }

    public static function normalizePath(string $url): string
    {
        $trimmed = trim($url);
        if ($trimmed === '' || $trimmed === '/') {
            return '/';
        }

        $parsedPath = parse_url($trimmed, PHP_URL_PATH);
        $path = is_string($parsedPath) ? $parsedPath : $trimmed;
        $decoded = urldecode($path);
        $clean = '/' . trim($decoded, '/');

        return $clean === '' ? '/' : $clean;
    }

    public static function normalizeLookupKey(string $oldUrl): string
    {
        $trimmed = trim($oldUrl);
        if ($trimmed === '' || $trimmed === '/') {
            return '/';
        }

        $path = self::normalizePath($trimmed);
        $query = parse_url($trimmed, PHP_URL_QUERY);

        return is_string($query) && $query !== ''
            ? $path . '?' . $query
            : $path;
    }

    public static function getRedirectMap(): array
    {
        try {
            return Cache::remember(self::CACHE_KEY, 3600, static function (): array {
                if (!Schema::hasTable('redirects')) {
                    return [];
                }

                $rows = Redirect::active()
                    ->whereNotNull('old_url')
                    ->whereNotNull('new_url')
                    ->orderBy('id', 'asc')
                    ->get(['old_url', 'new_url', 'status_code']);

                $map = [];
                foreach ($rows as $row) {
                    $key = self::normalizeLookupKey((string) $row->old_url);
                    $newUrl = trim((string) $row->new_url);
                    if ($newUrl === '') {
                        continue;
                    }
                    if (!preg_match('#^https?://#i', $newUrl) && !str_starts_with($newUrl, '/')) {
                        $newUrl = '/' . ltrim($newUrl, '/');
                    }

                    $map[$key] = [
                        'new_url' => $newUrl,
                        'status_code' => (int) ($row->status_code ?: 301),
                    ];
                }

                return $map;
            });
        } catch (\Throwable $e) {
            return [];
        }
    }

    public static function clearCache(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (\Throwable $e) {
            // Ignore cache errors during console/testing boot
        }
    }
}
