<?php

use App\Models\Config;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use JamstackVietnam\Slider\Models\Slider;

return new class extends Migration
{
    /**
     * Self-contained, idempotent, non-destructive migration syncing all remaining
     * Tab 1 CMS content (T1-01, T1-02, T1-03, T1-06, T1-07, T1-08, T1-09, T1-10)
     * in both VI (exact approved copy) and EN, plus the 3 newly generated WebP images.
     */
    public function up(): void
    {
        $now = now();

        DB::transaction(function () use ($now) {
            if (Schema::hasTable('settings')) {
                $this->syncGeneralSettings($now);
            }

            if (Schema::hasTable('sliders') && Schema::hasTable('slider_translations')) {
                $this->syncHomeSliders($now);
                $this->syncHomeAboutGallery($now);
                $this->syncHomeTrustSection($now);
                $this->syncHomeProcessSection($now);
                $this->syncAboutPageSliders($now);
            }
        });

        $this->clearAllCaches();
    }

    public function down(): void
    {
        // Non-destructive rollback to protect live CMS-managed content.
    }

    protected function upsertSetting(string $group, string $name, string $value, $now): void
    {
        $existing = DB::table('settings')
            ->where('group', $group)
            ->where('name', $name)
            ->first();

        if ($existing) {
            DB::table('settings')
                ->where('id', $existing->id)
                ->update([
                    'val' => $value,
                    'updated_at' => $now,
                ]);
        } else {
            DB::table('settings')->insert([
                'group' => $group,
                'name' => $name,
                'val' => $value,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    protected function syncGeneralSettings($now): void
    {
        $settings = [
            // T1-06: Home About Us
            'home_about_lead_highlight' => 'Công ty TNHH Thương Mại và Dịch Vụ Kỹ Thuật Thành Khang',
            'home_about_lead_highlight_en' => 'Thanh Khang Trading and Technical Services Co., Ltd',
            'home_about_lead_rest' => 'là đại lý được uỷ quyền phân phối các sản phẩm thiết bị, linh kiện truyền động tại Việt Nam: tay vịn thang cuốn, xích tải, dây đai công nghiệp.',
            'home_about_lead_rest_en' => 'is an authorized distributor of power transmission equipment and components in Vietnam: escalator handrails, conveyor chains, and industrial belts.',
            'home_about_paragraph_1' => 'Thành Khang không chỉ phân phối sản phẩm – chúng tôi mang đến sự an tâm về dịch vụ tư vấn - xử lý đơn hàng, sự tin cậy về chất lượng sản phẩm và sự kết nối - đồng hành trực tiếp từ nhà sản xuất thiết bị.',
            'home_about_paragraph_1_en' => 'Thanh Khang does more than distribute products — we bring peace of mind through responsive consultation and order processing, trusted product quality, and direct factory-backed partnership.',
            'home_about_paragraph_2' => '',
            'home_about_paragraph_2_en' => '',
            'home_about_commitment_quote' => '"Đúng nguồn gốc – Đúng thông số – Đúng tiến độ"',
            'home_about_commitment_quote_en' => '"Genuine Origin – Exact Specifications – On-Time Delivery"',
            'home_about_commitment_sub' => 'Đó là cam kết chúng tôi mang đến cho mỗi khách hàng',
            'home_about_commitment_sub_en' => 'That is the commitment we deliver to every customer',

            // T1-09: Home Contact Description
            'home_contact_description' => 'Điền biểu mẫu để nhận báo giá. Gọi hotline hoặc chat Zalo nếu quý khách cần báo giá nhanh.',
            'home_contact_description_en' => 'Fill out the form to receive a quote. Call our hotline or chat via Zalo if you need a quick quote.',

            // T1-10: About Page Story Settings
            'about_story_eyebrow' => 'Câu chuyện của chúng tôi',
            'about_story_eyebrow_en' => 'Our Story',
            'about_story_heading' => 'Công ty TNHH Thương Mại và Dịch Vụ Kỹ Thuật Thành Khang',
            'about_story_heading_en' => 'Thanh Khang Trading and Technical Services Co., Ltd',
            'about_story_paragraph_1' => 'Công ty TNHH Thương Mại và Dịch Vụ Kỹ Thuật Thành Khang là đại lý được uỷ quyền phân phối các sản phẩm thiết bị, linh kiện truyền động tại Việt Nam: tay vịn thang cuốn, xích tải, dây đai công nghiệp.',
            'about_story_paragraph_1_en' => 'Thanh Khang Trading and Technical Services Co., Ltd is an authorized distributor of power transmission equipment and components in Vietnam: escalator handrails, conveyor chains, and industrial belts.',
            'about_story_paragraph_2' => 'Thành Khang không chỉ phân phối sản phẩm – chúng tôi mang đến sự an tâm về dịch vụ tư vấn - xử lý đơn hàng, sự tin cậy về chất lượng sản phẩm và sự kết nối - đồng hành trực tiếp từ nhà sản xuất thiết bị.',
            'about_story_paragraph_2_en' => 'Thanh Khang does more than distribute products — we bring peace of mind through responsive consultation and order processing, trusted product quality, and direct factory-backed partnership.',
            'about_story_paragraph_3' => '',
            'about_story_paragraph_3_en' => '',
            'about_story_commitment' => '"Đúng nguồn gốc – Đúng thông số – Đúng tiến độ" — Đó là cam kết chúng tôi mang đến cho mỗi khách hàng',
            'about_story_commitment_en' => '"Genuine Origin – Exact Specifications – On-Time Delivery" — That is the commitment we deliver to every customer',
        ];

        foreach ($settings as $key => $val) {
            $this->upsertSetting('general', $key, $val, $now);
        }
    }

    /**
     * Upsert an ordered slider group: updates existing rows (preserving custom_fields,
     * optionally preserving existing images/CTAs), creates missing rows, and marks any
     * surplus existing rows INACTIVE (never hard-deletes).
     */
    protected function syncSliderGroup(
        string $positionDisplay,
        array $items,
        $now,
        bool $replaceImages = true,
        bool $preserveExistingCtas = false
    ): void {
        $existingSliders = DB::table('sliders')
            ->whereNull('deleted_at')
            ->where('position_display', $positionDisplay)
            ->orderByRaw("CASE WHEN status = 'ACTIVE' THEN 0 ELSE 1 END")
            ->orderByDesc('position_sort')
            ->orderByDesc('id')
            ->get()
            ->values();

        $activeIds = [];

        foreach ($items as $idx => $item) {
            $existingSlider = $existingSliders->get($idx);
            $sort = (int) $item['position_sort'];

            if ($existingSlider) {
                $sliderId = (int) $existingSlider->id;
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
                    'position_display' => $positionDisplay,
                    'position_sort' => $sort,
                    'is_video' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $activeIds[] = $sliderId;

            foreach (['vi', 'en'] as $locale) {
                if (!isset($item[$locale])) {
                    continue;
                }
                $tr = $item[$locale];
                $existingTrans = DB::table('slider_translations')
                    ->where('slider_id', $sliderId)
                    ->where('locale', $locale)
                    ->first();

                $imageJson = null;
                $imageMobileJson = null;

                if ($replaceImages && !empty($item['image_path'])) {
                    $imgAlt = $tr['alt'] ?? $tr['title'] ?? '';
                    $imageJson = json_encode([
                        'path' => $item['image_path'],
                        'alt' => $imgAlt,
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    $imageMobileJson = $imageJson;
                } elseif (!$replaceImages) {
                    if ($existingTrans && !empty($existingTrans->image)) {
                        $imageJson = $existingTrans->image;
                        $imageMobileJson = $existingTrans->image_mobile ?? $existingTrans->image;
                    } elseif (!empty($item['fallback_image_path'])) {
                        $imgAlt = $tr['alt'] ?? $tr['title'] ?? '';
                        $imageJson = json_encode([
                            'path' => $item['fallback_image_path'],
                            'alt' => $imgAlt,
                        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        $imageMobileJson = $imageJson;
                    }
                }

                if ($existingTrans) {
                    $update = [];

                    if (array_key_exists('title', $tr)) {
                        $update['title'] = $tr['title'];
                    }
                    if (array_key_exists('subtitle', $tr)) {
                        $update['subtitle'] = $tr['subtitle'];
                    }
                    if (array_key_exists('description', $tr)) {
                        $update['description'] = $tr['description'];
                    }

                    if (!$preserveExistingCtas) {
                        if (array_key_exists('primary_cta_text', $tr)) {
                            $update['primary_cta_text'] = $tr['primary_cta_text'];
                        }
                        if (array_key_exists('primary_cta_link', $tr)) {
                            $update['primary_cta_link'] = $tr['primary_cta_link'];
                        }
                        if (array_key_exists('secondary_cta_text', $tr)) {
                            $update['secondary_cta_text'] = $tr['secondary_cta_text'];
                        }
                        if (array_key_exists('secondary_cta_link', $tr)) {
                            $update['secondary_cta_link'] = $tr['secondary_cta_link'];
                        }
                        if (array_key_exists('link', $tr)) {
                            $update['link'] = $tr['link'];
                        }
                        if (array_key_exists('target', $tr)) {
                            $update['target'] = $tr['target'];
                        }
                    }

                    if ($replaceImages && !empty($item['image_path'])) {
                        $update['image'] = $imageJson;
                        $update['image_mobile'] = $imageMobileJson;
                    } elseif (!$replaceImages && empty($existingTrans->image) && $imageJson !== null) {
                        $update['image'] = $imageJson;
                        $update['image_mobile'] = $imageMobileJson;
                    }

                    if (!empty($update)) {
                        DB::table('slider_translations')
                            ->where('id', $existingTrans->id)
                            ->update($update);
                    }
                } else {
                    DB::table('slider_translations')->insert([
                        'slider_id' => $sliderId,
                        'locale' => $locale,
                        'title' => $tr['title'] ?? '',
                        'subtitle' => $tr['subtitle'] ?? null,
                        'description' => $tr['description'] ?? null,
                        'primary_cta_text' => $tr['primary_cta_text'] ?? null,
                        'primary_cta_link' => $tr['primary_cta_link'] ?? null,
                        'secondary_cta_text' => $tr['secondary_cta_text'] ?? null,
                        'secondary_cta_link' => $tr['secondary_cta_link'] ?? null,
                        'link' => $tr['link'] ?? null,
                        'target' => $tr['target'] ?? '_self',
                        'image' => $imageJson,
                        'image_mobile' => $imageMobileJson,
                        'custom_fields' => null,
                    ]);
                }
            }
        }

        // Mark any surplus rows INACTIVE (never hard-delete!)
        $surplusIds = $existingSliders
            ->pluck('id')
            ->map(fn($id) => (int) $id)
            ->reject(fn(int $id) => in_array($id, $activeIds, true))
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

    protected function syncHomeSliders($now): void
    {
        // T1-01, T1-02, T1-03: Exact 3 ACTIVE HOME_SLIDER slides
        $this->syncSliderGroup('HOME_SLIDER', [
            [
                'position_sort' => 30,
                'image_path' => '/assets/images/homepage/hero-banner-2.webp',
                'vi' => [
                    'subtitle' => 'Tư vấn lựa chọn sản phẩm đúng thông số và điều kiện vận hành',
                    'title' => 'Linh kiện - thiết bị truyền động đa ngành',
                    'description' => 'Đáp ứng đa dạng ứng dụng: tay vịn - xích tải thang cuốn, xích truyền động bãi đỗ xe thông minh, xích băng tải hàng hoá, xích dây chuyền sản xuất, đóng gói',
                    'primary_cta_text' => 'Xem sản phẩm',
                    'primary_cta_link' => '/san-pham',
                    'secondary_cta_text' => 'Liên hệ báo giá',
                    'secondary_cta_link' => '#contact-section',
                    'link' => '/san-pham',
                    'target' => '_self',
                    'alt' => 'Linh kiện - thiết bị truyền động đa ngành - Thành Khang',
                ],
                'en' => [
                    'subtitle' => 'Technical consultation tailored to specifications and operating conditions',
                    'title' => 'Multi-Industry Transmission Parts & Equipment',
                    'description' => 'Serving diverse applications: escalator handrails and step chains, smart parking drive chains, cargo conveyor chains, and production & packaging line chains',
                    'primary_cta_text' => 'View Products',
                    'primary_cta_link' => '/en/products',
                    'secondary_cta_text' => 'Request a Quote',
                    'secondary_cta_link' => '#contact-section',
                    'link' => '/en/products',
                    'target' => '_self',
                    'alt' => 'Multi-Industry Transmission Parts and Equipment - Thanh Khang',
                ],
            ],
            [
                'position_sort' => 20,
                'image_path' => '/assets/images/homepage/hero-banner-bldc-fan.webp',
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
                    'alt' => 'Giải pháp thông gió tiết kiệm điện cho nhà xưởng, trang trại - Quạt BLDC Thành Khang',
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
                    'alt' => 'Energy-Saving Ventilation Solutions for Factories and Farms - Thanh Khang BLDC Fans',
                ],
            ],
            [
                'position_sort' => 10,
                'image_path' => '/assets/images/homepage/hero-banner-dossier-laptop.webp',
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
                    'alt' => 'Thành Khang chủ động - Khách hàng thuận tiện',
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
                    'alt' => 'Proactive Thanh Khang - Convenient for Customers',
                ],
            ],
        ], $now, true, false);
    }

    protected function syncHomeAboutGallery($now): void
    {
        // T1-06: Replace ONLY the 3rd wide slot (index 2 / position_sort=10, previously about-engineer-3.png or hero-banner-1.webp)
        $targetImagePath = '/assets/images/homepage/about-engineer-blueprint.webp';
        $titles = [
            'vi' => 'Kỹ sư Thành Khang đo đạc và kiểm tra bản vẽ kỹ thuật',
            'en' => 'Thanh Khang engineer measuring and inspecting technical blueprints',
        ];

        $gallery = DB::table('sliders')
            ->whereNull('deleted_at')
            ->where('position_display', 'HOME_ABOUT_GALLERY')
            ->where('status', Slider::STATUS_ACTIVE)
            ->orderByDesc('position_sort')
            ->orderByDesc('id')
            ->get()
            ->values();

        if ($gallery->isEmpty()) {
            return;
        }

        // Locate by existing image reference first, fallback to 3rd slot (index 2)
        $targetSlider = null;
        foreach ($gallery as $slider) {
            $viTrans = DB::table('slider_translations')
                ->where('slider_id', $slider->id)
                ->where('locale', 'vi')
                ->first();
            $imgStr = (string) ($viTrans->image ?? '');
            if (
                str_contains($imgStr, 'about-engineer-3')
                || str_contains($imgStr, 'about-engineer-blueprint')
                || str_contains($imgStr, 'hero-banner-1')
            ) {
                $targetSlider = $slider;
                break;
            }
        }

        if (!$targetSlider) {
            $targetSlider = $gallery->get(2) ?? $gallery->last();
        }

        if ($targetSlider) {
            $this->updateSliderImageAndTitle((int) $targetSlider->id, $targetImagePath, $titles, $now);
        }
    }

    protected function syncHomeTrustSection($now): void
    {
        // T1-07: Update BANNER_HOME_TRUST description (preserve existing background image)
        $trustBanner = DB::table('sliders')
            ->whereNull('deleted_at')
            ->where('position_display', 'BANNER_HOME_TRUST')
            ->orderByDesc('position_sort')
            ->orderByDesc('id')
            ->first();

        if ($trustBanner) {
            DB::table('sliders')
                ->where('id', $trustBanner->id)
                ->update(['updated_at' => $now]);

            foreach ([
                'vi' => '4 giá trị cốt lõi tạo nên niềm tin của các đối tác công nghiệp tại Thành Khang',
                'en' => '4 core values that earn the trust of industrial partners at Thanh Khang',
            ] as $locale => $desc) {
                DB::table('slider_translations')
                    ->where('slider_id', $trustBanner->id)
                    ->where('locale', $locale)
                    ->update(['description' => $desc]);
            }
        }

        // T1-07: Upsert EXACT 4 ACTIVE pillars (position_sort 40, 30, 20, 10); mark 5th+ INACTIVE
        $this->syncSliderGroup('HOME_TRUST_PILLARS', [
            [
                'position_sort' => 40,
                'image_path' => '/assets/svg/icons/trust-check-circle.svg',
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
        ], $now, true, true);
    }

    protected function syncHomeProcessSection($now): void
    {
        // T1-08: Update BANNER_HOME_PROCESS description (preserve existing background image)
        $processBanner = DB::table('sliders')
            ->whereNull('deleted_at')
            ->where('position_display', 'BANNER_HOME_PROCESS')
            ->orderByDesc('position_sort')
            ->orderByDesc('id')
            ->first();

        if ($processBanner) {
            DB::table('sliders')
                ->where('id', $processBanner->id)
                ->update(['updated_at' => $now]);

            foreach ([
                'vi' => 'Đội ngũ Thành Khang tư vấn chọn đúng sản phẩm theo thông số và điều kiện vận hành, đặt hàng, giao hàng đúng tiến độ, giúp khách hàng chủ động nguồn vật tư, tối ưu chi phí và hạn chế gián đoạn hoạt động.',
                'en' => 'Our Thanh Khang team advises on selecting the right product by technical specifications and operating conditions, managing ordering and on-time delivery so you stay proactive with supply, optimize costs, and minimize operational downtime.',
            ] as $locale => $desc) {
                DB::table('slider_translations')
                    ->where('slider_id', $processBanner->id)
                    ->where('locale', $locale)
                    ->update(['description' => $desc]);
            }
        }

        // T1-08: Upsert EXACT 5 ACTIVE steps (position_sort 50, 40, 30, 20, 10); mark surplus >5 INACTIVE
        $this->syncSliderGroup('HOME_PROCESS_STEPS', [
            [
                'position_sort' => 50,
                'vi' => [
                    'subtitle' => '1',
                    'title' => 'Tiếp nhận thông tin',
                    'description' => 'Thành Khang nhận thông tin về mã sản phẩm hoặc mã thiết bị ứng dụng, số lượng/khối lượng đặt hàng qua biểu mẫu báo giá/Zalo/Email.',
                ],
                'en' => [
                    'subtitle' => '1',
                    'title' => 'Receive Inquiry',
                    'description' => 'Thanh Khang receives product codes or equipment details and order quantities via quote form, Zalo, or email.',
                ],
            ],
            [
                'position_sort' => 40,
                'vi' => [
                    'subtitle' => '2',
                    'title' => 'Tư vấn & báo giá',
                    'description' => 'Thành Khang xác nhận thông số, tư vấn sản phẩm phù hợp và gửi báo giá chi tiết',
                ],
                'en' => [
                    'subtitle' => '2',
                    'title' => 'Consultation & Quotation',
                    'description' => 'Thanh Khang confirms technical parameters, recommends suitable products, and sends a detailed quotation.',
                ],
            ],
            [
                'position_sort' => 30,
                'vi' => [
                    'subtitle' => '3',
                    'title' => 'Hợp đồng',
                    'description' => 'Thống nhất mã sản phẩm, điều khoản, tiến độ và ký hợp đồng/PO.',
                ],
                'en' => [
                    'subtitle' => '3',
                    'title' => 'Contract & PO',
                    'description' => 'Finalize product codes, commercial terms, delivery schedule, and sign the contract or purchase order.',
                ],
            ],
            [
                'position_sort' => 20,
                'vi' => [
                    'subtitle' => '4',
                    'title' => 'Nhập khẩu/xuất kho',
                    'description' => 'Chuẩn bị đơn hàng với mã có sẵn hoặc tiến hành đặt hàng với hàng đặt trước, kiểm định chất lượng hàng, chuẩn bị đầy đủ hồ sơ hàng hoá.',
                ],
                'en' => [
                    'subtitle' => '4',
                    'title' => 'Import / Warehouse Dispatch',
                    'description' => 'Fulfill from ready stock or place factory pre-orders, conduct quality inspection, and prepare full shipment documentation.',
                ],
            ],
            [
                'position_sort' => 10,
                'vi' => [
                    'subtitle' => '5',
                    'title' => 'Giao hàng',
                    'description' => 'Đóng gói hàng theo tiêu chuẩn, giao hàng đúng tiến độ, bàn giao chứng từ và hóa đơn VAT hợp lệ',
                ],
                'en' => [
                    'subtitle' => '5',
                    'title' => 'Delivery & Handover',
                    'description' => 'Standard industrial packaging, on-time delivery, and complete handover of certificates and valid VAT invoices.',
                ],
            ],
        ], $now, false, true);
    }

    protected function syncAboutPageSliders($now): void
    {
        // T1-10A: BANNER_ABOUT_HERO (preserve existing image!)
        $this->syncSliderGroup('BANNER_ABOUT_HERO', [
            [
                'position_sort' => 10,
                'fallback_image_path' => '/assets/images/about/about-hero-banner.png',
                'vi' => [
                    'subtitle' => 'Về Thành Khang',
                    'title' => 'KẾT NỐI UY TÍN - ĐỒNG HÀNH DÀI LÂU',
                    'description' => 'Giải pháp linh kiện - thiết bị truyền động công nghiệp. Chuyển động bền bỉ cùng sự vận hành liên tục của doanh nghiệp.',
                    'alt' => 'Về Thành Khang - Kết nối uy tín, đồng hành dài lâu',
                ],
                'en' => [
                    'subtitle' => 'About Thanh Khang',
                    'title' => 'TRUSTED CONNECTIONS — LONG-TERM PARTNERSHIP',
                    'description' => 'Industrial transmission parts and equipment solutions. Enduring motion powering your business continuity.',
                    'alt' => 'About Thanh Khang - Trusted Connections, Long-Term Partnership',
                ],
            ],
        ], $now, false, true);

        // T1-10B: ABOUT_STORY_GALLERY — replace ONLY slot 0 (about-story-chain-inspection.png, identical MD5 to about-engineer-3.png)
        $aboutGallery = DB::table('sliders')
            ->whereNull('deleted_at')
            ->where('position_display', 'ABOUT_STORY_GALLERY')
            ->where('status', Slider::STATUS_ACTIVE)
            ->orderByDesc('position_sort')
            ->orderByDesc('id')
            ->get()
            ->values();

        if ($aboutGallery->isNotEmpty()) {
            $targetAboutSlider = null;
            foreach ($aboutGallery as $slider) {
                $viTrans = DB::table('slider_translations')
                    ->where('slider_id', $slider->id)
                    ->where('locale', 'vi')
                    ->first();
                $imgStr = (string) ($viTrans->image ?? '');
                if (
                    str_contains($imgStr, 'about-story-chain-inspection')
                    || str_contains($imgStr, 'about-engineer-3')
                    || str_contains($imgStr, 'about-engineer-blueprint')
                ) {
                    $targetAboutSlider = $slider;
                    break;
                }
            }

            if (!$targetAboutSlider) {
                $targetAboutSlider = $aboutGallery->get(0);
            }

            if ($targetAboutSlider) {
                $this->updateSliderImageAndTitle(
                    (int) $targetAboutSlider->id,
                    '/assets/images/homepage/about-engineer-blueprint.webp',
                    [
                        'vi' => 'Kỹ sư Thành Khang đo đạc và kiểm tra bản vẽ kỹ thuật',
                        'en' => 'Thanh Khang engineer measuring and inspecting technical blueprints',
                    ],
                    $now
                );
            }
        }

        // T1-10C: ABOUT_MISSION_VISION_ITEMS — exact 2 ACTIVE items (20 = SỨ MỆNH, 10 = TẦM NHÌN)
        $this->syncSliderGroup('ABOUT_MISSION_VISION_ITEMS', [
            [
                'position_sort' => 20,
                'vi' => [
                    'subtitle' => 'SỨ MỆNH',
                    'title' => 'Đồng hành cùng khách hàng trong hành trình vận hành liên tục',
                    'description' => 'Thông qua việc cung cấp những sản phẩm và giải pháp phù hợp, đáp ứng đúng nhu cầu, đủ tiêu chuẩn và tối ưu hiệu quả cho từng công trình.',
                ],
                'en' => [
                    'subtitle' => 'MISSION',
                    'title' => 'Partnering with Customers for Continuous Operation',
                    'description' => 'Providing tailored, standards-compliant products and solutions that meet exact requirements and optimize efficiency for every project.',
                ],
            ],
            [
                'position_sort' => 10,
                'vi' => [
                    'subtitle' => 'TẦM NHÌN',
                    'title' => 'Trở thành nhà cung cấp được tin chọn bền lâu.',
                    'description' => 'Xây dựng mối quan hệ hợp tác bền vững bằng chất lượng sản phẩm, sự minh bạch và tinh thần đồng hành lâu dài cùng khách hàng.',
                ],
                'en' => [
                    'subtitle' => 'VISION',
                    'title' => 'Becoming a Long-Term Trusted Supplier of Choice.',
                    'description' => 'Building sustainable partnerships through product quality, transparency, and a commitment to long-term companionship with every customer.',
                ],
            ],
        ], $now, false, true);

        // T1-10D: ABOUT_COMPANION_CARDS — exact 2 ACTIVE cards (20, 10), preserve existing card images & CTA links!
        $this->syncSliderGroup('ABOUT_COMPANION_CARDS', [
            [
                'position_sort' => 20,
                'fallback_image_path' => '/assets/images/about/about-companion-consulting.png',
                'vi' => [
                    'title' => 'Tư vấn & Cung ứng',
                    'description' => 'Chúng tôi phân tích thông số và nhu cầu ứng dụng để đề xuất đúng dòng linh kiện, tối ưu chi phí và thời gian mua sắm.',
                    'primary_cta_text' => 'Liên hệ tư vấn',
                    'primary_cta_link' => '/lien-he',
                    'link' => '/lien-he',
                    'alt' => 'Tư vấn & Cung ứng - Thành Khang',
                ],
                'en' => [
                    'title' => 'Consulting & Supply',
                    'description' => 'We analyze specifications and application requirements to recommend the right components, optimizing procurement costs and lead times.',
                    'primary_cta_text' => 'Contact for Consultation',
                    'primary_cta_link' => '/en/contact',
                    'link' => '/en/contact',
                    'alt' => 'Consulting & Supply - Thanh Khang',
                ],
            ],
            [
                'position_sort' => 10,
                'fallback_image_path' => '/assets/images/about/about-companion-aftersales.png',
                'vi' => [
                    'title' => 'Pháp lý minh bạch',
                    'description' => 'Đảm bảo nguồn gốc, chứng từ hàng hoá minh bạch, tiến độ giao hàng và chính sách bảo hành sản phẩm rõ ràng.',
                    'primary_cta_text' => 'Liên hệ hỗ trợ',
                    'primary_cta_link' => '/lien-he',
                    'link' => '/lien-he',
                    'alt' => 'Pháp lý minh bạch - Thành Khang',
                ],
                'en' => [
                    'title' => 'Transparent Compliance',
                    'description' => 'Guaranteeing verified product origin, transparent documentation, reliable delivery schedules, and clear warranty policies.',
                    'primary_cta_text' => 'Contact for Support',
                    'primary_cta_link' => '/en/contact',
                    'link' => '/en/contact',
                    'alt' => 'Transparent Compliance - Thanh Khang',
                ],
            ],
        ], $now, false, true);
    }

    protected function updateSliderImageAndTitle(int $sliderId, string $imagePath, array $titles, $now): void
    {
        DB::table('sliders')
            ->where('id', $sliderId)
            ->update(['updated_at' => $now]);

        foreach (['vi', 'en'] as $locale) {
            $title = $titles[$locale];
            $imageJson = json_encode([
                'path' => $imagePath,
                'alt' => $title,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            $existingTrans = DB::table('slider_translations')
                ->where('slider_id', $sliderId)
                ->where('locale', $locale)
                ->first();

            if ($existingTrans) {
                DB::table('slider_translations')
                    ->where('id', $existingTrans->id)
                    ->update([
                        'title' => $title,
                        'image' => $imageJson,
                        'image_mobile' => $imageJson,
                    ]);
            } else {
                DB::table('slider_translations')->insert([
                    'slider_id' => $sliderId,
                    'locale' => $locale,
                    'title' => $title,
                    'subtitle' => null,
                    'description' => null,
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

    protected function clearAllCaches(): void
    {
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
};
