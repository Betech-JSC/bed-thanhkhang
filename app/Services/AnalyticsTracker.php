<?php

namespace App\Services;

use App\Models\AnalyticsEvent;
use App\Models\Post\Post;
use App\Models\Product\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AnalyticsTracker
{
    private const VIEW_DEDUP_SECONDS = 900; // 15 minutes
    private const DOWNLOAD_DEDUP_SECONDS = 120; // 2 minutes

    private const BOT_USER_AGENT_REGEX = '/(bot|crawl|spider|slurp|mediapartners|facebookexternalhit|bingpreview|linkedinbot|whatsapp|telegrambot|discordbot|headlesschrome|phantomjs|puppeteer|playwright|lighthouse|ahrefs|semrush|mj12bot|dotbot|petalbot|yandex|baiduspider|sogou|duckduckbot|applebot|bytespider|gptbot|claudebot|ccbot|screaming\s*frog|gtmetrix|pingdom|uptimerobot|statuscake|curl\/|wget\/|python-requests|go-http-client|scrapy)/i';

    public function isBot(Request $request): bool
    {
        $userAgent = (string) ($request->userAgent() ?? '');
        if ($userAgent === '') {
            return false;
        }

        return (bool) preg_match(self::BOT_USER_AGENT_REGEX, $userAgent);
    }

    public function makeVisitorHash(Request $request): string
    {
        $payload = ($request->ip() ?? '') . '|' . ($request->userAgent() ?? '') . '|' . now()->toDateString();

        return hash_hmac('sha256', $payload, (string) config('app.key'));
    }

    public function trackPageView(Request $request, ?string $title = null): bool
    {
        if ($this->isBot($request)) {
            return false;
        }

        $path = $this->normalizePath($request->getPathInfo());
        $visitorHash = $this->makeVisitorHash($request);
        $dedupKey = 'analytics:dedup:' . AnalyticsEvent::EVENT_PAGE_VIEW . ':' . $visitorHash . ':' . sha1($path);

        if (!Cache::add($dedupKey, 1, self::VIEW_DEDUP_SECONDS)) {
            return false;
        }

        return $this->record([
            'event_type' => AnalyticsEvent::EVENT_PAGE_VIEW,
            'entity_type' => null,
            'entity_id' => null,
            'path' => $path,
            'title' => $this->normalizeTitle($title),
            'locale' => $this->resolveLocale($request),
            'visitor_hash' => $visitorHash,
            'created_at' => now(),
        ]);
    }

    public function trackProductView(Request $request, Product $product): bool
    {
        if ($this->isBot($request)) {
            return false;
        }

        $path = $this->normalizePath($request->getPathInfo());
        $visitorHash = $this->makeVisitorHash($request);
        $dedupKey = 'analytics:dedup:' . AnalyticsEvent::EVENT_PRODUCT_VIEW . ':' . $visitorHash . ':' . $product->id;

        if (!Cache::add($dedupKey, 1, self::VIEW_DEDUP_SECONDS)) {
            return false;
        }

        $recorded = $this->record([
            'event_type' => AnalyticsEvent::EVENT_PRODUCT_VIEW,
            'entity_type' => AnalyticsEvent::ENTITY_PRODUCT,
            'entity_id' => (int) $product->id,
            'path' => $path,
            'title' => $this->normalizeTitle($product->title ?? null),
            'locale' => $this->resolveLocale($request),
            'visitor_hash' => $visitorHash,
            'created_at' => now(),
        ]);

        if ($recorded) {
            try {
                if (Schema::hasTable('products') && Schema::hasColumn('products', 'view_count')) {
                    Product::whereKey($product->id)->increment('view_count');
                }
            } catch (\Throwable $e) {
                Log::warning('AnalyticsTracker failed to increment products.view_count', [
                    'product_id' => $product->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $recorded;
    }

    public function trackDocumentDownload(Request $request, Post $post): bool
    {
        if ($this->isBot($request)) {
            return false;
        }

        $path = $this->normalizePath($request->getPathInfo());
        $visitorHash = $this->makeVisitorHash($request);
        $dedupKey = 'analytics:dedup:' . AnalyticsEvent::EVENT_DOCUMENT_DOWNLOAD . ':' . $visitorHash . ':' . $post->id;

        if (!Cache::add($dedupKey, 1, self::DOWNLOAD_DEDUP_SECONDS)) {
            return false;
        }

        return $this->record([
            'event_type' => AnalyticsEvent::EVENT_DOCUMENT_DOWNLOAD,
            'entity_type' => AnalyticsEvent::ENTITY_DOCUMENT,
            'entity_id' => (int) $post->id,
            'path' => $path,
            'title' => $this->normalizeTitle($post->title ?? null),
            'locale' => $this->resolveLocale($request),
            'visitor_hash' => $visitorHash,
            'created_at' => now(),
        ]);
    }

    protected function record(array $attributes): bool
    {
        try {
            if (!Schema::hasTable('analytics_events')) {
                return false;
            }

            AnalyticsEvent::create($attributes);

            return true;
        } catch (\Throwable $e) {
            Log::warning('AnalyticsTracker failed to record analytics event', [
                'event_type' => $attributes['event_type'] ?? null,
                'path' => $attributes['path'] ?? null,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    protected function normalizePath(?string $path): string
    {
        $trimmed = trim((string) $path);
        if ($trimmed === '') {
            return '/';
        }

        if (!str_starts_with($trimmed, '/')) {
            $trimmed = '/' . $trimmed;
        }

        if ($trimmed !== '/') {
            $trimmed = rtrim($trimmed, '/');
        }

        return Str::limit($trimmed, 255, '');
    }

    protected function normalizeTitle(?string $title): ?string
    {
        if ($title === null) {
            return null;
        }

        $clean = trim(preg_replace('/\s+/', ' ', strip_tags($title)) ?? '');

        return $clean !== '' ? Str::limit($clean, 255, '') : null;
    }

    protected function resolveLocale(Request $request): string
    {
        $locale = function_exists('current_locale')
            ? (string) current_locale()
            : (string) app()->getLocale();

        $locale = trim($locale) !== '' ? trim($locale) : 'vi';

        return Str::limit($locale, 8, '');
    }
}
