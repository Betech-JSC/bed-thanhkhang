<?php

namespace App\Http\Middleware;

use App\Services\AnalyticsTracker;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TrackPageView
{
    private const IGNORED_EXTENSIONS = [
        'css', 'js', 'mjs', 'map', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'svg',
        'ico', 'pdf', 'woff', 'woff2', 'ttf', 'eot', 'otf', 'xml', 'txt',
        'json', 'zip', 'rar', 'mp4', 'webm', 'mp3', 'wav',
    ];

    public function __construct(protected AnalyticsTracker $tracker)
    {
    }

    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        try {
            if ($this->shouldTrack($request, $response)) {
                $title = $this->extractPageTitle($response);
                $this->tracker->trackPageView($request, $title);
            }
        } catch (\Throwable $e) {
            // Never disrupt frontend responses for analytics tracking
        }

        return $response;
    }

    protected function shouldTrack(Request $request, mixed $response): bool
    {
        if (!$request->isMethod('GET')) {
            return false;
        }

        if (!$response instanceof Response || $response->getStatusCode() !== 200) {
            return false;
        }

        $path = '/' . ltrim($request->getPathInfo(), '/');

        if (
            preg_match('#^/(admin|dashboard|api)(/|$)#i', $path)
            || preg_match('#^/documents/\d+/download(/|$)#i', $path)
        ) {
            return false;
        }

        $extension = strtolower((string) pathinfo($path, PATHINFO_EXTENSION));
        if ($extension !== '' && in_array($extension, self::IGNORED_EXTENSIONS, true)) {
            return false;
        }

        return true;
    }

    protected function extractPageTitle(Response $response): ?string
    {
        // Inertia JSON response (SPA navigation)
        if ($response->headers->get('X-Inertia')) {
            $decoded = json_decode((string) $response->getContent(), true);
            if (is_array($decoded)) {
                $props = $decoded['props'] ?? [];
                $seo = is_array($props['seo'] ?? null) ? $props['seo'] : [];
                $candidate = $seo['title']
                    ?? $seo['seo_meta_title']
                    ?? ($props['product']['title'] ?? null)
                    ?? ($props['post']['title'] ?? null);

                if (is_string($candidate) && trim($candidate) !== '') {
                    return trim($candidate);
                }
            }
        }

        // Initial HTML / Blade Inertia response
        if (method_exists($response, 'getOriginalContent')) {
            $original = $response->getOriginalContent();
            if ($original instanceof \Illuminate\Contracts\View\View) {
                $data = $original->getData();
                $seo = is_array($data['seo'] ?? null) ? $data['seo'] : [];
                $pageProps = is_array($data['page']['props'] ?? null) ? $data['page']['props'] : [];
                $pageSeo = is_array($pageProps['seo'] ?? null) ? $pageProps['seo'] : [];

                $candidate = $seo['title']
                    ?? $seo['seo_meta_title']
                    ?? $pageSeo['title']
                    ?? $pageSeo['seo_meta_title']
                    ?? ($pageProps['product']['title'] ?? null)
                    ?? ($pageProps['post']['title'] ?? null);

                if (is_string($candidate) && trim($candidate) !== '') {
                    return trim($candidate);
                }
            }
        }

        return null;
    }
}
