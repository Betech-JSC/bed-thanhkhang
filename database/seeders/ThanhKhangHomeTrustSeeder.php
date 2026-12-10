<?php

namespace Database\Seeders;

use App\Models\Config;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use JamstackVietnam\Slider\Models\Slider;

class ThanhKhangHomeTrustSeeder extends Seeder
{
    /**
     * Idempotent seeder for Homepage Section 4 — Why Choose Us ("Vì sao khách hàng tin tưởng chọn Thành Khang?", Figma 595:15394).
     * - Seeds 1 BANNER_HOME_TRUST slider record if missing.
     * - Seeds 5 HOME_TRUST_PILLARS slider records (position_sort DESC: 50, 40, 30, 20, 10) if missing.
     */
    public function run(): void
    {
        error_reporting(E_ALL & ~E_DEPRECATED);

        $bannerImagePath = '/assets/images/homepage/why-choose-us-bg.png';
        $bannerTranslations = [
            'vi' => [
                'title' => 'Vì sao khách hàng tin tưởng chọn Thành Khang?',
                'description' => '5 giá trị cốt lõi tạo nên niềm tin của các đối tác công nghiệp tại Thành Khang',
                'alt' => 'Vì sao khách hàng tin tưởng chọn Thành Khang?',
            ],
            'en' => [
                'title' => 'Why Do Customers Trust Thanh Khang?',
                'description' => "5 core values behind industrial partners' trust in Thanh Khang",
                'alt' => 'Why Do Customers Trust Thanh Khang?',
            ],
        ];

        $pillars = [
            [
                'position_sort' => 50,
                'icon_path' => '/assets/svg/icons/trust-thumbs-up.svg',
                'vi' => [
                    'title' => 'Uy tín, tận tâm',
                    'description' => 'Đặt sự hài lòng của khách hàng về chất lượng sản phẩm - dịch vụ lên hàng đầu',
                ],
                'en' => [
                    'title' => 'Dedicated Integrity',
                    'description' => 'Putting customer satisfaction in product quality and service excellence first',
                ],
            ],
            [
                'position_sort' => 40,
                'icon_path' => '/assets/svg/icons/trust-check-circle.svg',
                'vi' => [
                    'title' => 'Hàng rõ nguồn gốc',
                    'description' => 'Sản phẩm nhập khẩu có chứng từ CO/CQ minh bạch, cam kết bảo hành chính hãng',
                ],
                'en' => [
                    'title' => 'Verified Origin',
                    'description' => 'Imported products with transparent CO/CQ documentation and genuine manufacturer warranty',
                ],
            ],
            [
                'position_sort' => 30,
                'icon_path' => '/assets/svg/icons/trust-clipboard.svg',
                'vi' => [
                    'title' => 'Quy trình tối ưu',
                    'description' => 'Nâng cao chất lượng quản lý dữ liệu, chủ động cập nhật tới khách hàng thông tin tiến độ, dữ liệu, lịch sử đơn hàng',
                ],
                'en' => [
                    'title' => 'Optimized Process',
                    'description' => 'Structured order data management with proactive updates on progress, specifications, and order history',
                ],
            ],
            [
                'position_sort' => 20,
                'icon_path' => '/assets/svg/icons/trust-truck.svg',
                'vi' => [
                    'title' => 'Giao hàng toàn quốc',
                    'description' => 'Theo tiến độ đã cam kết với từng khách hàng.',
                ],
                'en' => [
                    'title' => 'Nationwide Delivery',
                    'description' => 'Delivered reliably according to the schedule committed to every customer.',
                ],
            ],
            [
                'position_sort' => 10,
                'icon_path' => '/assets/svg/icons/trust-tool.svg',
                'vi' => [
                    'title' => 'Dịch vụ sau bán',
                    'description' => 'Đáp ứng kịp thời nhu cầu đổi, trả, bảo hành vật tư của khách hàng',
                ],
                'en' => [
                    'title' => 'After-Sales Service',
                    'description' => 'Prompt response for product exchanges, returns, and warranty support whenever needed',
                ],
            ],
        ];

        DB::transaction(function () use ($bannerImagePath, $bannerTranslations, $pillars) {
            // 1. Seed BANNER_HOME_TRUST (idempotent by position_display + position_sort)
            $existingBanner = Slider::query()
                ->where('position_display', 'BANNER_HOME_TRUST')
                ->where('position_sort', 10)
                ->first();

            if (!$existingBanner && Slider::query()->where('position_display', 'BANNER_HOME_TRUST')->count() === 0) {
                $bannerSlider = Slider::create([
                    'status' => Slider::STATUS_ACTIVE,
                    'position_display' => 'BANNER_HOME_TRUST',
                    'position_sort' => 10,
                    'is_video' => 0,
                ]);

                foreach (['vi', 'en'] as $locale) {
                    $tr = $bannerTranslations[$locale];
                    $imageJson = json_encode([
                        'path' => $bannerImagePath,
                        'alt' => $tr['alt'],
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

                    DB::table('slider_translations')->updateOrInsert(
                        [
                            'slider_id' => $bannerSlider->id,
                            'locale' => $locale,
                        ],
                        [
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
                        ]
                    );
                }
            }

            // 2. Seed 5 HOME_TRUST_PILLARS (idempotent by position_display + position_sort)
            foreach ($pillars as $pillar) {
                $exists = Slider::query()
                    ->where('position_display', 'HOME_TRUST_PILLARS')
                    ->where('position_sort', $pillar['position_sort'])
                    ->exists();

                if ($exists) {
                    continue;
                }

                $pillarSlider = Slider::create([
                    'status' => Slider::STATUS_ACTIVE,
                    'position_display' => 'HOME_TRUST_PILLARS',
                    'position_sort' => $pillar['position_sort'],
                    'is_video' => 0,
                ]);

                foreach (['vi', 'en'] as $locale) {
                    $tr = $pillar[$locale];
                    $iconJson = json_encode([
                        'path' => $pillar['icon_path'],
                        'alt' => $tr['title'],
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

                    DB::table('slider_translations')->updateOrInsert(
                        [
                            'slider_id' => $pillarSlider->id,
                            'locale' => $locale,
                        ],
                        [
                            'title' => $tr['title'],
                            'subtitle' => null,
                            'description' => $tr['description'],
                            'primary_cta_text' => null,
                            'primary_cta_link' => null,
                            'secondary_cta_text' => null,
                            'secondary_cta_link' => null,
                            'link' => null,
                            'target' => '_self',
                            'image' => $iconJson,
                            'image_mobile' => $iconJson,
                            'custom_fields' => null,
                        ]
                    );
                }
            }
        });

        Slider::clearSliderCaches();
        Config::clearBrandCaches();
    }
}
