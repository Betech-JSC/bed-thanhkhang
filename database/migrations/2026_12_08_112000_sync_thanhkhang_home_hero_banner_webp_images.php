<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use JamstackVietnam\Slider\Models\Slider;

return new class extends Migration
{
    /**
     * Self-contained, idempotent data migration syncing the 3 Homepage Hero Banner
     * slides (HOME_SLIDER) with the verified Figma clean .webp background images,
     * refreshed VI/EN alt texts, and approved Google Sheet Rows 4-6 VI copy/CTAs
     * while preserving existing slider_translations.custom_fields (e.g. title_font_size).
     */
    public function up(): void
    {
        if (!Schema::hasTable('sliders') || !Schema::hasTable('slider_translations')) {
            return;
        }

        $now = now();

        $slides = [
            [
                'position_sort' => 30,
                'image_path' => '/assets/images/homepage/hero-banner-1.webp',
                'vi' => [
                    'subtitle' => 'Chuẩn quy cách, sẵn sàng cung ứng',
                    'title' => 'Linh kiện thang cuốn chính hãng',
                    'description' => 'Cung ứng tay vịn thang cuốn Semperit độc quyền tại Việt Nam cùng xích thang cuốn và vật tư thay thế chính hãng - Tư vấn lựa chọn sản phẩm đúng thông số và điều kiện vận hành',
                    'primary_cta_text' => 'Xem sản phẩm',
                    'primary_cta_link' => '/san-pham?category=linh-kien-thang-cuon',
                    'secondary_cta_text' => 'Liên hệ báo giá',
                    'secondary_cta_link' => '#contact-section',
                    'link' => '/san-pham?category=linh-kien-thang-cuon',
                    'alt' => 'Linh kiện thang cuốn chính hãng - Thành Khang',
                ],
                'en' => [
                    'subtitle' => 'Standard Specifications, Ready to Supply',
                    'title' => 'Genuine Escalator Spare Parts',
                    'description' => 'Exclusive distributor of Semperit escalator handrails in Vietnam alongside genuine escalator chains and OEM replacement parts — Technical consultation tailored to your specifications and operating conditions',
                    'primary_cta_text' => 'View Products',
                    'primary_cta_link' => '/en/products?category=escalator-spare-parts',
                    'secondary_cta_text' => 'Request a Quote',
                    'secondary_cta_link' => '#contact-section',
                    'link' => '/en/products?category=escalator-spare-parts',
                    'alt' => 'Genuine Escalator Spare Parts - Thanh Khang',
                ],
            ],
            [
                'position_sort' => 20,
                'image_path' => '/assets/images/homepage/hero-banner-2.webp',
                'vi' => [
                    'subtitle' => 'Đáp ứng nhiều ngành ứng dụng',
                    'title' => 'Đa dạng xích công nghiệp',
                    'description' => 'Giải pháp xích công nghiệp đa ngành: bãi đỗ xe nâng hạ, băng tải hàng hóa, dây chuyền sản xuất, đóng gói - Đồng hành cùng chuyển động liên tục của doanh nghiệp',
                    'primary_cta_text' => 'Xem sản phẩm',
                    'primary_cta_link' => '/san-pham?categories=xich-thang-cuon,xich-bai-do-xe,xich-day-chuyen-dong-goi,xich-bang-tai-nhe,xich-bang-tai-hanh-ly-logistics',
                    'secondary_cta_text' => 'Liên hệ báo giá',
                    'secondary_cta_link' => '#contact-section',
                    'link' => '/san-pham?categories=xich-thang-cuon,xich-bai-do-xe,xich-day-chuyen-dong-goi,xich-bang-tai-nhe,xich-bang-tai-hanh-ly-logistics',
                    'alt' => 'Đa dạng xích công nghiệp - Thành Khang',
                ],
                'en' => [
                    'subtitle' => 'Serving Diverse Industrial Applications',
                    'title' => 'Wide Range of Industrial Chains',
                    'description' => 'Multi-industry industrial chain solutions: automated parking lifts, cargo conveyors, production and packaging lines — Supporting continuous operation across your business',
                    'primary_cta_text' => 'View Products',
                    'primary_cta_link' => '/en/products?categories=escalator-chains,car-parking-lift-chains,packaging-line-chains,light-conveyor-chains,baggage-logistics-conveyor-chains',
                    'secondary_cta_text' => 'Request a Quote',
                    'secondary_cta_link' => '#contact-section',
                    'link' => '/en/products?categories=escalator-chains,car-parking-lift-chains,packaging-line-chains,light-conveyor-chains,baggage-logistics-conveyor-chains',
                    'alt' => 'Wide Range of Industrial Chains - Thanh Khang',
                ],
            ],
            [
                'position_sort' => 10,
                'image_path' => '/assets/images/homepage/hero-banner-3.webp',
                'vi' => [
                    'subtitle' => 'Đối tác dự án tin cậy',
                    'title' => 'Đủ hồ sơ - Nghiệm thu thuận lợi',
                    'description' => 'Quy trình vận hành minh bạch, cung cấp đầy đủ CO/CQ, hóa đơn VAT - Rút ngắn thời gian hoàn tất nghiệm thu',
                    'primary_cta_text' => 'Liên hệ tư vấn',
                    'primary_cta_link' => '#contact-section',
                    'secondary_cta_text' => 'Nhận báo giá nhanh',
                    'secondary_cta_link' => 'https://zalo.me/42371340851284318',
                    'link' => '/san-pham',
                    'alt' => 'Đủ hồ sơ - Nghiệm thu thuận lợi - Thành Khang',
                ],
                'en' => [
                    'subtitle' => 'Trusted Project Partner',
                    'title' => 'Complete Documentation — Smooth Handover',
                    'description' => 'Transparent operational process with complete CO/CQ certifications and VAT invoices — Shortening project inspection and handover timelines',
                    'primary_cta_text' => 'Contact for Consultation',
                    'primary_cta_link' => '#contact-section',
                    'secondary_cta_text' => 'Get a Quick Quote',
                    'secondary_cta_link' => 'https://zalo.me/42371340851284318',
                    'link' => '/en/products',
                    'alt' => 'Complete Documentation — Smooth Handover - Thanh Khang',
                ],
            ],
        ];

        $legacyEnTitles = [
            'ENDURING MOTION',
            'ESCALATOR & CAR LIFT SPARE PARTS',
            'ESCALATOR & CAR PARKING LIFT PARTS',
            'GENUINE IMPORTED INDUSTRIAL CONVEYOR CHAINS',
            'UNIVERSAL CHAINS INDUSTRIAL CONVEYOR CHAINS',
        ];

        DB::transaction(function () use ($slides, $legacyEnTitles, $now) {
            $existingSliders = DB::table('sliders')
                ->whereNull('deleted_at')
                ->where('position_display', 'HOME_SLIDER')
                ->where('status', 'ACTIVE')
                ->orderByDesc('position_sort')
                ->orderByDesc('id')
                ->get()
                ->values();

            foreach ($slides as $idx => $slideData) {
                $existingSlider = $existingSliders->get($idx);

                if ($existingSlider) {
                    $sliderId = (int) $existingSlider->id;
                    DB::table('sliders')
                        ->where('id', $sliderId)
                        ->update([
                            'updated_at' => $now,
                        ]);
                } else {
                    $sliderId = (int) DB::table('sliders')->insertGetId([
                        'status' => 'ACTIVE',
                        'position_display' => 'HOME_SLIDER',
                        'position_sort' => $slideData['position_sort'],
                        'is_video' => 0,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                foreach (['vi', 'en'] as $locale) {
                    $tr = $slideData[$locale];
                    $imageJson = json_encode([
                        'path' => $slideData['image_path'],
                        'alt' => $tr['alt'],
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

                    $existingTrans = DB::table('slider_translations')
                        ->where('slider_id', $sliderId)
                        ->where('locale', $locale)
                        ->first();

                    if ($existingTrans) {
                        if ($locale === 'vi') {
                            // Sync approved VI copy, CTAs, and new WebP images while preserving custom_fields
                            DB::table('slider_translations')
                                ->where('id', $existingTrans->id)
                                ->update([
                                    'subtitle' => $tr['subtitle'],
                                    'title' => $tr['title'],
                                    'description' => $tr['description'],
                                    'primary_cta_text' => $tr['primary_cta_text'],
                                    'primary_cta_link' => $tr['primary_cta_link'],
                                    'secondary_cta_text' => $tr['secondary_cta_text'],
                                    'secondary_cta_link' => $tr['secondary_cta_link'],
                                    'link' => $tr['link'],
                                    'target' => $existingTrans->target ?: '_self',
                                    'image' => $imageJson,
                                    'image_mobile' => $imageJson,
                                ]);
                        } else {
                            // Always update EN image & image_mobile to new WebP + alt;
                            // preserve live CMS-edited EN copy unless still on legacy seed copy,
                            // and never overwrite custom_fields.
                            $currentEnTitle = trim((string) ($existingTrans->title ?? ''));
                            $isLegacyOrEmptyEn = $currentEnTitle === ''
                                || in_array(mb_strtoupper($currentEnTitle, 'UTF-8'), $legacyEnTitles, true);

                            $updatePayload = [
                                'image' => $imageJson,
                                'image_mobile' => $imageJson,
                            ];

                            if ($isLegacyOrEmptyEn) {
                                $updatePayload = array_merge($updatePayload, [
                                    'subtitle' => $tr['subtitle'],
                                    'title' => $tr['title'],
                                    'description' => $tr['description'],
                                    'primary_cta_text' => $tr['primary_cta_text'],
                                    'primary_cta_link' => $tr['primary_cta_link'],
                                    'secondary_cta_text' => $tr['secondary_cta_text'],
                                    'secondary_cta_link' => $tr['secondary_cta_link'],
                                    'link' => $tr['link'],
                                    'target' => $existingTrans->target ?: '_self',
                                ]);
                            }

                            DB::table('slider_translations')
                                ->where('id', $existingTrans->id)
                                ->update($updatePayload);
                        }
                    } else {
                        DB::table('slider_translations')->insert([
                            'slider_id' => $sliderId,
                            'locale' => $locale,
                            'subtitle' => $tr['subtitle'],
                            'title' => $tr['title'],
                            'description' => $tr['description'],
                            'primary_cta_text' => $tr['primary_cta_text'],
                            'primary_cta_link' => $tr['primary_cta_link'],
                            'secondary_cta_text' => $tr['secondary_cta_text'],
                            'secondary_cta_link' => $tr['secondary_cta_link'],
                            'link' => $tr['link'],
                            'target' => '_self',
                            'image' => $imageJson,
                            'image_mobile' => $imageJson,
                            'custom_fields' => null,
                        ]);
                    }
                }
            }
        });

        $this->clearRelatedCaches();
    }

    /**
     * Safe no-op: never destructively delete or revert live CMS slider content on rollback.
     */
    public function down(): void
    {
        // Intentionally left empty to protect live CMS slider content.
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
