<?php

namespace App\Http\Controllers\Frontend;

use App\Models\Post\Post;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Routing\Controller;
use JamstackVietnam\Agency\Models\Agency;
use JamstackVietnam\Slider\Models\Slider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class AgencyController extends Controller
{
    protected function normalizeLocalAssetUrl(?string $url): ?string
    {
        if (!is_string($url) || trim($url) === '') {
            return null;
        }
        $url = trim($url);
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

    public function index()
    {
        try {
            $data = Cache::remember('agencies_index_' . current_locale(), 3600, function () {
                $agencies = Agency::query()
                    ->active()
                    ->SortByPosition()
                    ->get()
                    ->groupBy('region')
                    ->map(function ($items, $key) {
                        return [
                            'region_key' => $key,
                            'region_title' => __('agency.region.' . $key, [], current_locale()),
                            'agencies' => $items->map(function ($agency) {
                                return [
                                    'title' => $agency['title'],
                                    'phone' => $agency['info']['phone'] ?? '',
                                    'email' => $agency['info']['email'] ?? '',
                                    'location' => $agency['location'] ?? '',
                                    'link_google_map' => $agency['link_google_map'] ?? '',
                                    'code' => $agency['code'] ?? '',
                                ];
                            })
                        ];
                    })
                    ->sortBy(function ($item) {
                        $order = ['mien_nam' => 0, 'mien_trung' => 1, 'mien_bac' => 2];
                        return $order[$item['region_key']] ?? 3;
                    })
                    ->values();

                $faqs = Post::getFrontendFaqs();

                $heroBanner = null;
                try {
                    if (Schema::hasTable('sliders')) {
                        $heroBanner = $this->normalizeSliderBanner(Slider::getByPosition('BANNER_CONTACT_HERO'));
                    }
                } catch (\Throwable $e) {
                    $heroBanner = null;
                }

                return [
                    'agencies' => $agencies,
                    'faqs' => $faqs,
                    'faqList' => $faqs,
                    'heroBanner' => $heroBanner,
                ];
            });

            if (empty($data['faqs'])) {
                $faqs = Post::getFrontendFaqs();
                $data['faqs'] = $faqs;
                $data['faqList'] = $faqs;
            } elseif (empty($data['faqList'])) {
                $data['faqList'] = $data['faqs'];
            }

            $locale = current_locale();
            $seo = [
                'title' => $locale === 'en'
                    ? 'Contact & RFQ Quotation - Thanh Khang | Industrial Engineering'
                    : 'Liên Hệ & Báo Giá Kỹ Thuật (RFQ) - Thành Khang',
                'description' => $locale === 'en'
                    ? 'Contact Thanh Khang hotline 0967 732 665 or info@dvktthanhkhang.vn for escalator spare parts, industrial chains, and energy saving consultations.'
                    : 'Liên hệ ngay với Công ty TNHH Thương mại và Dịch vụ Kỹ thuật Thành Khang qua hotline 0967 732 665 hoặc email info@dvktthanhkhang.vn để được tư vấn và nhận báo giá kỹ thuật nhanh chóng.',
            ];

            if (request()->wantsJson()) {
                return response()->json(array_merge($data, ['seo' => $seo]));
            }

            return Inertia::render('Contact', array_merge($data, ['seo' => $seo]))
                ->withViewData(['seo' => $seo]);
        } catch (\Throwable $th) {
            report($th);
            return abort(500);
        }
    }
}
