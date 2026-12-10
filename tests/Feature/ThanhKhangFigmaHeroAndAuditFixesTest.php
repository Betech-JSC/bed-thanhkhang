<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use JamstackVietnam\Slider\Models\Slider;
use Tests\TestCase;

class ThanhKhangFigmaHeroAndAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_figma_banner_webp_assets_exist_on_disk(): void
    {
        $banner2File = public_path('assets/images/homepage/hero-banner-2-bldc-figma.webp');
        $banner3File = public_path('assets/images/homepage/hero-banner-3-dossier-figma.webp');

        $this->assertFileExists($banner2File);
        $this->assertFileExists($banner3File);
        $this->assertGreaterThan(1000, filesize($banner2File));
        $this->assertGreaterThan(1000, filesize($banner3File));
    }

    public function test_migration_updates_banner_2_and_3_preserves_copy_ctas_custom_fields_fixes_about_story_and_is_idempotent(): void
    {
        $now = now();

        // Simulate custom_fields set by Admin on Banner 2 & Banner 3 translations before migration re-runs
        $slide2 = DB::table('sliders')
            ->whereNull('deleted_at')
            ->where('position_display', 'HOME_SLIDER')
            ->where('position_sort', 20)
            ->first();
        $slide3 = DB::table('sliders')
            ->whereNull('deleted_at')
            ->where('position_display', 'HOME_SLIDER')
            ->where('position_sort', 10)
            ->first();

        $this->assertNotNull($slide2);
        $this->assertNotNull($slide3);

        $customFields2 = json_encode(['title_font_size' => 42, 'text_align' => 'left'], JSON_UNESCAPED_UNICODE);
        $customFields3 = json_encode(['title_font_size' => 40, 'text_align' => 'left'], JSON_UNESCAPED_UNICODE);

        DB::table('slider_translations')
            ->where('slider_id', $slide2->id)
            ->update([
                'image' => json_encode(['path' => '/assets/images/homepage/hero-banner-bldc-fan.webp', 'alt' => 'Alt 2'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'image_mobile' => json_encode(['path' => '/assets/images/homepage/hero-banner-bldc-fan.webp', 'alt' => 'Alt 2'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'custom_fields' => $customFields2,
            ]);

        DB::table('slider_translations')
            ->where('slider_id', $slide3->id)
            ->update([
                'image' => json_encode(['path' => '/assets/images/homepage/hero-banner-dossier-laptop.webp', 'alt' => 'Alt 3'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'image_mobile' => json_encode(['path' => '/assets/images/homepage/hero-banner-dossier-laptop.webp', 'alt' => 'Alt 3'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'custom_fields' => $customFields3,
            ]);

        // Simulate stale About Story settings from 2026_12_09_120000
        DB::table('settings')
            ->where('group', 'general')
            ->where('name', 'about_story_heading')
            ->update(['val' => 'Công ty TNHH Thương Mại và Dịch Vụ Kỹ Thuật Thành Khang', 'updated_at' => $now]);
        DB::table('settings')
            ->where('group', 'general')
            ->where('name', 'about_story_commitment')
            ->update(['val' => '"Đúng nguồn gốc – Đúng thông số – Đúng tiến độ" — Đó là cam kết chúng tôi mang đến cho mỗi khách hàng', 'updated_at' => $now]);

        // Warm caches to verify invalidation
        Cache::put('home_page_data_vi', ['stale' => true], 600);
        Cache::put('home_page_data_en', ['stale' => true], 600);
        Cache::put('history_index_vi', ['stale' => true], 600);
        Cache::put('history_index_en', ['stale' => true], 600);

        $migration = require database_path('migrations/2026_12_10_110000_sync_figma_hero_banners_and_about_story_audit_fixes.php');
        $migration->up();

        // Caches cleared
        $this->assertFalse(Cache::has('home_page_data_vi'));
        $this->assertFalse(Cache::has('home_page_data_en'));
        $this->assertFalse(Cache::has('history_index_vi'));
        $this->assertFalse(Cache::has('history_index_en'));

        // Re-run migration to verify strict idempotency
        $migration->up();

        // Verify Slide 1 untouched, Slide 2 & 3 updated to Figma WebP while preserving copy, CTAs, and custom_fields
        $activeSlides = DB::table('sliders')
            ->whereNull('deleted_at')
            ->where('position_display', 'HOME_SLIDER')
            ->where('status', Slider::STATUS_ACTIVE)
            ->orderByDesc('position_sort')
            ->orderByDesc('id')
            ->get()
            ->values();

        $this->assertCount(3, $activeSlides);
        $this->assertSame([30, 20, 10], $activeSlides->pluck('position_sort')->map(fn ($v) => (int) $v)->all());

        $s1Vi = DB::table('slider_translations')->where('slider_id', $activeSlides[0]->id)->where('locale', 'vi')->first();
        $s2Vi = DB::table('slider_translations')->where('slider_id', $activeSlides[1]->id)->where('locale', 'vi')->first();
        $s2En = DB::table('slider_translations')->where('slider_id', $activeSlides[1]->id)->where('locale', 'en')->first();
        $s3Vi = DB::table('slider_translations')->where('slider_id', $activeSlides[2]->id)->where('locale', 'vi')->first();
        $s3En = DB::table('slider_translations')->where('slider_id', $activeSlides[2]->id)->where('locale', 'en')->first();

        $this->assertSame('/assets/images/homepage/hero-banner-2.webp', json_decode((string) $s1Vi->image, true)['path']);

        $this->assertSame('/assets/images/homepage/hero-banner-2-bldc-figma.webp', json_decode((string) $s2Vi->image, true)['path']);
        $this->assertSame('/assets/images/homepage/hero-banner-2-bldc-figma.webp', json_decode((string) $s2Vi->image_mobile, true)['path']);
        $this->assertSame('/assets/images/homepage/hero-banner-2-bldc-figma.webp', json_decode((string) $s2En->image, true)['path']);
        $this->assertSame("GIẢI PHÁP THÔNG GIÓ\nTIẾT KIỆM ĐIỆN CHO\nNHÀ XƯỞNG, TRANG TRẠI", $s2Vi->title);
        $this->assertSame('/san-pham?category=quat-bldc', $s2Vi->primary_cta_link);
        $this->assertSame('#contact-section', $s2Vi->secondary_cta_link);
        $this->assertSame($customFields2, $s2Vi->custom_fields);
        $this->assertSame($customFields2, $s2En->custom_fields);

        $this->assertSame('/assets/images/homepage/hero-banner-3-dossier-figma.webp', json_decode((string) $s3Vi->image, true)['path']);
        $this->assertSame('/assets/images/homepage/hero-banner-3-dossier-figma.webp', json_decode((string) $s3Vi->image_mobile, true)['path']);
        $this->assertSame('/assets/images/homepage/hero-banner-3-dossier-figma.webp', json_decode((string) $s3En->image, true)['path']);
        $this->assertSame("THÀNH KHANG CHỦ ĐỘNG\nKHÁCH HÀNG THUẬN TIỆN", $s3Vi->title);
        $this->assertSame('#contact-section', $s3Vi->primary_cta_link);
        $this->assertSame('https://zalo.me/42371340851284318', $s3Vi->secondary_cta_link);
        $this->assertSame($customFields3, $s3Vi->custom_fields);
        $this->assertSame($customFields3, $s3En->custom_fields);

        // Verify safe no-op down()
        $migration->down();
        $this->assertSame(
            '/assets/images/homepage/hero-banner-2-bldc-figma.webp',
            json_decode((string) DB::table('slider_translations')->where('slider_id', $activeSlides[1]->id)->where('locale', 'vi')->value('image'), true)['path']
        );
    }

    public function test_inertia_home_and_about_routes_serve_figma_hero_banners_and_clean_about_story_in_vi_and_en(): void
    {
        Cache::flush();

        $inertiaHeaders = [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => '',
        ];

        // 1. Homepage VI (/)
        $homeVi = $this->get('/', $inertiaHeaders)->assertStatus(200)->json('props');
        $this->assertCount(3, $homeVi['sliders']);
        $this->assertStringEndsWith('/assets/images/homepage/hero-banner-2.webp', (string) ($homeVi['sliders'][0]['image']['url'] ?? ''));
        $this->assertStringEndsWith('/assets/images/homepage/hero-banner-2-bldc-figma.webp', (string) ($homeVi['sliders'][1]['image']['url'] ?? ''));
        $this->assertSame('/san-pham?category=quat-bldc', $homeVi['sliders'][1]['primary_cta_link']);
        $this->assertStringEndsWith('/assets/images/homepage/hero-banner-3-dossier-figma.webp', (string) ($homeVi['sliders'][2]['image']['url'] ?? ''));
        $this->assertSame('https://zalo.me/42371340851284318', $homeVi['sliders'][2]['secondary_cta_link']);

        // 2. Homepage EN (/en)
        $homeEn = $this->get('/en', $inertiaHeaders)->assertStatus(200)->json('props');
        $this->assertCount(3, $homeEn['sliders']);
        $this->assertStringEndsWith('/assets/images/homepage/hero-banner-2-bldc-figma.webp', (string) ($homeEn['sliders'][1]['image']['url'] ?? ''));
        $this->assertStringEndsWith('/assets/images/homepage/hero-banner-3-dossier-figma.webp', (string) ($homeEn['sliders'][2]['image']['url'] ?? ''));

        // 3. About VI (/gioi-thieu)
        $aboutVi = $this->get('/gioi-thieu', $inertiaHeaders)->assertStatus(200)->json('props.storySection');
        $this->assertSame('Câu chuyện của chúng tôi', $aboutVi['eyebrow']);
        $this->assertSame("Không chỉ là sản phẩm\nLà giải pháp và sự an tâm", $aboutVi['heading']);
        $this->assertNotSame($aboutVi['heading'], $aboutVi['paragraphs'][0]);
        $this->assertStringStartsWith(
            'Công ty TNHH Thương Mại và Dịch Vụ Kỹ Thuật Thành Khang là đại lý được uỷ quyền phân phối',
            $aboutVi['paragraphs'][0]
        );
        $this->assertCount(2, $aboutVi['paragraphs']);
        $this->assertSame(
            "\"Đúng nguồn gốc – Đúng thông số – Đúng tiến độ\"\nĐó là cam kết chúng tôi mang đến cho mỗi khách hàng",
            $aboutVi['commitment']
        );

        // 4. About EN (/en/about-us)
        $aboutEn = $this->get('/en/about-us', $inertiaHeaders)->assertStatus(200)->json('props.storySection');
        $this->assertSame('Our Story', $aboutEn['eyebrow']);
        $this->assertSame("More Than Just Products\nSolutions and Peace of Mind", $aboutEn['heading']);
        $this->assertCount(2, $aboutEn['paragraphs']);
        $this->assertSame(
            "\"Genuine Origin – Exact Specifications – On-Time Delivery\"\nThat is the commitment we deliver to every customer",
            $aboutEn['commitment']
        );
    }
}
