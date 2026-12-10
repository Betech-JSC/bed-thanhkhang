<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use JamstackVietnam\Slider\Models\Slider;
use Tests\TestCase;

class ThanhKhangHomeTrustRestoreMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_restore_migration_restores_uy_tin_tan_tam_pillar_preserves_custom_fields_and_is_idempotent(): void
    {
        $now = now();

        DB::table('slider_translations')->delete();
        DB::table('sliders')->delete();

        $encodeImg = static fn (string $path, string $alt): string => json_encode([
            'path' => $path,
            'alt' => $alt,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        // Simulate post-T1-07 state: BANNER_HOME_TRUST with "4 giá trị cốt lõi..." and custom_fields
        $bannerCustomFields = json_encode(['title_font_size' => 20, 'text_align' => 'left'], JSON_UNESCAPED_UNICODE);
        $bannerId = DB::table('sliders')->insertGetId([
            'status' => Slider::STATUS_ACTIVE,
            'position_display' => 'BANNER_HOME_TRUST',
            'position_sort' => 10,
            'is_video' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('slider_translations')->insert([
            [
                'slider_id' => $bannerId,
                'locale' => 'vi',
                'title' => 'Vì sao khách hàng tin tưởng chọn Thành Khang?',
                'description' => '4 giá trị cốt lõi tạo nên niềm tin của các đối tác công nghiệp tại Thành Khang',
                'image' => $encodeImg('/assets/images/homepage/why-choose-us-bg.png', 'Vì sao khách hàng tin tưởng chọn Thành Khang?'),
                'image_mobile' => $encodeImg('/assets/images/homepage/why-choose-us-bg.png', 'Vì sao khách hàng tin tưởng chọn Thành Khang?'),
                'custom_fields' => $bannerCustomFields,
            ],
            [
                'slider_id' => $bannerId,
                'locale' => 'en',
                'title' => 'Why Do Customers Trust Thanh Khang?',
                'description' => '4 core values that earn the trust of industrial partners at Thanh Khang',
                'image' => $encodeImg('/assets/images/homepage/why-choose-us-bg.png', 'Why Do Customers Trust Thanh Khang?'),
                'image_mobile' => $encodeImg('/assets/images/homepage/why-choose-us-bg.png', 'Why Do Customers Trust Thanh Khang?'),
                'custom_fields' => $bannerCustomFields,
            ],
        ]);

        // Simulate post-T1-07 state: 4 ACTIVE pillars + 1 INACTIVE surplus row
        $pillarCustomFields = json_encode(['title_font_size' => 22], JSON_UNESCAPED_UNICODE);
        $seedRows = [
            [
                'status' => Slider::STATUS_ACTIVE,
                'sort' => 40,
                'vi_title' => 'Hàng rõ nguồn gốc',
                'vi_desc' => 'Sản phẩm nhập khẩu có chứng từ CO/CQ minh bạch, cam kết bảo hành chính hãng',
                'en_title' => 'Verified Origin',
                'en_desc' => 'Imported products with transparent CO/CQ documentation and genuine manufacturer warranty',
                'img' => '/assets/svg/icons/trust-check-circle.svg',
                'custom_fields' => $pillarCustomFields,
            ],
            [
                'status' => Slider::STATUS_ACTIVE,
                'sort' => 30,
                'vi_title' => 'Quy trình tối ưu',
                'vi_desc' => 'Nâng cao chất lượng quản lý dữ liệu, chủ động cập nhật tới khách hàng thông tin tiến độ, dữ liệu, lịch sử đơn hàng',
                'en_title' => 'Optimized Process',
                'en_desc' => 'Structured order data management with proactive updates on progress, specifications, and order history',
                'img' => '/assets/svg/icons/trust-clipboard.svg',
                'custom_fields' => null,
            ],
            [
                'status' => Slider::STATUS_ACTIVE,
                'sort' => 20,
                'vi_title' => 'Giao hàng toàn quốc',
                'vi_desc' => 'Theo tiến độ đã cam kết với từng khách hàng.',
                'en_title' => 'Nationwide Delivery',
                'en_desc' => 'Delivered reliably according to the schedule committed to every customer.',
                'img' => '/assets/svg/icons/trust-truck.svg',
                'custom_fields' => null,
            ],
            [
                'status' => Slider::STATUS_ACTIVE,
                'sort' => 10,
                'vi_title' => 'Dịch vụ sau bán',
                'vi_desc' => 'Đáp ứng kịp thời nhu cầu đổi, trả, bảo hành vật tư của khách hàng',
                'en_title' => 'After-Sales Service',
                'en_desc' => 'Prompt response for product exchanges, returns, and warranty support whenever needed',
                'img' => '/assets/svg/icons/trust-tool.svg',
                'custom_fields' => null,
            ],
            [
                'status' => Slider::STATUS_INACTIVE,
                'sort' => 10,
                'vi_title' => 'Hỗ trợ kỹ thuật',
                'vi_desc' => 'Old inactive row',
                'en_title' => 'Technical Support',
                'en_desc' => 'Old inactive row',
                'img' => '/assets/svg/icons/trust-tool.svg',
                'custom_fields' => null,
            ],
        ];

        $originSliderId = null;
        foreach ($seedRows as $i => $row) {
            $sid = DB::table('sliders')->insertGetId([
                'status' => $row['status'],
                'position_display' => 'HOME_TRUST_PILLARS',
                'position_sort' => $row['sort'],
                'is_video' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            if ($i === 0) {
                $originSliderId = $sid;
            }
            DB::table('slider_translations')->insert([
                [
                    'slider_id' => $sid,
                    'locale' => 'vi',
                    'title' => $row['vi_title'],
                    'description' => $row['vi_desc'],
                    'image' => $encodeImg($row['img'], $row['vi_title']),
                    'image_mobile' => $encodeImg($row['img'], $row['vi_title']),
                    'custom_fields' => $row['custom_fields'],
                ],
                [
                    'slider_id' => $sid,
                    'locale' => 'en',
                    'title' => $row['en_title'],
                    'description' => $row['en_desc'],
                    'image' => $encodeImg($row['img'], $row['en_title']),
                    'image_mobile' => $encodeImg($row['img'], $row['en_title']),
                    'custom_fields' => $row['custom_fields'],
                ],
            ]);
        }

        // Run the restoration migration (1st execution)
        $migration = require database_path('migrations/2026_12_10_100000_restore_home_trust_uy_tin_tan_tam_pillar.php');
        $migration->up();

        // Assert zero duplicate rows: still exactly 5 rows total, all ACTIVE
        $pillars = DB::table('sliders')
            ->whereNull('deleted_at')
            ->where('position_display', 'HOME_TRUST_PILLARS')
            ->orderByDesc('position_sort')
            ->orderByDesc('id')
            ->get()
            ->values();

        $this->assertCount(5, $pillars);
        $this->assertSame([50, 40, 30, 20, 10], $pillars->pluck('position_sort')->map(fn ($v) => (int) $v)->all());
        $this->assertSame(
            [Slider::STATUS_ACTIVE, Slider::STATUS_ACTIVE, Slider::STATUS_ACTIVE, Slider::STATUS_ACTIVE, Slider::STATUS_ACTIVE],
            $pillars->pluck('status')->all()
        );

        // Verify restored pillar #1 exact VI & EN copy and icon
        $firstVi = DB::table('slider_translations')->where('slider_id', $pillars[0]->id)->where('locale', 'vi')->first();
        $firstEn = DB::table('slider_translations')->where('slider_id', $pillars[0]->id)->where('locale', 'en')->first();

        $this->assertSame('Uy tín, tận tâm', $firstVi->title);
        $this->assertSame('Đặt sự hài lòng của khách hàng về chất lượng sản phẩm - dịch vụ lên hàng đầu', $firstVi->description);
        $this->assertSame('/assets/svg/icons/trust-thumbs-up.svg', json_decode($firstVi->image, true)['path']);
        $this->assertSame('Dedicated Integrity', $firstEn->title);
        $this->assertSame('Putting customer satisfaction in product quality and service excellence first', $firstEn->description);

        // Verify existing "Hàng rõ nguồn gốc" pillar kept its exact ID and custom_fields
        $this->assertSame($originSliderId, (int) $pillars[1]->id);
        $originVi = DB::table('slider_translations')->where('slider_id', $originSliderId)->where('locale', 'vi')->first();
        $this->assertSame('Hàng rõ nguồn gốc', $originVi->title);
        $this->assertSame($pillarCustomFields, $originVi->custom_fields);

        // Verify BANNER_HOME_TRUST updated description back to 5 core values while preserving background image & custom_fields
        $bannerVi = DB::table('slider_translations')->where('slider_id', $bannerId)->where('locale', 'vi')->first();
        $bannerEn = DB::table('slider_translations')->where('slider_id', $bannerId)->where('locale', 'en')->first();
        $this->assertSame('5 giá trị cốt lõi tạo nên niềm tin của các đối tác công nghiệp tại Thành Khang', $bannerVi->description);
        $this->assertSame('5 core values that earn the trust of industrial partners at Thanh Khang', $bannerEn->description);
        $this->assertSame('/assets/images/homepage/why-choose-us-bg.png', json_decode($bannerVi->image, true)['path']);
        $this->assertSame($bannerCustomFields, $bannerVi->custom_fields);

        // Verify idempotency (2nd execution)
        $migration->up();

        $pillarsAfterRerun = DB::table('sliders')
            ->whereNull('deleted_at')
            ->where('position_display', 'HOME_TRUST_PILLARS')
            ->orderByDesc('position_sort')
            ->orderByDesc('id')
            ->get();

        $this->assertCount(5, $pillarsAfterRerun);
        $this->assertSame($pillars->pluck('id')->all(), $pillarsAfterRerun->pluck('id')->all());
    }

    public function test_homepage_inertia_props_return_five_trust_pillars_with_restored_uy_tin_tan_tam_in_vi_and_en(): void
    {
        Cache::flush();

        $inertiaHeaders = [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => '',
        ];

        // 1. Vietnamese Homepage (/)
        $viRes = $this->get('/', $inertiaHeaders);
        $viRes->assertStatus(200);
        $viTrust = $viRes->json('props.trustSection');

        $this->assertNotNull($viTrust);
        $this->assertSame('Vì sao khách hàng tin tưởng chọn Thành Khang?', $viTrust['heading']);
        $this->assertSame('5 giá trị cốt lõi tạo nên niềm tin của các đối tác công nghiệp tại Thành Khang', $viTrust['description']);
        $this->assertCount(5, $viTrust['items']);

        $this->assertSame('Uy tín, tận tâm', $viTrust['items'][0]['title']);
        $this->assertSame('Đặt sự hài lòng của khách hàng về chất lượng sản phẩm - dịch vụ lên hàng đầu', $viTrust['items'][0]['description']);
        $this->assertStringEndsWith('/assets/svg/icons/trust-thumbs-up.svg', (string) ($viTrust['items'][0]['icon']['url'] ?? ''));

        $this->assertSame(
            ['Uy tín, tận tâm', 'Hàng rõ nguồn gốc', 'Quy trình tối ưu', 'Giao hàng toàn quốc', 'Dịch vụ sau bán'],
            array_column($viTrust['items'], 'title')
        );

        // 2. English Homepage (/en)
        $enRes = $this->get('/en', $inertiaHeaders);
        $enRes->assertStatus(200);
        $enTrust = $enRes->json('props.trustSection');

        $this->assertNotNull($enTrust);
        $this->assertSame('5 core values that earn the trust of industrial partners at Thanh Khang', $enTrust['description']);
        $this->assertCount(5, $enTrust['items']);

        $this->assertSame('Dedicated Integrity', $enTrust['items'][0]['title']);
        $this->assertSame('Putting customer satisfaction in product quality and service excellence first', $enTrust['items'][0]['description']);
        $this->assertSame(
            ['Dedicated Integrity', 'Verified Origin', 'Optimized Process', 'Nationwide Delivery', 'After-Sales Service'],
            array_column($enTrust['items'], 'title')
        );
    }
}
