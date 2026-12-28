<?php

namespace JamstackVietnam\Sitemap;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;

class Sitemap
{
    public array $tags = [];

    const CHANGE_FREQUENCY_DAILY = 'daily';
    const PRIORITY = 0.8;

    public static function create(): static
    {
        return new static();
    }

    public function addStaticRoutes(): static
    {
        // 1. Always add homepage with highest priority 1.0
        $this->tags[] = [
            'url' => url('/'),
            'name' => 'home',
            'lastModificationDate' => now()->toAtomString(),
            'changeFrequency' => self::CHANGE_FREQUENCY_DAILY,
            'priority' => 1.0,
        ];

        $excludedPatterns = [
            'sitemap.xml',
            'robots.txt',
            'error',
            'search',
            'tim-kiem',
            'api/search',
            'search-v2',
            'ho-so-ca-nhan',
            'about',
            've-chung-toi',
            'dang-nhap',
            'dang-ky',
            'quen-mat-khau',
            'dat-lai-mat-khau',
            'dashboard',
            'demo',
            'routes',
            'test',
        ];

        $exactOnlyExcluded = [
            'about-us',
            'chinh-sach',
            'en/policies',
        ];

        foreach (Route::getRoutes() as $route) {
            if ($route->getName() === 'dynamic-redirect') continue;

            $action = $route->getAction();
            $controller = $action['controller'] ?? '';
            if (str_contains($controller, 'RedirectController')) continue;

            if (isset($action['middleware']) && in_array('GET', $route->methods())) {
                $middleware = $action['middleware'];
                $uri = trim($route->uri, '/');
                if (is_array($middleware)) {
                    if (
                        in_array('frontend', $middleware) &&
                        !str_contains($uri, '{') &&
                        !str_contains($uri, '}') &&
                        $uri !== ''
                    ) {
                        $isExcluded = in_array($uri, $exactOnlyExcluded, true);
                        if (!$isExcluded) {
                            foreach ($excludedPatterns as $pattern) {
                                if ($uri === $pattern || str_starts_with($uri, $pattern . '/') || str_ends_with($uri, '/' . $pattern)) {
                                    $isExcluded = true;
                                    break;
                                }
                            }
                        }

                        if (!$isExcluded) {
                            $this->add(url($uri));
                        }
                    }
                }
            }
        }

        return $this;
    }

    public function add(string | iterable | Model $tag, $name = null): static
    {
        if (is_iterable($tag)) {
            foreach ($tag as $item) {
                $this->add($item);
            }

            return $this;
        }

        if (is_string($tag)) {
            $tag = $this->createUrl($tag, $name);
        }

        if (!is_array($tag)) {
            $tag = $this->transformUrl($tag);
        }

        if (empty($tag)) {
            return $this;
        }

        if (!in_array($tag, $this->tags)) {
            if (is_array($tag) && count($tag) && is_array(head($tag))) {
                $this->tags = array_merge($this->tags, $tag);
            } else {
                $this->tags[] = $tag;
            }
        }

        return $this;
    }

    public function render()
    {
        $items = collect($this->tags)
            ->map(function ($item) {
                if (!is_array($item) || !isset($item['url'])) {
                    return null;
                }

                $normalizedUrl = $this->normalizeUrl($item['url']);
                if ($normalizedUrl === null) {
                    return null;
                }

                $item['url'] = $normalizedUrl;
                return $item;
            })
            ->filter()
            ->unique('url')
            ->sortByDesc('priority')
            ->values();

        return response()
            ->view('sitemap::sitemap', ['items' => $items])
            ->header('Content-Type', 'text/xml');
    }

    private function isNoindex($robots): bool
    {
        return is_string($robots) && stripos($robots, 'noindex') !== false;
    }

    private function transformUrl($item)
    {
        if (is_array($item->url)) {
            $translationsByLocale = [];
            if ($item instanceof Model && ($item->relationLoaded('translations') || method_exists($item, 'translations'))) {
                $translations = $item->relationLoaded('translations') ? $item->translations : $item->translations()->get();
                foreach ($translations as $translation) {
                    if (!empty($translation->locale)) {
                        $translationsByLocale[strtolower((string) $translation->locale)] = $translation;
                    }
                }
            }

            $urls = [];
            foreach ($item->url as $localeKey => $url) {
                $localeLower = strtolower((string) $localeKey);
                if (isset($translationsByLocale[$localeLower])) {
                    if ($this->isNoindex($translationsByLocale[$localeLower]->seo_meta_robots ?? null)) {
                        continue;
                    }
                } elseif ($this->isNoindex($item->seo_meta_robots ?? null)) {
                    continue;
                }

                $newItem = (object) $item->toArray();
                $newItem->url = $url;
                $newItem->seo_meta_robots = isset($translationsByLocale[$localeLower])
                    ? ($translationsByLocale[$localeLower]->seo_meta_robots ?? null)
                    : ($item->seo_meta_robots ?? null);
                $transformed = $this->transformUrl($newItem);
                if (!empty($transformed)) {
                    $urls[] = $transformed;
                }
            }
            return $urls;
        } else {
            if ($this->isNoindex($item->seo_meta_robots ?? null)) {
                return [];
            }

            $normalizedUrl = $this->normalizeUrl($item->url ?? null);
            if ($normalizedUrl === null) {
                return [];
            }

            $lastModified = $item->updated_at ?? $item->created_at ?? null;

            return [
                'url' => $normalizedUrl,
                'lastModificationDate' => Carbon::create($lastModified)->toAtomString(),
                'changeFrequency' => self::CHANGE_FREQUENCY_DAILY,
                'priority' => $item->priority ?? self::PRIORITY,
            ];
        }
    }

    private function createUrl(string $url, $name = null)
    {
        $normalizedUrl = $this->normalizeUrl($url);
        if ($normalizedUrl === null) {
            return [];
        }

        return [
            'url' => $normalizedUrl,
            'name' => $name,
            'lastModificationDate' => now()->toAtomString(),
            'changeFrequency' => self::CHANGE_FREQUENCY_DAILY,
            'priority' => self::PRIORITY
        ];
    }

    private function normalizeUrl($url): ?string
    {
        if (!is_string($url)) {
            return null;
        }

        $url = trim($url);
        if ($url === '') {
            return null;
        }

        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            $url = url($url);
        }

        if (!preg_match('#^https?://#i', $url)) {
            return null;
        }

        if (str_contains($url, '?')) {
            return null;
        }

        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        return $url;
    }
}
