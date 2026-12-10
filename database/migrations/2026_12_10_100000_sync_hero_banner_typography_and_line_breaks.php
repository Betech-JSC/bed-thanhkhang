<?php

use App\Models\Config;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use JamstackVietnam\Slider\Models\Slider;

return new class extends Migration
{
    /**
     * Self-contained, idempotent, non-destructive migration unifying Home Hero Banner
     * typography (clearing stale per-slide custom_fields) and applying exact Figma line breaks
     * across HOME_SLIDER (slides 30/20/10) and BANNER_ABOUT_HERO while preserving all
     * existing images, CTAs, and links.
     */
    public function up(): void
    {
        if (!Schema::hasTable('sliders') || !Schema::hasTable('slider_translations')) {
            return;
        }

        $now = now();

        $homeSlides = [
            [
                'position_sort' => 30,
                'vi' => [
                    'subtitle' => "Tư vấn lựa chọn sản phẩm đúng thông số và\nđiều kiện vận hành",
                    'title' => "LINH KIỆN - THIẾT BỊ\nTRUYỀN ĐỘNG ĐA NGÀNH",
                    'description' => 'Đáp ứng đa dạng ứng dụng: tay vịn - xích tải thang cuốn, xích truyền động bãi đỗ xe thông minh, xích băng tải hàng hoá, xích dây chuyền sản xuất, đóng gói',
                ],
                'en' => [
                    'subtitle' => "Technical consultation tailored to exact\nspecifications and operating conditions",
                    'title' => "MULTI-INDUSTRY POWER\nTRANSMISSION COMPONENTS",
                    'description' => 'Serving diverse applications: escalator handrails and step chains, smart parking drive chains, baggage conveyor chains, production and packaging lines',
                ],
            ],
            [
                'position_sort' => 20,
                'vi' => [
                    'subtitle' => 'Định hướng năng lượng xanh',
                    'title' => "GIẢI PHÁP THÔNG GIÓ\nTIẾT KIỆM ĐIỆN CHO\nNHÀ XƯỞNG, TRANG TRẠI",
                    'description' => "Quạt BLDC thông minh: tiết kiệm điện, điều tốc chính xác, vận hành bền bỉ\ncho trang trại và nhà xưởng hiện đại",
                ],
                'en' => [
                    'subtitle' => 'Green Energy Orientation',
                    'title' => "ENERGY-SAVING VENTILATION\nSOLUTIONS FOR\nFACTORIES & FARMS",
                    'description' => "Smart BLDC fans: energy-saving, precise speed control, durable operation\nfor modern farms and industrial factories",
                ],
            ],
            [
                'position_sort' => 10,
                'vi' => [
                    'subtitle' => 'Đối tác tin cậy',
                    'title' => "THÀNH KHANG CHỦ ĐỘNG\nKHÁCH HÀNG THUẬN TIỆN",
                    'description' => 'Quy trình vận hành minh bạch, hồ sơ chuẩn, nguồn hàng ổn định; giảm rủi ro và chi phí cho bộ phận mua hàng',
                ],
                'en' => [
                    'subtitle' => 'Trusted Partner',
                    'title' => "PROACTIVE THANH KHANG\nSEAMLESS FOR CUSTOMERS",
                    'description' => 'Transparent operations, complete documentation, stable supply — reducing risk and procurement costs for your purchasing team',
                ],
            ],
        ];

        $aboutHeroTitles = [
            'vi' => "KẾT NỐI UY TÍN\nĐỒNG HÀNH DÀI LÂU",
            'en' => "TRUSTED CONNECTIONS\nLONG-TERM PARTNERSHIP",
        ];

        DB::transaction(function () use ($homeSlides, $aboutHeroTitles, $now) {
            // 1. Unify HOME_SLIDER typography & line breaks (preserve existing images, CTAs & links)
            $activeHomeSliders = DB::table('sliders')
                ->whereNull('deleted_at')
                ->where('position_display', 'HOME_SLIDER')
                ->where('status', Slider::STATUS_ACTIVE)
                ->orderByDesc('position_sort')
                ->orderByDesc('id')
                ->get()
                ->values();

            $usedIds = [];
            foreach ($homeSlides as $idx => $slideSpec) {
                $target = $activeHomeSliders->first(function ($row) use ($slideSpec, $usedIds) {
                    return (int) $row->position_sort === (int) $slideSpec['position_sort']
                        && !in_array((int) $row->id, $usedIds, true);
                });

                if (!$target) {
                    $target = $activeHomeSliders->get($idx);
                }

                if (!$target || in_array((int) $target->id, $usedIds, true)) {
                    continue;
                }

                $sliderId = (int) $target->id;
                $usedIds[] = $sliderId;

                DB::table('sliders')
                    ->where('id', $sliderId)
                    ->update(['updated_at' => $now]);

                foreach (['vi', 'en'] as $locale) {
                    $tr = $slideSpec[$locale];
                    $existingTrans = DB::table('slider_translations')
                        ->where('slider_id', $sliderId)
                        ->where('locale', $locale)
                        ->first();

                    if ($existingTrans) {
                        DB::table('slider_translations')
                            ->where('id', $existingTrans->id)
                            ->update([
                                'subtitle' => $tr['subtitle'],
                                'title' => $tr['title'],
                                'description' => $tr['description'],
                                'custom_fields' => null,
                            ]);
                    }
                }
            }

            // 2. Fix BANNER_ABOUT_HERO title line break (preserve existing image, subtitle, description, links)
            $aboutHero = DB::table('sliders')
                ->whereNull('deleted_at')
                ->where('position_display', 'BANNER_ABOUT_HERO')
                ->where('status', Slider::STATUS_ACTIVE)
                ->orderByDesc('position_sort')
                ->orderByDesc('id')
                ->first();

            if ($aboutHero) {
                DB::table('sliders')
                    ->where('id', $aboutHero->id)
                    ->update(['updated_at' => $now]);

                foreach ($aboutHeroTitles as $locale => $title) {
                    DB::table('slider_translations')
                        ->where('slider_id', $aboutHero->id)
                        ->where('locale', $locale)
                        ->update([
                            'title' => $title,
                            'custom_fields' => null,
                        ]);
                }
            }
        });

        try {
            if (class_exists(Slider::class)) {
                Slider::clearSliderCaches();
            }
        } catch (\Throwable $e) {
            // Safe ignore if cache store unavailable during CLI migration
        }

        try {
            if (class_exists(Config::class)) {
                Config::clearBrandCaches();
            }
        } catch (\Throwable $e) {
            // Safe ignore
        }
    }

    public function down(): void
    {
        // Non-destructive rollback to protect live CMS slider content.
    }
};
