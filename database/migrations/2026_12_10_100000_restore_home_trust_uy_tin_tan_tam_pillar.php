<?php

use App\Models\Config;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use JamstackVietnam\Slider\Models\Slider;

return new class extends Migration
{
    /**
     * Self-contained, idempotent, non-destructive data migration restoring the 5th
     * Homepage "Vì sao khách hàng tin tưởng chọn Thành Khang?" pillar:
     *   - "Uy tín, tận tâm: Đặt sự hài lòng của khách hàng về chất lượng sản phẩm - dịch vụ lên hàng đầu"
     * at position_sort = 50 (1st pillar) alongside the 4 existing T1-07 pillars
     * (position_sort = 40, 30, 20, 10), updating BANNER_HOME_TRUST description back
     * to "5 giá trị cốt lõi...", and preserving existing background image & custom_fields.
     */
    public function up(): void
    {
        if (!Schema::hasTable('sliders') || !Schema::hasTable('slider_translations')) {
            return;
        }

        $now = now();

        DB::transaction(function () use ($now) {
            $this->syncTrustBannerDescription($now);
            $this->syncTrustPillars($now);
        });

        $this->clearRelatedCaches();
    }

    /**
     * Safe no-op: never destructively delete or revert live CMS-managed content on rollback.
     */
    public function down(): void
    {
        // Intentionally left empty to protect live CMS content.
    }

    protected function syncTrustBannerDescription($now): void
    {
        $trustBanner = DB::table('sliders')
            ->whereNull('deleted_at')
            ->where('position_display', 'BANNER_HOME_TRUST')
            ->orderByRaw("CASE WHEN status = 'ACTIVE' THEN 0 ELSE 1 END")
            ->orderByDesc('position_sort')
            ->orderByDesc('id')
            ->first();

        if (!$trustBanner) {
            return;
        }

        DB::table('sliders')
            ->where('id', $trustBanner->id)
            ->update(['updated_at' => $now]);

        $descriptions = [
            'vi' => '5 giá trị cốt lõi tạo nên niềm tin của các đối tác công nghiệp tại Thành Khang',
            'en' => '5 core values that earn the trust of industrial partners at Thanh Khang',
        ];

        foreach ($descriptions as $locale => $description) {
            DB::table('slider_translations')
                ->where('slider_id', $trustBanner->id)
                ->where('locale', $locale)
                ->update(['description' => $description]);
        }
    }

    protected function syncTrustPillars($now): void
    {
        $pillars = [
            [
                'position_sort' => 50,
                'image_path' => '/assets/svg/icons/trust-thumbs-up.svg',
                'match_titles' => ['Uy tín, tận tâm', 'Uy tín tận tâm'],
                'vi' => [
                    'title' => 'Uy tín, tận tâm',
                    'description' => 'Đặt sự hài lòng của khách hàng về chất lượng sản phẩm - dịch vụ lên hàng đầu',
                    'alt' => 'Uy tín, tận tâm',
                ],
                'en' => [
                    'title' => 'Dedicated Integrity',
                    'description' => 'Putting customer satisfaction in product quality and service excellence first',
                    'alt' => 'Dedicated Integrity',
                ],
            ],
            [
                'position_sort' => 40,
                'image_path' => '/assets/svg/icons/trust-check-circle.svg',
                'match_titles' => ['Hàng rõ nguồn gốc', 'Hàng chính hãng'],
                'vi' => [
                    'title' => 'Hàng rõ nguồn gốc',
                    'description' => 'Sản phẩm nhập khẩu có chứng từ CO/CQ minh bạch, cam kết bảo hành chính hãng',
                    'alt' => 'Hàng rõ nguồn gốc',
                ],
                'en' => [
                    'title' => 'Verified Origin',
                    'description' => 'Imported products with transparent CO/CQ documentation and genuine manufacturer warranty',
                    'alt' => 'Verified Origin',
                ],
            ],
            [
                'position_sort' => 30,
                'image_path' => '/assets/svg/icons/trust-clipboard.svg',
                'match_titles' => ['Quy trình tối ưu'],
                'vi' => [
                    'title' => 'Quy trình tối ưu',
                    'description' => 'Nâng cao chất lượng quản lý dữ liệu, chủ động cập nhật tới khách hàng thông tin tiến độ, dữ liệu, lịch sử đơn hàng',
                    'alt' => 'Quy trình tối ưu',
                ],
                'en' => [
                    'title' => 'Optimized Process',
                    'description' => 'Structured order data management with proactive updates on progress, specifications, and order history',
                    'alt' => 'Optimized Process',
                ],
            ],
            [
                'position_sort' => 20,
                'image_path' => '/assets/svg/icons/trust-truck.svg',
                'match_titles' => ['Giao hàng toàn quốc', 'Giao hàng nhanh'],
                'vi' => [
                    'title' => 'Giao hàng toàn quốc',
                    'description' => 'Theo tiến độ đã cam kết với từng khách hàng.',
                    'alt' => 'Giao hàng toàn quốc',
                ],
                'en' => [
                    'title' => 'Nationwide Delivery',
                    'description' => 'Delivered reliably according to the schedule committed to every customer.',
                    'alt' => 'Nationwide Delivery',
                ],
            ],
            [
                'position_sort' => 10,
                'image_path' => '/assets/svg/icons/trust-tool.svg',
                'match_titles' => ['Dịch vụ sau bán', 'Hỗ trợ kỹ thuật'],
                'vi' => [
                    'title' => 'Dịch vụ sau bán',
                    'description' => 'Đáp ứng kịp thời nhu cầu đổi, trả, bảo hành vật tư của khách hàng',
                    'alt' => 'Dịch vụ sau bán',
                ],
                'en' => [
                    'title' => 'After-Sales Service',
                    'description' => 'Prompt response for product exchanges, returns, and warranty support whenever needed',
                    'alt' => 'After-Sales Service',
                ],
            ],
        ];

        $existingSliders = DB::table('sliders')
            ->whereNull('deleted_at')
            ->where('position_display', 'HOME_TRUST_PILLARS')
            ->orderByRaw("CASE WHEN status = 'ACTIVE' THEN 0 ELSE 1 END")
            ->orderByDesc('position_sort')
            ->orderByDesc('id')
            ->get()
            ->values();

        $viTitleBySliderId = [];
        if ($existingSliders->isNotEmpty()) {
            $viTranslations = DB::table('slider_translations')
                ->whereIn('slider_id', $existingSliders->pluck('id')->all())
                ->where('locale', 'vi')
                ->get();
            foreach ($viTranslations as $tr) {
                $viTitleBySliderId[(int) $tr->slider_id] = trim((string) ($tr->title ?? ''));
            }
        }

        // Phase 1: Match existing rows by VI title first so per-pillar custom_fields stay attached to their pillar.
        $matchedSliderIds = [];
        $usedSliderIds = [];

        foreach ($pillars as $idx => $pillar) {
            foreach ($existingSliders as $slider) {
                $sid = (int) $slider->id;
                if (in_array($sid, $usedSliderIds, true)) {
                    continue;
                }
                $viTitle = $viTitleBySliderId[$sid] ?? '';
                if ($viTitle !== '' && in_array($viTitle, $pillar['match_titles'], true)) {
                    $matchedSliderIds[$idx] = $sid;
                    $usedSliderIds[] = $sid;
                    break;
                }
            }
        }

        // Phase 2: Assign any remaining unmatched pillars to unused existing rows (reactivating INACTIVE rows before inserting).
        foreach ($pillars as $idx => $pillar) {
            if (isset($matchedSliderIds[$idx])) {
                continue;
            }
            foreach ($existingSliders as $slider) {
                $sid = (int) $slider->id;
                if (in_array($sid, $usedSliderIds, true)) {
                    continue;
                }
                $matchedSliderIds[$idx] = $sid;
                $usedSliderIds[] = $sid;
                break;
            }
        }

        // Phase 3: Upsert all 5 pillars cleanly (preserving existing custom_fields).
        $activeIds = [];
        foreach ($pillars as $idx => $pillar) {
            $sort = (int) $pillar['position_sort'];

            if (isset($matchedSliderIds[$idx])) {
                $sliderId = $matchedSliderIds[$idx];
                DB::table('sliders')
                    ->where('id', $sliderId)
                    ->update([
                        'status' => Slider::STATUS_ACTIVE,
                        'position_sort' => $sort,
                        'updated_at' => $now,
                    ]);
            } else {
                $sliderId = (int) DB::table('sliders')->insertGetId([
                    'status' => Slider::STATUS_ACTIVE,
                    'position_display' => 'HOME_TRUST_PILLARS',
                    'position_sort' => $sort,
                    'is_video' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $activeIds[] = $sliderId;

            foreach (['vi', 'en'] as $locale) {
                $tr = $pillar[$locale];
                $imageJson = json_encode([
                    'path' => $pillar['image_path'],
                    'alt' => $tr['alt'],
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

                $existingTrans = DB::table('slider_translations')
                    ->where('slider_id', $sliderId)
                    ->where('locale', $locale)
                    ->first();

                if ($existingTrans) {
                    DB::table('slider_translations')
                        ->where('id', $existingTrans->id)
                        ->update([
                            'title' => $tr['title'],
                            'description' => $tr['description'],
                            'image' => $imageJson,
                            'image_mobile' => $imageJson,
                        ]);
                } else {
                    DB::table('slider_translations')->insert([
                        'slider_id' => $sliderId,
                        'locale' => $locale,
                        'title' => $tr['title'],
                        'subtitle' => null,
                        'description' => $tr['description'],
                        'primary_cta_text' => null,
                        'primary_cta_link' => null,
                        'secondary_cta_text' => null,
                        'secondary_cta_link' => null,
                        'link' => null,
                        'target' => '_self',
                        'image' => $imageJson,
                        'image_mobile' => $imageJson,
                        'custom_fields' => null,
                    ]);
                }
            }
        }

        // Mark any surplus rows beyond the 5 pillars INACTIVE (never hard-delete).
        $surplusIds = $existingSliders
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->reject(fn (int $id) => in_array($id, $activeIds, true))
            ->values()
            ->all();

        if (!empty($surplusIds)) {
            DB::table('sliders')
                ->whereIn('id', $surplusIds)
                ->update([
                    'status' => Slider::STATUS_INACTIVE,
                    'updated_at' => $now,
                ]);
        }
    }

    protected function clearRelatedCaches(): void
    {
        try {
            if (class_exists(Slider::class)) {
                Slider::clearSliderCaches();
            }
        } catch (\Throwable $e) {
            // Safe ignore if cache store is unavailable during migration
        }

        try {
            if (class_exists(Config::class)) {
                Config::clearBrandCaches();
            }
        } catch (\Throwable $e) {
            // Safe ignore
        }

        try {
            $locales = config('app.locales', ['vi', 'en']);
            foreach ($locales as $locale) {
                Cache::forget('home_page_data_' . $locale);
                Cache::forget('inertia_layout_shared_data_' . $locale);
            }
        } catch (\Throwable $e) {
            // Safe ignore
        }
    }
};
