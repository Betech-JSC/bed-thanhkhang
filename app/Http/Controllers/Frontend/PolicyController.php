<?php

namespace App\Http\Controllers\Frontend;

use Inertia\Inertia;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Route;
use App\Models\Policy\Policy;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PolicyController extends Controller
{
    public $model = Policy::class;

    public function index()
    {
        try {
            return $this->renderDataPage();
        } catch (HttpException $e) {
            throw $e;
        } catch (\Throwable $th) {
            report($th);
            return abort(500);
        }
    }

    public function show($slug)
    {
        try {
            return $this->renderDataPage($slug);
        } catch (HttpException $e) {
            throw $e;
        } catch (\Throwable $th) {
            report($th);
            return abort(404);
        }
    }

    public function renderDataPage($slug = null)
    {
        try {
            $policies = Policy::query()
                ->active()
                ->sortByPosition()
                ->get()
                ->map(function ($item) {
                    $transformed = $item->transform();
                    $transformed['seo_slug'] = $item->seo_slug ?? null;
                    $transformed['seo_meta_title'] = $item->seo_meta_title ?? null;
                    $transformed['seo_meta_description'] = $item->seo_meta_description ?? null;

                    return $transformed;
                });
        } catch (\Throwable $th) {
            report($th);
            $policies = collect();
        }

        $locale = current_locale();
        $content = null;

        if (!empty($slug)) {
            $cleanSlug = trim(urldecode((string) $slug));
            $content = $policies->first(function ($item) use ($cleanSlug) {
                return ($item['slug'] ?? '') === $cleanSlug
                    || ($item['seo_slug'] ?? '') === $cleanSlug
                    || ($item['slug_vi'] ?? '') === $cleanSlug
                    || ($item['slug_en'] ?? '') === $cleanSlug;
            });

            if (!$content) {
                return abort(404);
            }

            $canonicalSlug = trim((string) ($content['slug'] ?? ''));
            if ($canonicalSlug !== '' && $canonicalSlug !== $cleanSlug && !request()->wantsJson()) {
                $routeName = $locale . '.policies.show';
                $canonicalUrl = Route::has($routeName)
                    ? route($routeName, ['slug' => $canonicalSlug])
                    : url(($locale === 'en' ? '/en/policies/' : '/chinh-sach/') . $canonicalSlug);

                return redirect()->to($canonicalUrl, 301);
            }
        } else {
            $content = $policies->isNotEmpty() ? $policies->first() : null;
        }

        $canonicalDetailUrl = null;
        $alternateUrls = null;

        if (is_array($content)) {
            $viSlug = trim((string) (($content['slug_vi'] ?? '') ?: ($content['slug'] ?? '')));
            $enSlug = trim((string) (($content['slug_en'] ?? '') ?: ($content['slug'] ?? '')));

            $viUrl = $viSlug !== ''
                ? (Route::has('vi.policies.show') ? route('vi.policies.show', ['slug' => $viSlug]) : url('/chinh-sach/' . $viSlug))
                : url('/chinh-sach');
            $enUrl = $enSlug !== ''
                ? (Route::has('en.policies.show') ? route('en.policies.show', ['slug' => $enSlug]) : url('/en/policies/' . $enSlug))
                : url('/en/policies');

            $alternateUrls = [
                'vi' => $viUrl,
                'en' => $enUrl,
            ];

            if (empty($slug)) {
                $canonicalSlug = trim((string) ($content['slug'] ?? ''));
                if ($canonicalSlug !== '') {
                    $routeName = $locale . '.policies.show';
                    $canonicalDetailUrl = Route::has($routeName)
                        ? route($routeName, ['slug' => $canonicalSlug])
                        : url(($locale === 'en' ? '/en/policies/' : '/chinh-sach/') . $canonicalSlug);
                }
            }
        }

        $seo = [
            'title' => $content['seo_meta_title'] ?? $content['title'] ?? null,
            'description' => $content['seo_meta_description'] ?? null,
        ];

        if ($canonicalDetailUrl !== null) {
            $seo['seo_canonical'] = $canonicalDetailUrl;
            $seo['canonical'] = $canonicalDetailUrl;
        }

        if ($alternateUrls !== null) {
            $seo['alternate_urls'] = $alternateUrls;
        }

        $data = [
            'list_sidebar' => $policies->values()->all(),
            'content' => $content,
            'seo' => $seo,
        ];

        if ($alternateUrls !== null) {
            $data['alternate_urls'] = $alternateUrls;
        }

        if (request()->wantsJson()) {
            return response()->json($data);
        }

        return Inertia::render('Policy', $data)
            ->withViewData([
                'seo' => $seo,
                'alternate_urls' => $alternateUrls,
            ]);
    }
}
