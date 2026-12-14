<?php

namespace App\Http\Controllers\Frontend;

use Inertia\Inertia;
use Illuminate\Routing\Controller;
use App\Models\Service;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

class ServiceController extends Controller
{
    public function index()
    {
        $locale = current_locale();
        $data = Cache::remember('services_index_' . $locale, 3600, function () {
            $services = Service::query()
                ->active()
                ->sortByPosition()
                ->get()
                ->map(fn($item) => $item->transform())
                ->sortBy('listing_order')
                ->values();

            return [
                'services' => $services,
            ];
        });

        $seo = [
            'title' => $locale === 'en'
                ? 'Industrial Engineering Services & Energy Saving Solutions - Thanh Khang'
                : 'Dịch Vụ Kỹ Thuật & Giải Pháp Tiết Kiệm Điện - Thành Khang',
            'description' => $locale === 'en'
                ? 'Thanh Khang provides technical survey, precision mechanical manufacturing, escalator maintenance parts, and industrial BLDC fan energy-saving solutions.'
                : 'Thành Khang cung cấp dịch vụ khảo sát kỹ thuật, chế tạo cơ khí phụ tùng, cung ứng linh kiện thang cuốn và giải pháp tiết kiệm điện quạt BLDC công nghiệp.',
        ];

        if (request()->wantsJson()) {
            return response()->json(array_merge($data, ['seo' => $seo]));
        }

        return Inertia::render('Services/Index', array_merge($data, ['seo' => $seo]))
            ->withViewData(['seo' => $seo]);
    }

    protected function resolveServiceAlternateUrls(Service $service): array
    {
        $translations = $service->relationLoaded('translations')
            ? $service->translations
            : $service->translations()->get();

        $defaultLocale = config('app.locale_default_frontend') ?: config('app.fallback_locale') ?: 'vi';
        $fallbackTrans = $translations->firstWhere('locale', $defaultLocale);
        $fallbackSlug = trim((string) ($fallbackTrans?->seo_slug ?: $fallbackTrans?->slug ?: $service->seo_slug ?: $service->slug ?: ''));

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
                    ? (Route::has('vi.services.show') ? route('vi.services.show', ['slug' => $viSlug]) : url('/dich-vu/' . $viSlug))
                    : url('/dich-vu'),
                'en' => $enSlug !== ''
                    ? (Route::has('en.services.show') ? route('en.services.show', ['slug' => $enSlug]) : url('/en/services/' . $enSlug))
                    : url('/en/services'),
            ],
        ];
    }

    public function show($slug)
    {
        try {
            $locale = current_locale();
            $cleanSlug = trim(urldecode((string) $slug));

            $data = Cache::remember('service_show_' . $cleanSlug . '_' . $locale, 3600, function () use ($cleanSlug, $locale) {
                $service = Service::query()
                    ->active()
                    ->whereSlug($cleanSlug)
                    ->firstOrFail();

                $alternateMeta = $this->resolveServiceAlternateUrls($service);

                $services = Service::query()
                    ->active()
                    ->sortByPosition()
                    ->get()
                    ->map(fn($item) => $item->transform());

                $serviceDetails = $service->transformDetails();
                $seo = $service->transformSeo();
                if (is_array($seo)) {
                    $seo['alternate_urls'] = $alternateMeta['urls'];
                }

                return [
                    'service' => $serviceDetails,
                    'services' => $services,
                    'hero' => $serviceDetails['hero'] ?? $service->resolveHeroData(),
                    'toc_items' => $serviceDetails['toc_items'] ?? $service->resolveTocItems(),
                    'tocItems' => $serviceDetails['toc_items'] ?? $service->resolveTocItems(),
                    'sections' => $serviceDetails['sections'] ?? $service->resolveArticleSections(),
                    'steps' => $serviceDetails['steps'] ?? $service->resolveSteps(),
                    'checklist_items' => $serviceDetails['checklist_items'] ?? $service->resolveChecklistItems(),
                    'checklistItems' => $serviceDetails['checklistItems'] ?? $service->resolveChecklistItems(),
                    'seo' => $seo,
                    'canonical_slug' => $alternateMeta['slugs'][$locale] ?? '',
                    'alternate_urls' => $alternateMeta['urls'],
                ];
            });

            if (empty($data['alternate_urls']) || !isset($data['canonical_slug'])) {
                $serviceModel = Service::query()->active()->whereSlug($cleanSlug)->first();
                if ($serviceModel) {
                    $alternateMeta = $this->resolveServiceAlternateUrls($serviceModel);
                    $data['canonical_slug'] = $alternateMeta['slugs'][$locale] ?? '';
                    $data['alternate_urls'] = $alternateMeta['urls'];
                    if (is_array($data['seo'] ?? null)) {
                        $data['seo']['alternate_urls'] = $alternateMeta['urls'];
                    }
                }
            }

            $canonicalSlug = trim((string) ($data['canonical_slug'] ?? ''));
            if ($canonicalSlug !== '' && $canonicalSlug !== $cleanSlug && !request()->wantsJson()) {
                $canonicalUrl = $data['alternate_urls'][$locale]
                    ?? (Route::has($locale . '.services.show')
                        ? route($locale . '.services.show', ['slug' => $canonicalSlug])
                        : url(($locale === 'en' ? '/en/services/' : '/dich-vu/') . $canonicalSlug));

                return redirect()->to($canonicalUrl, 301);
            }

            if (is_array($data['service'] ?? null)) {
                if (empty($data['service']['hero'])) {
                    $data['service']['hero'] = $data['hero'] ?? [];
                }
                if (empty($data['service']['toc_items'])) {
                    $data['service']['toc_items'] = $data['toc_items'] ?? [];
                }
                if (empty($data['service']['tocItems'])) {
                    $data['service']['tocItems'] = $data['service']['toc_items'];
                }
                if (empty($data['service']['sections'])) {
                    $data['service']['sections'] = $data['sections'] ?? [];
                }
                if (empty($data['service']['steps'])) {
                    $data['service']['steps'] = $data['steps'] ?? [];
                }
                if (empty($data['service']['checklist_items'])) {
                    $data['service']['checklist_items'] = $data['checklist_items'] ?? [];
                }
                if (empty($data['service']['checklistItems'])) {
                    $data['service']['checklistItems'] = $data['service']['checklist_items'];
                }
            }

            if (empty($data['hero'])) {
                $data['hero'] = $data['service']['hero'] ?? [];
            }
            if (empty($data['toc_items'])) {
                $data['toc_items'] = $data['service']['toc_items'] ?? [];
            }
            if (empty($data['tocItems'])) {
                $data['tocItems'] = $data['toc_items'];
            }
            if (empty($data['sections'])) {
                $data['sections'] = $data['service']['sections'] ?? [];
            }
            if (empty($data['steps'])) {
                $data['steps'] = $data['service']['steps'] ?? [];
            }
            if (empty($data['checklist_items'])) {
                $data['checklist_items'] = $data['service']['checklist_items'] ?? [];
            }
            if (empty($data['checklistItems'])) {
                $data['checklistItems'] = $data['checklist_items'];
            }

            if (request()->wantsJson()) {
                return response()->json($data);
            }

            return Inertia::render('Services/Show', $data)
                ->withViewData([
                    'seo' => $data['seo'],
                    'alternate_urls' => $data['alternate_urls'] ?? null,
                ]);
        } catch (\Throwable $th) {
            report($th);
            return abort(404);
        }
    }
}
