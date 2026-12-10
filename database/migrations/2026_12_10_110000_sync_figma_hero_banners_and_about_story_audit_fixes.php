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
     * Self-contained, idempotent, non-destructive data migration:
     * 1. Updates Homepage Hero Banner 2 (HOME_SLIDER, position_sort = 20) to
     *    /assets/images/homepage/hero-banner-2-bldc-figma.webp (VI & EN),
     *    preserving exact Tab 1 Row 5 copy, CTAs, and custom_fields.
     * 2. Updates Homepage Hero Banner 3 (HOME_SLIDER, position_sort = 10) to
     *    /assets/images/homepage/hero-banner-3-dossier-figma.webp (VI & EN),
     *    preserving exact Tab 1 Row 6 copy, CTAs, and custom_fields.
     * 3. Polishes About Page Story CMS settings (Tab 1 Row 15):
     *    - Eliminates back-to-back duplicate company name between about_story_heading
     *      and about_story_paragraph_1 while keeping verbatim Tab 1 Row 9/15 copy.
     *    - Formats about_story_commitment (VI & EN) on 2 lines (\n) matching Homepage.
     */
    public function up(): void
    {
        $now = now();

        DB::transaction(function () use ($now) {
            if (Schema::hasTable('sliders') && Schema::hasTable('slider_translations')) {
                $this->syncHeroBannerImages($now);
            }

            if (Schema::hasTable('settings')) {
                $this->syncAboutStorySettings($now);
            }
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

    protected function syncHeroBannerImages($now): void
    {
        $activeSliders = DB::table('sliders')
            ->whereNull('deleted_at')
            ->where('position_display', 'HOME_SLIDER')
            ->where('status', Slider::STATUS_ACTIVE)
            ->orderByDesc('position_sort')
            ->orderByDesc('id')
            ->get()
            ->values();

        if ($activeSliders->isEmpty()) {
            return;
        }

        $targets = [
            [
                'position_sort' => 20,
                'fallback_index' => 1,
                'image_path' => '/assets/images/homepage/hero-banner-2-bldc-figma.webp',
                'fallback_alt' => [
                    'vi' => 'Giải pháp thông gió tiết kiệm điện cho nhà xưởng, trang trại - Quạt BLDC Thành Khang',
                    'en' => 'Energy-Saving Ventilation Solutions for Factories and Farms - Thanh Khang BLDC Fans',
                ],
                'fallback_trans' => [
                    'vi' => [
                        'subtitle' => 'Định hướng năng lượng xanh',
                        'title' => 'Giải pháp thông gió tiết kiệm điện cho nhà xưởng, trang trại',
                        'description' => 'Quạt BLDC thông minh: tiết kiệm điện, điều tốc chính xác, vận hành bền bỉ cho trang trại và nhà xưởng hiện đại',
                        'primary_cta_text' => 'Xem sản phẩm',
                        'primary_cta_link' => '/san-pham?category=quat-bldc',
                        'secondary_cta_text' => 'Liên hệ báo giá',
                        'secondary_cta_link' => '#contact-section',
                        'link' => '/san-pham?category=quat-bldc',
                        'target' => '_self',
                    ],
                    'en' => [
                        'subtitle' => 'Green Energy Direction',
                        'title' => 'Energy-Saving Ventilation Solutions for Factories & Farms',
                        'description' => 'Smart BLDC fans: energy-efficient, precise speed control, and durable operation for modern farms and factories',
                        'primary_cta_text' => 'View Products',
                        'primary_cta_link' => '/en/products?category=bldc-industrial-fans',
                        'secondary_cta_text' => 'Request a Quote',
                        'secondary_cta_link' => '#contact-section',
                        'link' => '/en/products?category=bldc-industrial-fans',
                        'target' => '_self',
                    ],
                ],
            ],
            [
                'position_sort' => 10,
                'fallback_index' => 2,
                'image_path' => '/assets/images/homepage/hero-banner-3-dossier-figma.webp',
                'fallback_alt' => [
                    'vi' => 'Thành Khang chủ động - Khách hàng thuận tiện',
                    'en' => 'Proactive Thanh Khang - Convenient for Customers',
                ],
                'fallback_trans' => [
                    'vi' => [
                        'subtitle' => 'Đối tác tin cậy',
                        'title' => 'Thành Khang chủ động - Khách hàng thuận tiện',
                        'description' => 'Quy trình vận hành minh bạch, hồ sơ chuẩn, nguồn hàng ổn định; giảm rủi ro và chi phí cho bộ phận mua hàng',
                        'primary_cta_text' => 'Liên hệ tư vấn',
                        'primary_cta_link' => '#contact-section',
                        'secondary_cta_text' => 'Nhận báo giá nhanh',
                        'secondary_cta_link' => 'https://zalo.me/42371340851284318',
                        'link' => '#contact-section',
                        'target' => '_self',
                    ],
                    'en' => [
                        'subtitle' => 'Trusted Partner',
                        'title' => 'Proactive Thanh Khang — Convenient for Customers',
                        'description' => 'Transparent operations, compliant documentation, and stable supply — reducing risks and procurement costs for your purchasing team',
                        'primary_cta_text' => 'Contact Consultation',
                        'primary_cta_link' => '#contact-section',
                        'secondary_cta_text' => 'Get Quick Quote',
                        'secondary_cta_link' => 'https://zalo.me/42371340851284318',
                        'link' => '#contact-section',
                        'target' => '_self',
                    ],
                ],
            ],
        ];

        foreach ($targets as $target) {
            $slider = $activeSliders->first(
                static fn ($row): bool => (int) $row->position_sort === (int) $target['position_sort']
            ) ?? $activeSliders->get($target['fallback_index']);

            if (!$slider) {
                continue;
            }

            $sliderId = (int) $slider->id;

            DB::table('sliders')
                ->where('id', $sliderId)
                ->update(['updated_at' => $now]);

            foreach (['vi', 'en'] as $locale) {
                $existingTrans = DB::table('slider_translations')
                    ->where('slider_id', $sliderId)
                    ->where('locale', $locale)
                    ->first();

                $existingAlt = '';
                if ($existingTrans && !empty($existingTrans->image)) {
                    $decoded = json_decode((string) $existingTrans->image, true);
                    if (is_array($decoded) && !empty($decoded['alt']) && is_string($decoded['alt'])) {
                        $existingAlt = trim($decoded['alt']);
                    }
                }

                $alt = $existingAlt !== '' ? $existingAlt : $target['fallback_alt'][$locale];
                $imageJson = json_encode([
                    'path' => $target['image_path'],
                    'alt' => $alt,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

                if ($existingTrans) {
                    // Update ONLY image & image_mobile so existing copy, CTAs, and custom_fields are strictly preserved.
                    DB::table('slider_translations')
                        ->where('id', $existingTrans->id)
                        ->update([
                            'image' => $imageJson,
                            'image_mobile' => $imageJson,
                        ]);
                } else {
                    $fallback = $target['fallback_trans'][$locale];
                    DB::table('slider_translations')->insert([
                        'slider_id' => $sliderId,
                        'locale' => $locale,
                        'title' => $fallback['title'],
                        'subtitle' => $fallback['subtitle'],
                        'description' => $fallback['description'],
                        'primary_cta_text' => $fallback['primary_cta_text'],
                        'primary_cta_link' => $fallback['primary_cta_link'],
                        'secondary_cta_text' => $fallback['secondary_cta_text'],
                        'secondary_cta_link' => $fallback['secondary_cta_link'],
                        'link' => $fallback['link'],
                        'target' => $fallback['target'],
                        'image' => $imageJson,
                        'image_mobile' => $imageJson,
                        'custom_fields' => null,
                    ]);
                }
            }
        }
    }

    protected function syncAboutStorySettings($now): void
    {
        $settings = [
            'about_story_eyebrow' => 'Câu chuyện của chúng tôi',
            'about_story_eyebrow_en' => 'Our Story',
            'about_story_heading' => "Không chỉ là sản phẩm\nLà giải pháp và sự an tâm",
            'about_story_heading_en' => "More Than Just Products\nSolutions and Peace of Mind",
            'about_story_paragraph_1' => 'Công ty TNHH Thương Mại và Dịch Vụ Kỹ Thuật Thành Khang là đại lý được uỷ quyền phân phối các sản phẩm thiết bị, linh kiện truyền động tại Việt Nam: tay vịn thang cuốn, xích tải, dây đai công nghiệp.',
            'about_story_paragraph_1_en' => 'Thanh Khang Trading and Technical Services Co., Ltd is an authorized distributor of power transmission equipment and components in Vietnam: escalator handrails, conveyor chains, and industrial belts.',
            'about_story_paragraph_2' => 'Thành Khang không chỉ phân phối sản phẩm – chúng tôi mang đến sự an tâm về dịch vụ tư vấn - xử lý đơn hàng, sự tin cậy về chất lượng sản phẩm và sự kết nối - đồng hành trực tiếp từ nhà sản xuất thiết bị.',
            'about_story_paragraph_2_en' => 'Thanh Khang does more than distribute products — we bring peace of mind through responsive consultation and order processing, trusted product quality, and direct factory-backed partnership.',
            'about_story_paragraph_3' => '',
            'about_story_paragraph_3_en' => '',
            'about_story_commitment' => "\"Đúng nguồn gốc – Đúng thông số – Đúng tiến độ\"\nĐó là cam kết chúng tôi mang đến cho mỗi khách hàng",
            'about_story_commitment_en' => "\"Genuine Origin – Exact Specifications – On-Time Delivery\"\nThat is the commitment we deliver to every customer",
        ];

        foreach ($settings as $name => $val) {
            $existing = DB::table('settings')
                ->where('group', 'general')
                ->where('name', $name)
                ->first();

            if ($existing) {
                DB::table('settings')
                    ->where('id', $existing->id)
                    ->update([
                        'val' => $val,
                        'updated_at' => $now,
                    ]);
            } else {
                DB::table('settings')->insert([
                    'group' => 'general',
                    'name' => $name,
                    'val' => $val,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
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
                Cache::forget('history_index_' . $locale);
                Cache::forget('global_settings_' . $locale);
            }
        } catch (\Throwable $e) {
            // Safe ignore
        }
    }
};
