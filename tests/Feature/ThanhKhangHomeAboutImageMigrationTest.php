<?php

namespace Tests\Feature;

use Database\Seeders\ThanhKhangHomeAboutSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ThanhKhangHomeAboutImageMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_about_wide_image_migration_updates_only_third_image_preserves_custom_fields_and_is_idempotent(): void
    {
        $now = now();

        DB::table('slider_translations')->delete();
        DB::table('sliders')->delete();

        $encodeImg = static fn (string $path, string $alt): string => json_encode([
            'path' => $path,
            'alt' => $alt,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        // Soft-deleted row must be ignored
        DB::table('sliders')->insert([
            'status' => 'ACTIVE',
            'position_display' => 'HOME_ABOUT_GALLERY',
            'position_sort' => 99,
            'is_video' => 0,
            'created_at' => $now,
            'updated_at' => $now,
            'deleted_at' => $now,
        ]);

        // Image 0 (position_sort = 30) — must stay untouched
        $img0Id = DB::table('sliders')->insertGetId([
            'status' => 'ACTIVE',
            'position_display' => 'HOME_ABOUT_GALLERY',
            'position_sort' => 30,
            'is_video' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('slider_translations')->insert([
            [
                'slider_id' => $img0Id,
                'locale' => 'vi',
                'title' => 'Bánh răng truyền động chính xác Thành Khang',
                'image' => $encodeImg('/assets/images/homepage/about-gear-1.png', 'Bánh răng truyền động chính xác Thành Khang'),
                'image_mobile' => $encodeImg('/assets/images/homepage/about-gear-1.png', 'Bánh răng truyền động chính xác Thành Khang'),
                'custom_fields' => null,
            ],
            [
                'slider_id' => $img0Id,
                'locale' => 'en',
                'title' => 'Precision Transmission Gears - Thanh Khang',
                'image' => $encodeImg('/assets/images/homepage/about-gear-1.png', 'Precision Transmission Gears - Thanh Khang'),
                'image_mobile' => $encodeImg('/assets/images/homepage/about-gear-1.png', 'Precision Transmission Gears - Thanh Khang'),
                'custom_fields' => null,
            ],
        ]);

        // Image 1 (position_sort = 20) — must stay untouched
        $img1Id = DB::table('sliders')->insertGetId([
            'status' => 'ACTIVE',
            'position_display' => 'HOME_ABOUT_GALLERY',
            'position_sort' => 20,
            'is_video' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('slider_translations')->insert([
            [
                'slider_id' => $img1Id,
                'locale' => 'vi',
                'title' => 'Xích tải công nghiệp nhập khẩu chính hãng',
                'image' => $encodeImg('/assets/images/homepage/about-chain-2.png', 'Xích tải công nghiệp nhập khẩu chính hãng'),
                'image_mobile' => $encodeImg('/assets/images/homepage/about-chain-2.png', 'Xích tải công nghiệp nhập khẩu chính hãng'),
                'custom_fields' => null,
            ],
            [
                'slider_id' => $img1Id,
                'locale' => 'en',
                'title' => 'Genuine Imported Industrial Conveyor Chains',
                'image' => $encodeImg('/assets/images/homepage/about-chain-2.png', 'Genuine Imported Industrial Conveyor Chains'),
                'image_mobile' => $encodeImg('/assets/images/homepage/about-chain-2.png', 'Genuine Imported Industrial Conveyor Chains'),
                'custom_fields' => null,
            ],
        ]);

        // Image 2 (position_sort = 10, wideImage) — target to update, with custom_fields to preserve
        $customFieldsJson = json_encode(['note' => 'preserve-me', 'title_font_size' => 28], JSON_UNESCAPED_UNICODE);
        $img2Id = DB::table('sliders')->insertGetId([
            'status' => 'ACTIVE',
            'position_display' => 'HOME_ABOUT_GALLERY',
            'position_sort' => 10,
            'is_video' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('slider_translations')->insert([
            [
                'slider_id' => $img2Id,
                'locale' => 'vi',
                'title' => 'Kỹ sư Thành Khang lắp đặt và kiểm định băng tải công nghiệp',
                'image' => $encodeImg('/assets/images/homepage/about-engineer-3.png', 'Kỹ sư Thành Khang lắp đặt và kiểm định băng tải công nghiệp'),
                'image_mobile' => $encodeImg('/assets/images/homepage/about-engineer-3.png', 'Kỹ sư Thành Khang lắp đặt và kiểm định băng tải công nghiệp'),
                'custom_fields' => $customFieldsJson,
            ],
            [
                'slider_id' => $img2Id,
                'locale' => 'en',
                'title' => 'Thanh Khang Engineer Inspecting Industrial Conveyor Chain',
                'image' => $encodeImg('/assets/images/homepage/about-engineer-3.png', 'Thanh Khang Engineer Inspecting Industrial Conveyor Chain'),
                'image_mobile' => null,
                'custom_fields' => $customFieldsJson,
            ],
        ]);

        Cache::put('home_page_data_vi', ['stale' => true], 600);
        Cache::put('home_page_data_en', ['stale' => true], 600);

        $migration = require database_path('migrations/2026_12_08_120000_sync_thanhkhang_home_about_wide_image.php');
        $migration->up();

        $this->assertFalse(Cache::has('home_page_data_vi'));
        $this->assertFalse(Cache::has('home_page_data_en'));

        // Re-run for idempotency
        $migration->up();

        $activeGallery = DB::table('sliders')
            ->whereNull('deleted_at')
            ->where('position_display', 'HOME_ABOUT_GALLERY')
            ->orderByDesc('position_sort')
            ->orderByDesc('id')
            ->get();

        $this->assertCount(3, $activeGallery);
        $this->assertSame([$img0Id, $img1Id, $img2Id], $activeGallery->pluck('id')->map(fn ($id) => (int) $id)->all());

        // Assert images 0 and 1 remain completely untouched
        $img0Vi = DB::table('slider_translations')->where('slider_id', $img0Id)->where('locale', 'vi')->first();
        $img1Vi = DB::table('slider_translations')->where('slider_id', $img1Id)->where('locale', 'vi')->first();
        $this->assertSame('/assets/images/homepage/about-gear-1.png', json_decode((string) $img0Vi->image, true)['path']);
        $this->assertSame('/assets/images/homepage/about-chain-2.png', json_decode((string) $img1Vi->image, true)['path']);

        // Assert image 2 updated in both VI and EN with clean alt, preserved custom_fields
        $img2Vi = DB::table('slider_translations')->where('slider_id', $img2Id)->where('locale', 'vi')->first();
        $img2En = DB::table('slider_translations')->where('slider_id', $img2Id)->where('locale', 'en')->first();

        $expectedVi = [
            'path' => '/assets/images/homepage/hero-banner-1.webp',
            'alt' => 'Linh kiện thang máy và thang cuốn chính hãng - Thành Khang',
        ];
        $expectedEn = [
            'path' => '/assets/images/homepage/hero-banner-1.webp',
            'alt' => 'Genuine Elevator and Escalator Components - Thanh Khang',
        ];

        $this->assertSame($expectedVi, json_decode((string) $img2Vi->image, true));
        $this->assertSame($expectedVi, json_decode((string) $img2Vi->image_mobile, true));
        $this->assertSame($expectedEn, json_decode((string) $img2En->image, true));
        $this->assertNull($img2En->image_mobile);

        $this->assertSame(['note' => 'preserve-me', 'title_font_size' => 28], json_decode((string) $img2Vi->custom_fields, true));
        $this->assertSame(['note' => 'preserve-me', 'title_font_size' => 28], json_decode((string) $img2En->custom_fields, true));

        // down() is safe no-op
        $migration->down();
        $this->assertSame(
            3,
            DB::table('sliders')->whereNull('deleted_at')->where('position_display', 'HOME_ABOUT_GALLERY')->count()
        );
    }

    public function test_home_about_seeder_uses_hero_banner_1_webp_for_third_gallery_image(): void
    {
        DB::table('slider_translations')->delete();
        DB::table('sliders')->delete();

        (new ThanhKhangHomeAboutSeeder())->run();

        $gallery = DB::table('sliders')
            ->whereNull('deleted_at')
            ->where('position_display', 'HOME_ABOUT_GALLERY')
            ->orderByDesc('position_sort')
            ->orderByDesc('id')
            ->get();

        $this->assertCount(3, $gallery);

        $img0Vi = DB::table('slider_translations')->where('slider_id', $gallery[0]->id)->where('locale', 'vi')->first();
        $img1Vi = DB::table('slider_translations')->where('slider_id', $gallery[1]->id)->where('locale', 'vi')->first();
        $img2Vi = DB::table('slider_translations')->where('slider_id', $gallery[2]->id)->where('locale', 'vi')->first();
        $img2En = DB::table('slider_translations')->where('slider_id', $gallery[2]->id)->where('locale', 'en')->first();

        $this->assertSame('/assets/images/homepage/about-gear-1.png', json_decode((string) $img0Vi->image, true)['path']);
        $this->assertSame('/assets/images/homepage/about-chain-2.png', json_decode((string) $img1Vi->image, true)['path']);
        $this->assertSame([
            'path' => '/assets/images/homepage/hero-banner-1.webp',
            'alt' => 'Linh kiện thang máy và thang cuốn chính hãng - Thành Khang',
        ], json_decode((string) $img2Vi->image, true));
        $this->assertSame([
            'path' => '/assets/images/homepage/hero-banner-1.webp',
            'alt' => 'Genuine Elevator and Escalator Components - Thanh Khang',
        ], json_decode((string) $img2En->image, true));
    }
}
