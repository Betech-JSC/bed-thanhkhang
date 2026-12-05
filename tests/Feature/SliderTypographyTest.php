<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use JamstackVietnam\Core\Models\Admin;
use JamstackVietnam\Slider\Models\Slider;
use JamstackVietnam\Slider\Models\SliderTranslation;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SliderTypographyTest extends TestCase
{
    use RefreshDatabase;

    protected Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'admin']);
        Gate::before(fn () => true);

        $this->admin = Admin::firstOrCreate(
            ['email' => 'admin_slider_typography@thanhkhang.vn'],
            [
                'name' => 'Admin Slider Tester',
                'password' => bcrypt('secret123'),
                'status' => Admin::STATUS_ACTIVE,
            ]
        );
        $this->admin->assignRole($role);
    }

    /**
     * (a) Saving valid custom_fields font sizes for VI & EN independently.
     */
    public function test_admin_can_save_custom_font_sizes_independently_for_vi_and_en(): void
    {
        $createRes = $this->actingAs($this->admin, 'admin')->postJson('/admin/sliders/store', [
            'title' => 'GIẢI PHÁP XÍCH CÔNG NGHIỆP CHUẨN OEM',
            'subtitle' => 'CHÍNH HÃNG TỪ NHÀ MÁY',
            'description' => 'Cung cấp phụ tùng thang cuốn và xích công nghiệp.',
            'status' => Slider::STATUS_ACTIVE,
            'position_display' => 'HOME_SLIDER',
            'position_sort' => 10,
            'custom_fields' => [
                'title_font_size' => '40',
                'subtitle_font_size' => 22,
                'description_font_size' => '15',
            ],
        ]);

        $createRes->assertStatus(200);
        $sliderId = $createRes->json('id');
        $this->assertNotNull($sliderId);

        // Save independent EN translation with different font sizes
        $updateEnRes = $this->actingAs($this->admin, 'admin')->postJson("/admin/en/sliders/store/{$sliderId}", [
            'id' => $sliderId,
            'title' => 'OEM INDUSTRIAL CHAIN SOLUTIONS',
            'subtitle' => 'FACTORY DIRECT',
            'description' => 'Genuine escalator parts and industrial chains.',
            'status' => Slider::STATUS_ACTIVE,
            'position_display' => 'HOME_SLIDER',
            'position_sort' => 10,
            'custom_fields' => [
                'title_font_size' => 36,
                'subtitle_font_size' => 18,
                'description_font_size' => 14,
            ],
        ]);

        $updateEnRes->assertStatus(200);

        $slider = Slider::with('translations')->findOrFail($sliderId);
        $viTrans = $slider->translate('vi', false);
        $enTrans = $slider->translate('en', false);

        $this->assertSame([
            'title_font_size' => 40,
            'subtitle_font_size' => 22,
            'description_font_size' => 15,
        ], $viTrans->custom_fields);

        $this->assertSame([
            'title_font_size' => 36,
            'subtitle_font_size' => 18,
            'description_font_size' => 14,
        ], $enTrans->custom_fields);

        // Verify Admin EN form returns EN's own custom_fields (not VI fallback)
        $enFormRes = $this->actingAs($this->admin, 'admin')->getJson("/admin/en/sliders/form/{$sliderId}");
        $enFormRes->assertStatus(200);
        $this->assertSame(36, $enFormRes->json('custom_fields.title_font_size'));
        $this->assertSame(18, $enFormRes->json('custom_fields.subtitle_font_size'));
        $this->assertSame(14, $enFormRes->json('custom_fields.description_font_size'));
    }

    /**
     * (b) Rejecting out-of-range and non-integer font-size values with 422.
     */
    public function test_admin_rejects_out_of_range_and_invalid_font_sizes_with_422(): void
    {
        $tooSmallRes = $this->actingAs($this->admin, 'admin')->postJson('/admin/sliders/store', [
            'title' => 'Banner Test Min Bounds',
            'status' => Slider::STATUS_ACTIVE,
            'position_display' => 'HOME_SLIDER',
            'custom_fields' => [
                'title_font_size' => 5,
                'subtitle_font_size' => 10,
                'description_font_size' => 8,
            ],
        ]);

        $tooSmallRes->assertStatus(422);
        $tooSmallRes->assertJsonValidationErrors([
            'custom_fields.title_font_size',
            'custom_fields.subtitle_font_size',
            'custom_fields.description_font_size',
        ]);

        $tooLargeRes = $this->actingAs($this->admin, 'admin')->postJson('/admin/sliders/store', [
            'title' => 'Banner Test Max Bounds',
            'status' => Slider::STATUS_ACTIVE,
            'position_display' => 'HOME_SLIDER',
            'custom_fields' => [
                'title_font_size' => 200,
                'subtitle_font_size' => 60,
                'description_font_size' => 45,
            ],
        ]);

        $tooLargeRes->assertStatus(422);
        $tooLargeRes->assertJsonValidationErrors([
            'custom_fields.title_font_size',
            'custom_fields.subtitle_font_size',
            'custom_fields.description_font_size',
        ]);

        $nonIntRes = $this->actingAs($this->admin, 'admin')->postJson('/admin/sliders/store', [
            'title' => 'Banner Test Non-Integer',
            'status' => Slider::STATUS_ACTIVE,
            'position_display' => 'HOME_SLIDER',
            'custom_fields' => [
                'title_font_size' => '36px',
            ],
        ]);

        $nonIntRes->assertStatus(422);
        $nonIntRes->assertJsonValidationErrors(['custom_fields.title_font_size']);
    }

    /**
     * (c) Clearing font sizes back to empty/null reverts cleanly on VI & EN without VI leaking onto EN,
     * and immediately invalidates frontend banner caches.
     */
    public function test_clearing_font_sizes_reverts_cleanly_per_locale_and_flushes_cache(): void
    {
        $slider = Slider::create([
            'status' => Slider::STATUS_ACTIVE,
            'position_display' => 'HOME_SLIDER',
            'position_sort' => 20,
        ]);

        SliderTranslation::create([
            'slider_id' => $slider->id,
            'locale' => 'vi',
            'title' => 'Tiêu đề Tiếng Việt',
            'custom_fields' => [
                'title_font_size' => 42,
                'subtitle_font_size' => 20,
                'description_font_size' => 15,
            ],
        ]);

        SliderTranslation::create([
            'slider_id' => $slider->id,
            'locale' => 'en',
            'title' => 'English Headline',
            'custom_fields' => [
                'title_font_size' => 38,
            ],
        ]);

        Cache::put('home_page_data_en', ['stale' => true], 3600);
        Cache::put('home_page_data_vi', ['stale' => true], 3600);

        // Clear font sizes ONLY on EN
        $clearEnRes = $this->actingAs($this->admin, 'admin')->postJson("/admin/en/sliders/store/{$slider->id}", [
            'id' => $slider->id,
            'title' => 'English Headline',
            'status' => Slider::STATUS_ACTIVE,
            'position_display' => 'HOME_SLIDER',
            'position_sort' => 20,
            'custom_fields' => [
                'title_font_size' => '',
                'subtitle_font_size' => null,
                'description_font_size' => '',
            ],
        ]);

        $clearEnRes->assertStatus(200);

        // Cache must be flushed immediately even when only slider_translations changed
        $this->assertNull(Cache::get('home_page_data_en'));
        $this->assertNull(Cache::get('home_page_data_vi'));

        $slider->refresh();
        $this->assertNull($slider->translate('en', false)->custom_fields);
        $this->assertSame(42, $slider->translate('vi', false)->custom_fields['title_font_size']);

        // Verify EN form & EN transform return null (NOT VI's 42!)
        $enFormRes = $this->actingAs($this->admin, 'admin')->getJson("/admin/en/sliders/form/{$slider->id}");
        $enFormRes->assertStatus(200);
        $this->assertNull($enFormRes->json('custom_fields'));

        // Now clear VI font sizes as well
        $clearViRes = $this->actingAs($this->admin, 'admin')->postJson("/admin/sliders/store/{$slider->id}", [
            'id' => $slider->id,
            'title' => 'Tiêu đề Tiếng Việt',
            'status' => Slider::STATUS_ACTIVE,
            'position_display' => 'HOME_SLIDER',
            'position_sort' => 20,
            'custom_fields' => [
                'title_font_size' => '',
                'subtitle_font_size' => '',
                'description_font_size' => '',
            ],
        ]);

        $clearViRes->assertStatus(200);
        $slider->refresh();
        $this->assertNull($slider->translate('vi', false)->custom_fields);
    }

    /**
     * (d) Preserving unrelated keys inside custom_fields when saving or clearing font sizes.
     */
    public function test_preserves_unrelated_custom_fields_keys_when_updating_or_clearing_font_sizes(): void
    {
        $slider = Slider::create([
            'status' => Slider::STATUS_ACTIVE,
            'position_display' => 'BANNER_ABOUT_HERO',
            'position_sort' => 10,
        ]);

        SliderTranslation::create([
            'slider_id' => $slider->id,
            'locale' => 'vi',
            'title' => 'Về Thành Khang',
            'custom_fields' => [
                'legacy_badge' => 'ISO-9001',
                'title_font_size' => 44,
            ],
        ]);

        // Update font size without resending legacy_badge
        $updateRes = $this->actingAs($this->admin, 'admin')->postJson("/admin/sliders/store/{$slider->id}", [
            'id' => $slider->id,
            'title' => 'Về Thành Khang',
            'status' => Slider::STATUS_ACTIVE,
            'position_display' => 'BANNER_ABOUT_HERO',
            'custom_fields' => [
                'title_font_size' => 36,
                'subtitle_font_size' => '',
                'description_font_size' => '',
            ],
        ]);

        $updateRes->assertStatus(200);
        $saved = $slider->fresh()->translate('vi', false)->custom_fields;
        $this->assertSame('ISO-9001', $saved['legacy_badge'] ?? null);
        $this->assertSame(36, $saved['title_font_size'] ?? null);
        $this->assertArrayNotHasKey('subtitle_font_size', $saved);

        // Clear all font sizes — legacy_badge MUST remain intact
        $clearRes = $this->actingAs($this->admin, 'admin')->postJson("/admin/sliders/store/{$slider->id}", [
            'id' => $slider->id,
            'title' => 'Về Thành Khang',
            'status' => Slider::STATUS_ACTIVE,
            'position_display' => 'BANNER_ABOUT_HERO',
            'custom_fields' => [
                'title_font_size' => null,
                'subtitle_font_size' => null,
                'description_font_size' => null,
            ],
        ]);

        $clearRes->assertStatus(200);
        $afterClear = $slider->fresh()->translate('vi', false)->custom_fields;
        $this->assertSame(['legacy_badge' => 'ISO-9001'], $afterClear);
    }

    /**
     * (e) Frontend Inertia / JSON endpoints deliver custom_fields across Home, About, Products, Documents, and Process.
     */
    public function test_frontend_pages_deliver_slider_custom_fields_for_all_banner_positions(): void
    {
        $fixtures = [
            'HOME_SLIDER' => ['title' => 'Hero Home', 'custom_fields' => ['title_font_size' => 42, 'subtitle_font_size' => 22, 'description_font_size' => 15]],
            'BANNER_HOME_TRUST' => ['title' => 'Vì sao chọn Thành Khang', 'custom_fields' => ['title_font_size' => 30, 'description_font_size' => 14]],
            'HOME_TRUST_PILLARS' => ['title' => 'Pillar 1 dài hơn', 'custom_fields' => ['title_font_size' => 20, 'description_font_size' => 14]],
            'BANNER_HOME_PROCESS' => ['title' => 'Quy trình làm việc', 'custom_fields' => ['title_font_size' => 32]],
            'HOME_PROCESS_STEPS' => ['title' => 'Bước 1', 'custom_fields' => ['title_font_size' => 18]],
            'BANNER_HOME_CATEGORIES_CTA' => ['title' => 'Khám phá toàn bộ sản phẩm', 'custom_fields' => ['title_font_size' => 18]],
            'BANNER_ABOUT_HERO' => ['title' => 'Về Thành Khang Hero', 'custom_fields' => ['title_font_size' => 40, 'description_font_size' => 15]],
            'BANNER_ABOUT_MISSION_VISION' => ['title' => 'Sứ mệnh nền', 'custom_fields' => ['title_font_size' => 34]],
            'ABOUT_MISSION_VISION_ITEMS' => ['title' => 'Sứ mệnh', 'custom_fields' => ['title_font_size' => 26, 'description_font_size' => 15]],
            'ABOUT_STATS_ITEMS' => ['title' => '15+ Năm', 'custom_fields' => ['title_font_size' => 44]],
            'ABOUT_COMPANION_CARDS' => ['title' => 'Đồng hành 1', 'custom_fields' => ['title_font_size' => 22]],
            'BANNER_PRODUCT_HERO' => ['title' => 'Danh mục sản phẩm', 'custom_fields' => ['title_font_size' => 32, 'description_font_size' => 15]],
            'BANNER_DOCUMENT_HERO' => ['title' => 'Tài liệu kỹ thuật', 'custom_fields' => ['title_font_size' => 30]],
            'BANNER_DOCUMENT_CTA' => ['title' => 'Cần tư vấn tài liệu', 'custom_fields' => ['title_font_size' => 28]],
            'BANNER_PROCESS_HERO' => ['title' => 'Quy trình cung ứng', 'custom_fields' => ['title_font_size' => 34]],
        ];

        foreach ($fixtures as $position => $spec) {
            $slider = Slider::create([
                'status' => Slider::STATUS_ACTIVE,
                'position_display' => $position,
                'position_sort' => 999,
            ]);

            SliderTranslation::create([
                'slider_id' => $slider->id,
                'locale' => 'vi',
                'title' => $spec['title'],
                'subtitle' => 'Subtitle ' . $position,
                'description' => 'Description ' . $position,
                'custom_fields' => $spec['custom_fields'],
            ]);
        }

        Slider::clearSliderCaches();

        // 1. Home (/)
        $homeRes = $this->getJson('/');
        $homeRes->assertStatus(200);
        $this->assertSame(42, $homeRes->json('sliders.0.custom_fields.title_font_size'));
        $this->assertSame(22, $homeRes->json('sliders.0.custom_fields.subtitle_font_size'));
        $this->assertSame(15, $homeRes->json('sliders.0.custom_fields.description_font_size'));
        $this->assertSame(30, $homeRes->json('trustSection.custom_fields.title_font_size'));
        $this->assertSame(20, $homeRes->json('trustSection.items.0.custom_fields.title_font_size'));
        $this->assertSame(32, $homeRes->json('processSection.custom_fields.title_font_size'));
        $this->assertSame(18, $homeRes->json('processSection.steps.0.custom_fields.title_font_size'));
        $this->assertSame(18, $homeRes->json('categoriesCtaBanner.custom_fields.title_font_size'));

        // 2. About (/gioi-thieu)
        $aboutRes = $this->getJson('/gioi-thieu');
        $aboutRes->assertStatus(200);
        $this->assertSame(40, $aboutRes->json('heroBanner.custom_fields.title_font_size'));
        $this->assertSame(15, $aboutRes->json('heroBanner.custom_fields.description_font_size'));
        $this->assertSame(34, $aboutRes->json('missionVisionSection.custom_fields.title_font_size'));
        $this->assertSame(26, $aboutRes->json('missionVisionSection.items.0.custom_fields.title_font_size'));
        $this->assertSame(44, $aboutRes->json('statsItems.0.custom_fields.title_font_size'));
        $this->assertSame(22, $aboutRes->json('companionSection.cards.0.custom_fields.title_font_size'));

        // 3. Products (/san-pham)
        $productsRes = $this->getJson('/san-pham');
        $productsRes->assertStatus(200);
        $this->assertSame(32, $productsRes->json('heroBanner.custom_fields.title_font_size'));
        $this->assertSame(15, $productsRes->json('heroBanner.custom_fields.description_font_size'));

        // 4. Documents (/tai-lieu)
        $docsRes = $this->getJson('/tai-lieu');
        $docsRes->assertStatus(200);
        $this->assertSame(30, $docsRes->json('heroBanner.custom_fields.title_font_size'));
        $this->assertSame(28, $docsRes->json('ctaBanner.custom_fields.title_font_size'));

        // 5. Process (/quy-trinh)
        $processRes = $this->getJson('/quy-trinh');
        $processRes->assertStatus(200);
        $this->assertSame(34, $processRes->json('heroBanner.custom_fields.title_font_size'));
    }

    /**
     * (f) Saving valid text_align values (left, center, right, justify) independently for VI & EN + EN form readback.
     */
    public function test_admin_can_save_text_align_independently_for_vi_and_en(): void
    {
        $createRes = $this->actingAs($this->admin, 'admin')->postJson('/admin/sliders/store', [
            'title' => 'Banner Căn Lề Tiếng Việt',
            'status' => Slider::STATUS_ACTIVE,
            'position_display' => 'HOME_SLIDER',
            'position_sort' => 10,
            'custom_fields' => [
                'title_font_size' => 40,
                'text_align' => ' CENTER ',
            ],
        ]);

        $createRes->assertStatus(200);
        $sliderId = $createRes->json('id');
        $this->assertNotNull($sliderId);

        // Save independent EN alignment ('right')
        $updateEnRes = $this->actingAs($this->admin, 'admin')->postJson("/admin/en/sliders/store/{$sliderId}", [
            'id' => $sliderId,
            'title' => 'Banner Alignment English',
            'status' => Slider::STATUS_ACTIVE,
            'position_display' => 'HOME_SLIDER',
            'position_sort' => 10,
            'custom_fields' => [
                'title_font_size' => 36,
                'text_align' => 'right',
            ],
        ]);

        $updateEnRes->assertStatus(200);

        $slider = Slider::with('translations')->findOrFail($sliderId);
        $this->assertSame('center', $slider->translate('vi', false)->custom_fields['text_align']);
        $this->assertSame('right', $slider->translate('en', false)->custom_fields['text_align']);

        // Verify EN form returns EN's own text_align
        $enFormRes = $this->actingAs($this->admin, 'admin')->getJson("/admin/en/sliders/form/{$sliderId}");
        $enFormRes->assertStatus(200);
        $this->assertSame('right', $enFormRes->json('custom_fields.text_align'));

        // Verify 'left' and 'justify' are also accepted
        foreach (['left', 'justify'] as $align) {
            $res = $this->actingAs($this->admin, 'admin')->postJson("/admin/sliders/store/{$sliderId}", [
                'id' => $sliderId,
                'title' => 'Banner Căn Lề Tiếng Việt',
                'status' => Slider::STATUS_ACTIVE,
                'position_display' => 'HOME_SLIDER',
                'position_sort' => 10,
                'custom_fields' => [
                    'text_align' => $align,
                ],
            ]);
            $res->assertStatus(200);
            $this->assertSame($align, $slider->fresh()->translate('vi', false)->custom_fields['text_align']);
            // Existing font size preserved on partial custom_fields update
            $this->assertSame(40, $slider->fresh()->translate('vi', false)->custom_fields['title_font_size']);
        }
    }

    /**
     * (g) Rejecting invalid text_align values (e.g. 'diagonal', 'top') with 422.
     */
    public function test_admin_rejects_invalid_text_align_with_422(): void
    {
        foreach (['diagonal', 'top', 'middle'] as $badAlign) {
            $res = $this->actingAs($this->admin, 'admin')->postJson('/admin/sliders/store', [
                'title' => 'Banner Bad Align',
                'status' => Slider::STATUS_ACTIVE,
                'position_display' => 'HOME_SLIDER',
                'custom_fields' => [
                    'text_align' => $badAlign,
                ],
            ]);

            $res->assertStatus(422);
            $res->assertJsonValidationErrors(['custom_fields.text_align']);
        }
    }

    /**
     * (h) Clearing text_align back to empty/null on EN & VI without VI leaking onto EN + cache flush + preserving unrelated keys.
     */
    public function test_clearing_text_align_reverts_cleanly_per_locale_preserves_other_keys_and_flushes_cache(): void
    {
        $slider = Slider::create([
            'status' => Slider::STATUS_ACTIVE,
            'position_display' => 'BANNER_PRODUCT_HERO',
            'position_sort' => 20,
        ]);

        SliderTranslation::create([
            'slider_id' => $slider->id,
            'locale' => 'vi',
            'title' => 'Sản phẩm VI',
            'custom_fields' => [
                'legacy_badge' => 'OEM',
                'title_font_size' => 34,
                'text_align' => 'center',
            ],
        ]);

        SliderTranslation::create([
            'slider_id' => $slider->id,
            'locale' => 'en',
            'title' => 'Products EN',
            'custom_fields' => [
                'text_align' => 'right',
            ],
        ]);

        Cache::put('products_index_en', ['stale' => true], 3600);
        Cache::put('products_index_vi', ['stale' => true], 3600);

        // Clear text_align on EN
        $clearEnRes = $this->actingAs($this->admin, 'admin')->postJson("/admin/en/sliders/store/{$slider->id}", [
            'id' => $slider->id,
            'title' => 'Products EN',
            'status' => Slider::STATUS_ACTIVE,
            'position_display' => 'BANNER_PRODUCT_HERO',
            'custom_fields' => [
                'title_font_size' => '',
                'subtitle_font_size' => '',
                'description_font_size' => '',
                'text_align' => '',
            ],
        ]);

        $clearEnRes->assertStatus(200);
        $this->assertNull(Cache::get('products_index_en'));
        $this->assertNull(Cache::get('products_index_vi'));

        $slider->refresh();
        $this->assertNull($slider->translate('en', false)->custom_fields);
        $this->assertSame('center', $slider->translate('vi', false)->custom_fields['text_align']);

        // Clear only text_align on VI while preserving title_font_size and legacy_badge
        $clearViAlignRes = $this->actingAs($this->admin, 'admin')->postJson("/admin/sliders/store/{$slider->id}", [
            'id' => $slider->id,
            'title' => 'Sản phẩm VI',
            'status' => Slider::STATUS_ACTIVE,
            'position_display' => 'BANNER_PRODUCT_HERO',
            'custom_fields' => [
                'title_font_size' => 34,
                'subtitle_font_size' => null,
                'description_font_size' => null,
                'text_align' => null,
            ],
        ]);

        $clearViAlignRes->assertStatus(200);
        $viCustom = $slider->fresh()->translate('vi', false)->custom_fields;
        $this->assertSame(['legacy_badge' => 'OEM', 'title_font_size' => 34], $viCustom);
        $this->assertArrayNotHasKey('text_align', $viCustom);
    }

    /**
     * (i) Frontend endpoints deliver custom_fields.text_align across Home, About, Products, Documents, and Process.
     */
    public function test_frontend_pages_deliver_slider_text_align_across_all_banner_positions(): void
    {
        $fixtures = [
            'HOME_SLIDER' => ['title' => 'Hero Home Align', 'custom_fields' => ['title_font_size' => 42, 'text_align' => 'center']],
            'BANNER_HOME_TRUST' => ['title' => 'Trust Align', 'custom_fields' => ['text_align' => 'left']],
            'HOME_TRUST_PILLARS' => ['title' => 'Pillar Align', 'custom_fields' => ['text_align' => 'justify']],
            'BANNER_HOME_PROCESS' => ['title' => 'Process Align', 'custom_fields' => ['text_align' => 'right']],
            'BANNER_ABOUT_HERO' => ['title' => 'About Hero Align', 'custom_fields' => ['text_align' => 'center']],
            'BANNER_PRODUCT_HERO' => ['title' => 'Product Hero Align', 'custom_fields' => ['text_align' => 'right']],
            'BANNER_DOCUMENT_HERO' => ['title' => 'Doc Hero Align', 'custom_fields' => ['text_align' => 'center']],
            'BANNER_DOCUMENT_CTA' => ['title' => 'Doc CTA Align', 'custom_fields' => ['text_align' => 'left']],
            'BANNER_PROCESS_HERO' => ['title' => 'Process Hero Align', 'custom_fields' => ['text_align' => 'justify']],
        ];

        foreach ($fixtures as $position => $spec) {
            $slider = Slider::create([
                'status' => Slider::STATUS_ACTIVE,
                'position_display' => $position,
                'position_sort' => 999,
            ]);

            SliderTranslation::create([
                'slider_id' => $slider->id,
                'locale' => 'vi',
                'title' => $spec['title'],
                'subtitle' => 'Sub ' . $position,
                'description' => 'Desc ' . $position,
                'custom_fields' => $spec['custom_fields'],
            ]);
        }

        Slider::clearSliderCaches();

        $homeRes = $this->getJson('/');
        $homeRes->assertStatus(200);
        $this->assertSame('center', $homeRes->json('sliders.0.custom_fields.text_align'));
        $this->assertSame('left', $homeRes->json('trustSection.custom_fields.text_align'));
        $this->assertSame('justify', $homeRes->json('trustSection.items.0.custom_fields.text_align'));
        $this->assertSame('right', $homeRes->json('processSection.custom_fields.text_align'));

        $aboutRes = $this->getJson('/gioi-thieu');
        $aboutRes->assertStatus(200);
        $this->assertSame('center', $aboutRes->json('heroBanner.custom_fields.text_align'));

        $productsRes = $this->getJson('/san-pham');
        $productsRes->assertStatus(200);
        $this->assertSame('right', $productsRes->json('heroBanner.custom_fields.text_align'));

        $docsRes = $this->getJson('/tai-lieu');
        $docsRes->assertStatus(200);
        $this->assertSame('center', $docsRes->json('heroBanner.custom_fields.text_align'));
        $this->assertSame('left', $docsRes->json('ctaBanner.custom_fields.text_align'));

        $processRes = $this->getJson('/quy-trinh');
        $processRes->assertStatus(200);
        $this->assertSame('justify', $processRes->json('heroBanner.custom_fields.text_align'));
    }
}
