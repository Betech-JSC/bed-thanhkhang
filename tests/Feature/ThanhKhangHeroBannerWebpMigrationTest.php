<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ThanhKhangHeroBannerWebpMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_hero_banner_webp_migration_updates_all_three_slides_preserves_custom_fields_and_is_idempotent(): void
    {
        $now = now();

        // Reset sliders tables to simulate exact live Production VPS state
        DB::table('slider_translations')->delete();
        DB::table('sliders')->delete();

        $oldImageJson = static fn (string $alt): string => json_encode([
            'path' => '/assets/images/homepage/hero-banner-1.png',
            'alt' => $alt,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        // Slide 1 (position_sort = 30)
        $slide1Id = DB::table('sliders')->insertGetId([
            'status' => 'ACTIVE',
            'position_display' => 'HOME_SLIDER',
            'position_sort' => 30,
            'is_video' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('slider_translations')->insert([
            [
                'slider_id' => $slide1Id,
                'locale' => 'vi',
                'subtitle' => 'Chuẩn quy cách, sẵn sàng cung ứng',
                'title' => 'Linh kiện thang cuốn chính hãng',
                'description' => 'Cung ứng tay vịn thang cuốn Semperit độc quyền tại Việt Nam cùng xích thang cuốn và vật tư thay thế chính hãng - Tư vấn lựa chọn sản phẩm đúng thông số và điều kiện vận hành',
                'primary_cta_text' => 'Xem sản phẩm',
                'primary_cta_link' => '/san-pham?category=linh-kien-thang-cuon',
                'secondary_cta_text' => 'Liên hệ báo giá',
                'secondary_cta_link' => '#contact-section',
                'link' => '/san-pham',
                'target' => '_self',
                'image' => $oldImageJson('CHUYỂN ĐỘNG BỀN BỈ - Thành Khang'),
                'image_mobile' => $oldImageJson('CHUYỂN ĐỘNG BỀN BỈ - Thành Khang'),
                'custom_fields' => null,
            ],
            [
                'slider_id' => $slide1Id,
                'locale' => 'en',
                'subtitle' => 'Standard Specifications',
                'title' => 'Genuine Escalator Spare Parts',
                'description' => 'Custom live EN description for Slide 1',
                'primary_cta_text' => 'View Products',
                'primary_cta_link' => '/en/products',
                'secondary_cta_text' => 'Request a Quote',
                'secondary_cta_link' => '#contact-section',
                'link' => '/en/products',
                'target' => '_self',
                'image' => $oldImageJson('ENDURING MOTION - Thanh Khang'),
                'image_mobile' => $oldImageJson('ENDURING MOTION - Thanh Khang'),
                'custom_fields' => null,
            ],
        ]);

        // Slide 2 (position_sort = 20) — includes live admin custom_fields {"title_font_size":36}
        $slide2CustomFields = json_encode(['title_font_size' => 36], JSON_UNESCAPED_UNICODE);
        $slide2Id = DB::table('sliders')->insertGetId([
            'status' => 'ACTIVE',
            'position_display' => 'HOME_SLIDER',
            'position_sort' => 20,
            'is_video' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('slider_translations')->insert([
            [
                'slider_id' => $slide2Id,
                'locale' => 'vi',
                'subtitle' => 'Đáp ứng nhiều ngành ứng dụng',
                'title' => 'Đa dạng xích công nghiệp',
                'description' => 'Giải pháp xích công nghiệp đa ngành: bãi đỗ xe nâng hạ, băng tải hàng hóa, dây chuyền sản xuất, đóng gói - Đồng hành cùng chuyển động liên tục của doanh nghiệp',
                'primary_cta_text' => 'Xem sản phẩm',
                'primary_cta_link' => '/san-pham?categories=xich-thang-cuon,xich-bai-do-xe,xich-day-chuyen-dong-goi,xich-bang-tai-nhe,xich-bang-tai-hanh-ly-logistics',
                'secondary_cta_text' => 'Liên hệ báo giá',
                'secondary_cta_link' => '#contact-section',
                'link' => '/san-pham',
                'target' => '_self',
                'image' => $oldImageJson('Phụ tùng thang cuốn và thang nâng ô tô - Thành Khang'),
                'image_mobile' => $oldImageJson('Phụ tùng thang cuốn và thang nâng ô tô - Thành Khang'),
                'custom_fields' => $slide2CustomFields,
            ],
            [
                'slider_id' => $slide2Id,
                'locale' => 'en',
                'subtitle' => 'Precision engineering',
                'title' => 'ESCALATOR & CAR LIFT SPARE PARTS',
                'description' => 'Legacy EN seed description',
                'primary_cta_text' => 'Explore Catalog',
                'primary_cta_link' => '/en/products',
                'secondary_cta_text' => 'Request a Quote',
                'secondary_cta_link' => '#contact-section',
                'link' => '/en/products',
                'target' => '_self',
                'image' => $oldImageJson('Escalator and Car Lift Spare Parts - Thanh Khang'),
                'image_mobile' => $oldImageJson('Escalator and Car Lift Spare Parts - Thanh Khang'),
                'custom_fields' => $slide2CustomFields,
            ],
        ]);

        // Slide 3 (position_sort = 10)
        $slide3Id = DB::table('sliders')->insertGetId([
            'status' => 'ACTIVE',
            'position_display' => 'HOME_SLIDER',
            'position_sort' => 10,
            'is_video' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('slider_translations')->insert([
            [
                'slider_id' => $slide3Id,
                'locale' => 'vi',
                'subtitle' => 'Đối tác dự án tin cậy',
                'title' => 'Đủ hồ sơ - Nghiệm thu thuận lợi',
                'description' => 'Quy trình vận hành minh bạch, cung cấp đầy đủ CO/CQ, hóa đơn VAT - Rút ngắn thời gian hoàn tất nghiệm thu',
                'primary_cta_text' => 'Liên hệ tư vấn',
                'primary_cta_link' => '#contact-section',
                'secondary_cta_text' => 'Nhận báo giá nhanh',
                'secondary_cta_link' => 'https://zalo.me/42371340851284318',
                'link' => '/san-pham',
                'target' => '_self',
                'image' => $oldImageJson('Xích tải công nghiệp nhập khẩu chính hãng - Thành Khang'),
                'image_mobile' => $oldImageJson('Xích tải công nghiệp nhập khẩu chính hãng - Thành Khang'),
                'custom_fields' => null,
            ],
            [
                'slider_id' => $slide3Id,
                'locale' => 'en',
                'subtitle' => 'Trusted Project Partner',
                'title' => 'Complete Documentation — Smooth Handover',
                'description' => 'Custom live EN description for Slide 3',
                'primary_cta_text' => 'Contact Us',
                'primary_cta_link' => '#contact-section',
                'secondary_cta_text' => 'Quick Quote',
                'secondary_cta_link' => 'https://zalo.me/42371340851284318',
                'link' => '/en/products',
                'target' => '_self',
                'image' => $oldImageJson('Genuine Imported Industrial Chains and Conveyor Systems - Thanh Khang'),
                'image_mobile' => $oldImageJson('Genuine Imported Industrial Chains and Conveyor Systems - Thanh Khang'),
                'custom_fields' => null,
            ],
        ]);

        // Also seed a soft-deleted HOME_SLIDER row to confirm migration ignores deleted_at != null
        DB::table('sliders')->insert([
            'status' => 'ACTIVE',
            'position_display' => 'HOME_SLIDER',
            'position_sort' => 99,
            'is_video' => 0,
            'created_at' => $now,
            'updated_at' => $now,
            'deleted_at' => $now,
        ]);

        Cache::put('home_page_data_vi', ['stale' => true], 600);
        Cache::put('home_page_data_en', ['stale' => true], 600);

        $migration = require database_path('migrations/2026_12_08_112000_sync_thanhkhang_home_hero_banner_webp_images.php');
        $migration->up();

        // Cache cleared
        $this->assertFalse(Cache::has('home_page_data_vi'));
        $this->assertFalse(Cache::has('home_page_data_en'));

        // Re-run migration to assert strict idempotency
        $migration->up();

        $activeSliders = DB::table('sliders')
            ->whereNull('deleted_at')
            ->where('position_display', 'HOME_SLIDER')
            ->orderByDesc('position_sort')
            ->orderByDesc('id')
            ->get();

        $this->assertCount(3, $activeSliders);
        $this->assertSame([$slide1Id, $slide2Id, $slide3Id], $activeSliders->pluck('id')->map(fn ($id) => (int) $id)->all());

        $expected = [
            $slide1Id => [
                'path' => '/assets/images/homepage/hero-banner-1.webp',
                'vi_alt' => 'Linh kiện thang cuốn chính hãng - Thành Khang',
                'en_alt' => 'Genuine Escalator Spare Parts - Thanh Khang',
                'vi_subtitle' => 'Chuẩn quy cách, sẵn sàng cung ứng',
                'vi_title' => 'Linh kiện thang cuốn chính hãng',
                'vi_desc' => 'Cung ứng tay vịn thang cuốn Semperit độc quyền tại Việt Nam cùng xích thang cuốn và vật tư thay thế chính hãng - Tư vấn lựa chọn sản phẩm đúng thông số và điều kiện vận hành',
                'vi_primary_cta_text' => 'Xem sản phẩm',
                'vi_primary_cta_link' => '/san-pham?category=linh-kien-thang-cuon',
                'vi_secondary_cta_text' => 'Liên hệ báo giá',
                'vi_secondary_cta_link' => '#contact-section',
            ],
            $slide2Id => [
                'path' => '/assets/images/homepage/hero-banner-2.webp',
                'vi_alt' => 'Đa dạng xích công nghiệp - Thành Khang',
                'en_alt' => 'Wide Range of Industrial Chains - Thanh Khang',
                'vi_subtitle' => 'Đáp ứng nhiều ngành ứng dụng',
                'vi_title' => 'Đa dạng xích công nghiệp',
                'vi_desc' => 'Giải pháp xích công nghiệp đa ngành: bãi đỗ xe nâng hạ, băng tải hàng hóa, dây chuyền sản xuất, đóng gói - Đồng hành cùng chuyển động liên tục của doanh nghiệp',
                'vi_primary_cta_text' => 'Xem sản phẩm',
                'vi_primary_cta_link' => '/san-pham?categories=xich-thang-cuon,xich-bai-do-xe,xich-day-chuyen-dong-goi,xich-bang-tai-nhe,xich-bang-tai-hanh-ly-logistics',
                'vi_secondary_cta_text' => 'Liên hệ báo giá',
                'vi_secondary_cta_link' => '#contact-section',
            ],
            $slide3Id => [
                'path' => '/assets/images/homepage/hero-banner-3.webp',
                'vi_alt' => 'Đủ hồ sơ - Nghiệm thu thuận lợi - Thành Khang',
                'en_alt' => 'Complete Documentation — Smooth Handover - Thanh Khang',
                'vi_subtitle' => 'Đối tác dự án tin cậy',
                'vi_title' => 'Đủ hồ sơ - Nghiệm thu thuận lợi',
                'vi_desc' => 'Quy trình vận hành minh bạch, cung cấp đầy đủ CO/CQ, hóa đơn VAT - Rút ngắn thời gian hoàn tất nghiệm thu',
                'vi_primary_cta_text' => 'Liên hệ tư vấn',
                'vi_primary_cta_link' => '#contact-section',
                'vi_secondary_cta_text' => 'Nhận báo giá nhanh',
                'vi_secondary_cta_link' => 'https://zalo.me/42371340851284318',
            ],
        ];

        foreach ($expected as $sliderId => $spec) {
            $vi = DB::table('slider_translations')
                ->where('slider_id', $sliderId)
                ->where('locale', 'vi')
                ->first();
            $en = DB::table('slider_translations')
                ->where('slider_id', $sliderId)
                ->where('locale', 'en')
                ->first();

            $this->assertNotNull($vi);
            $this->assertNotNull($en);

            // Assert VI copy & CTA links verbatim
            $this->assertSame($spec['vi_subtitle'], $vi->subtitle);
            $this->assertSame($spec['vi_title'], $vi->title);
            $this->assertSame($spec['vi_desc'], $vi->description);
            $this->assertSame($spec['vi_primary_cta_text'], $vi->primary_cta_text);
            $this->assertSame($spec['vi_primary_cta_link'], $vi->primary_cta_link);
            $this->assertSame($spec['vi_secondary_cta_text'], $vi->secondary_cta_text);
            $this->assertSame($spec['vi_secondary_cta_link'], $vi->secondary_cta_link);

            // Assert BOTH image & image_mobile updated to .webp with new alt in VI & EN
            foreach (['image', 'image_mobile'] as $col) {
                $decodedVi = json_decode((string) $vi->{$col}, true);
                $decodedEn = json_decode((string) $en->{$col}, true);

                $this->assertSame(['path' => $spec['path'], 'alt' => $spec['vi_alt']], $decodedVi);
                $this->assertSame(['path' => $spec['path'], 'alt' => $spec['en_alt']], $decodedEn);
            }
        }

        // Assert Slide 2 custom_fields preserved intact in both VI and EN
        $slide2Vi = DB::table('slider_translations')->where('slider_id', $slide2Id)->where('locale', 'vi')->first();
        $slide2En = DB::table('slider_translations')->where('slider_id', $slide2Id)->where('locale', 'en')->first();
        $this->assertSame(['title_font_size' => 36], json_decode((string) $slide2Vi->custom_fields, true));
        $this->assertSame(['title_font_size' => 36], json_decode((string) $slide2En->custom_fields, true));

        // Assert non-legacy live EN copy on Slide 1 & Slide 3 preserved, while legacy EN seed on Slide 2 upgraded
        $slide1En = DB::table('slider_translations')->where('slider_id', $slide1Id)->where('locale', 'en')->first();
        $slide3En = DB::table('slider_translations')->where('slider_id', $slide3Id)->where('locale', 'en')->first();
        $this->assertSame('Custom live EN description for Slide 1', $slide1En->description);
        $this->assertSame('Wide Range of Industrial Chains', $slide2En->title);
        $this->assertSame('Custom live EN description for Slide 3', $slide3En->description);

        // Verify down() is a safe no-op
        $migration->down();
        $this->assertSame(
            3,
            DB::table('sliders')->whereNull('deleted_at')->where('position_display', 'HOME_SLIDER')->count()
        );
    }

    public function test_home_slider_seeder_populates_three_webp_slides_in_vi_and_en_and_is_idempotent(): void
    {
        DB::table('slider_translations')->delete();
        DB::table('sliders')->delete();

        $seeder = new \Database\Seeders\ThanhKhangHomeSliderSeeder();
        $seeder->run();
        $seeder->run();

        $sliders = DB::table('sliders')
            ->whereNull('deleted_at')
            ->where('position_display', 'HOME_SLIDER')
            ->orderByDesc('position_sort')
            ->orderByDesc('id')
            ->get();

        $this->assertCount(3, $sliders);
        $this->assertSame([30, 20, 10], $sliders->pluck('position_sort')->map(fn ($v) => (int) $v)->all());

        $expectedPaths = [
            0 => '/assets/images/homepage/hero-banner-1.webp',
            1 => '/assets/images/homepage/hero-banner-2.webp',
            2 => '/assets/images/homepage/hero-banner-3.webp',
        ];
        $expectedViTitles = [
            0 => 'Linh kiện thang cuốn chính hãng',
            1 => 'Đa dạng xích công nghiệp',
            2 => 'Đủ hồ sơ - Nghiệm thu thuận lợi',
        ];

        foreach ($sliders as $idx => $slider) {
            $vi = DB::table('slider_translations')->where('slider_id', $slider->id)->where('locale', 'vi')->first();
            $en = DB::table('slider_translations')->where('slider_id', $slider->id)->where('locale', 'en')->first();

            $this->assertSame($expectedViTitles[$idx], $vi->title);
            $this->assertSame($expectedPaths[$idx], json_decode((string) $vi->image, true)['path']);
            $this->assertSame($expectedPaths[$idx], json_decode((string) $vi->image_mobile, true)['path']);
            $this->assertSame($expectedPaths[$idx], json_decode((string) $en->image, true)['path']);
            $this->assertSame($expectedPaths[$idx], json_decode((string) $en->image_mobile, true)['path']);
        }
    }
}
