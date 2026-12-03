<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ThanhKhangContentUpdateMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_content_update_migrations_cleanly_overwrite_legacy_vps_data_and_are_idempotent(): void
    {
        $now = now();

        // Reset in-memory SQLite tables populated by RefreshDatabase so we can
        // simulate the exact pre-migration live VPS state and verify overwrite + idempotency.
        foreach ([
            'policy_translations',
            'policies',
            'slider_translations',
            'sliders',
            'product_ref_categories',
            'related_products',
            'product_translations',
            'products',
            'product_category_translations',
            'product_categories',
            'post_ref_categories',
            'post_translations',
            'posts',
            'settings',
        ] as $table) {
            DB::table($table)->delete();
        }

        // -----------------------------------------------------------------
        // 1. Seed legacy VPS-like records (policies, settings, sliders, products, categories, posts)
        // -----------------------------------------------------------------
        $legacyPolicies = [
            ['pos' => 1, 'vi_slug' => 'chinh-sach-ban-hang', 'vi_title' => 'Chính sách bán hàng', 'en_slug' => 'sales-policy', 'en_title' => 'Sales Policy'],
            ['pos' => 2, 'vi_slug' => 'chinh-sach-thanh-toan', 'vi_title' => 'Chính sách thanh toán', 'en_slug' => 'payment-policy', 'en_title' => 'Payment Policy'],
            ['pos' => 3, 'vi_slug' => 'chinh-sach-van-chuyen', 'vi_title' => 'Chính sách vận chuyển', 'en_slug' => 'shipping-policy', 'en_title' => 'Shipping Policy'],
            ['pos' => 4, 'vi_slug' => 'chinh-sach-doi-tra', 'vi_title' => 'Chính sách đổi trả hàng', 'en_slug' => 'return-refund-policy', 'en_title' => 'Return & Exchange Policy'],
            ['pos' => 5, 'vi_slug' => 'chinh-sach-bao-hanh', 'vi_title' => 'Chính sách bảo hành', 'en_slug' => 'warranty-policy', 'en_title' => 'Warranty Policy'],
            ['pos' => 6, 'vi_slug' => 'chinh-sach-bao-mat', 'vi_title' => 'Chính sách bảo mật thông tin', 'en_slug' => 'privacy-policy', 'en_title' => 'Privacy Policy'],
        ];

        $originalPolicyIds = [];
        foreach ($legacyPolicies as $lp) {
            $pid = DB::table('policies')->insertGetId([
                'status' => 'ACTIVE',
                'position' => $lp['pos'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $originalPolicyIds[$lp['vi_slug']] = $pid;

            DB::table('policy_translations')->insert([
                [
                    'policy_id' => $pid,
                    'locale' => 'vi',
                    'title' => $lp['vi_title'],
                    'slug' => $lp['vi_slug'],
                    'seo_slug' => $lp['vi_slug'],
                    'content' => '<p>Nội dung cũ Thành Khang Tecsat https://zalo.me/0967732665</p>',
                ],
                [
                    'policy_id' => $pid,
                    'locale' => 'en',
                    'title' => $lp['en_title'],
                    'slug' => $lp['en_slug'],
                    'seo_slug' => $lp['en_slug'],
                    'content' => '<p>Legacy content Thanh Khang Tecsat https://zalo.me/0967732665</p>',
                ],
            ]);
        }

        // Legacy settings (mixed Zalo, 9-digit tax code, Universal Chains brand, China origin)
        $legacySettings = [
            'general_zalo' => 'https://zalo.me/42371340851284318',
            'zalo' => 'https://zalo.me/0967732665',
            'social_zalo' => 'https://zalo.me/0967732665',
            'general_facebook' => 'https://www.facebook.com/thanhkhangtecsat',
            'tax_code' => '107621881',
            'general_tax_code' => '107621881',
            'product_detail_brand' => 'Universal Chains',
            'product_detail_brand_en' => 'Universal Chains',
            'product_detail_origin' => 'Trung Quốc',
            'product_detail_origin_en' => 'China',
        ];
        foreach ($legacySettings as $name => $val) {
            DB::table('settings')->updateOrInsert(
                ['group' => 'general', 'name' => $name],
                ['val' => $val, 'created_at' => $now, 'updated_at' => $now]
            );
        }

        // Legacy Sliders: BANNER_GLOBAL_CTA, HOME_SLIDER, HOME_ABOUT_GALLERY
        $ctaSliderId = DB::table('sliders')->insertGetId([
            'status' => 'ACTIVE',
            'position_display' => 'BANNER_GLOBAL_CTA',
            'position_sort' => 10,
            'is_video' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('slider_translations')->insert([
            [
                'slider_id' => $ctaSliderId,
                'locale' => 'vi',
                'title' => 'CẦN TƯ VẤN HOẶC BÁO GIÁ NHANH ?',
                'secondary_cta_text' => 'Liên hệ qua Zalo',
                'secondary_cta_link' => 'https://zalo.me/0967732665',
            ],
            [
                'slider_id' => $ctaSliderId,
                'locale' => 'en',
                'title' => 'NEED CONSULTATION OR A QUICK QUOTE?',
                'secondary_cta_text' => 'Contact via Zalo',
                'secondary_cta_link' => 'https://zalo.me/0967732665',
            ],
        ]);

        $homeSliderId = DB::table('sliders')->insertGetId([
            'status' => 'ACTIVE',
            'position_display' => 'HOME_SLIDER',
            'position_sort' => 10,
            'is_video' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('slider_translations')->insert([
            [
                'slider_id' => $homeSliderId,
                'locale' => 'vi',
                'title' => 'XÍCH TẢI CÔNG NGHIỆP UNIVERSAL CHAINS',
                'image' => json_encode(['alt' => 'Xích tải công nghiệp Universal Chains - Thành Khang', 'path' => '/assets/images/homepage/hero-banner-1.png'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'image_mobile' => json_encode(['alt' => 'Xích tải công nghiệp Universal Chains - Thành Khang Tecsat', 'path' => '/assets/images/homepage/hero-banner-1.png'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ],
            [
                'slider_id' => $homeSliderId,
                'locale' => 'en',
                'title' => 'UNIVERSAL CHAINS INDUSTRIAL CONVEYOR CHAINS',
                'image' => json_encode(['alt' => 'Universal Chains and Conveyor Systems - Thanh Khang', 'path' => '/assets/images/homepage/hero-banner-1.png'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'image_mobile' => json_encode(['alt' => 'Universal Chains and Conveyor Systems - Thanh Khang Tecsat', 'path' => '/assets/images/homepage/hero-banner-1.png'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ],
        ]);

        $aboutSliderId = DB::table('sliders')->insertGetId([
            'status' => 'ACTIVE',
            'position_display' => 'HOME_ABOUT_GALLERY',
            'position_sort' => 20,
            'is_video' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('slider_translations')->insert([
            [
                'slider_id' => $aboutSliderId,
                'locale' => 'vi',
                'title' => 'Xích tải công nghiệp chính hãng Universal Chains',
                'image' => json_encode(['alt' => 'Xích tải công nghiệp chính hãng Universal Chains', 'path' => '/assets/images/homepage/about-chain-2.png'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'image_mobile' => json_encode(['alt' => 'Xích tải công nghiệp chính hãng Universal Chains', 'path' => '/assets/images/homepage/about-chain-2.png'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ],
            [
                'slider_id' => $aboutSliderId,
                'locale' => 'en',
                'title' => 'Genuine Universal Chains industrial conveyor chains',
                'image' => null,
                'image_mobile' => null,
            ],
        ]);

        // Legacy Products (chain product with Universal + handrail product with null material)
        $chainProductId = DB::table('products')->insertGetId([
            'sku' => 'RL133',
            'material' => 'Thép hợp kim / Thép carbon nhiệt luyện (Universal Chains)',
            'pdp_metadata' => json_encode([
                'feature2_title' => 'Tiêu chuẩn & Bảo trì',
                'feature2_desc' => 'Dòng xích thang cuốn của Universal Chains được thiết kế theo tiêu chuẩn JB/T8545.',
            ], JSON_UNESCAPED_UNICODE),
            'status' => 'ACTIVE',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('product_translations')->insert([
            [
                'product_id' => $chainProductId,
                'locale' => 'vi',
                'title' => 'Xích băng tải hành khách RL133',
                'slug' => 'xich-bang-tai-hanh-khach-rl133',
                'seo_slug' => 'xich-bang-tai-hanh-khach-rl133',
                'description' => 'Mô tả RL133',
                'content' => '<p>Dòng xích thang cuốn của Universal Chains được thiết kế theo tiêu chuẩn JB/T8545.</p>',
            ],
            [
                'product_id' => $chainProductId,
                'locale' => 'en',
                'title' => 'Moving Walkway Passenger Chain RL133',
                'slug' => 'moving-walkway-passenger-chain-rl133',
                'seo_slug' => 'moving-walkway-passenger-chain-rl133',
                'description' => 'Moving Walkway Passenger Chain RL133 (RL133) - Universal Chains industrial component distributed by Thanh Khang.',
                'content' => '<p>Standard JB/T8545 passenger chain.</p>',
            ],
        ]);

        $handrailProductId = DB::table('products')->insertGetId([
            'sku' => 'SBR',
            'material' => null,
            'status' => 'ACTIVE',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // Legacy Category (EN escalator-spare-parts with Universal + Vietnamese seo_meta_description)
        $catId = DB::table('product_categories')->insertGetId([
            'parent_id' => 0,
            'position' => 1,
            'status' => 'ACTIVE',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('product_category_translations')->insert([
            [
                'product_category_id' => $catId,
                'locale' => 'en',
                'title' => 'Escalator Spare Parts',
                'slug' => 'escalator-spare-parts',
                'seo_slug' => 'escalator-spare-parts',
                'description' => 'Complete inventory of escalator step chains, passenger conveyor chains, main drive chains, and handrail drive chains from Universal Chains.',
                'seo_meta_description' => 'Tổng kho xích bậc thang cuốn, xích băng tải hành khách, xích dẫn động và xích tay vịn chính hãng Universal Chains.',
            ],
        ]);

        // Legacy Posts (POST with missing-space typo + DOCUMENT #10 with Universal Chain in all 7 columns)
        $articleId = DB::table('posts')->insertGetId([
            'type' => 'POST',
            'status' => 'ACTIVE',
            'position' => 3,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('post_translations')->insert([
            [
                'post_id' => $articleId,
                'locale' => 'vi',
                'title' => 'Ứng dụng xích tải công nghiệp',
                'slug' => 'ung-dung-xich-tai-cong-nghiep',
                'seo_slug' => 'ung-dung-xich-tai-cong-nghiep',
                'content' => '<p>Đội ngũ kỹ sư Thành Khang Tecsat đề xuất mã xíchUniversal Chains chuẩn ISO/DIN/ANSI.</p>',
            ],
            [
                'post_id' => $articleId,
                'locale' => 'en',
                'title' => 'Industrial Conveyor Chain Applications',
                'slug' => 'industrial-conveyor-chain-applications',
                'seo_slug' => 'industrial-conveyor-chain-applications',
                'content' => '<p>Our team recommends ISO/DIN/ANSI certified Universal Chains tailored to your facility.</p>',
            ],
        ]);

        $docId = DB::table('posts')->insertGetId([
            'type' => 'DOCUMENT',
            'status' => 'ACTIVE',
            'position' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('post_translations')->insert([
            [
                'post_id' => $docId,
                'locale' => 'vi',
                'title' => 'Catalogue tổng hợp Xích thang cuốn Universal Chain (Bậc thang thương mại & công cộng)',
                'slug' => 'catalogue-tong-hop-xich-thang-cuon-universal-chain-bac-thang-thuong-mai-cong-cong',
                'seo_slug' => 'catalogue-tong-hop-xich-thang-cuon-universal-chain-bac-thang-thuong-mai-cong-cong',
                'description' => 'Tổng hợp thông số tải trọng, bước xích và bản vẽ kỹ thuật xích thang cuốn Universal Chain.',
                'content' => '<p>Tổng hợp thông số tải trọng, bước xích và bản vẽ kỹ thuật xích thang cuốn Universal Chain.</p>',
                'seo_meta_title' => 'Catalogue tổng hợp Xích thang cuốn Universal Chain (Bậc thang thương mại & công cộng)',
                'seo_meta_description' => 'Tổng hợp thông số tải trọng, bước xích và bản vẽ kỹ thuật xích thang cuốn Universal Chain.',
            ],
            [
                'post_id' => $docId,
                'locale' => 'en',
                'title' => 'Universal Chain Escalator Step Chain General Catalogue (Commercial & Public Duty)',
                'slug' => 'universal-chain-escalator-step-chain-general-catalogue-commercial-public-duty',
                'seo_slug' => 'universal-chain-escalator-step-chain-general-catalogue-commercial-public-duty',
                'description' => 'Technical specifications, breaking loads, and engineering drawings for Universal Chain escalator step chains.',
                'content' => '<p>Technical specifications, breaking loads, and engineering drawings for Universal Chain escalator step chains.</p>',
                'seo_meta_title' => 'Universal Chain Escalator Step Chain General Catalogue (Commercial & Public Duty)',
                'seo_meta_description' => 'Technical specifications, breaking loads, and engineering drawings for Universal Chain escalator step chains.',
            ],
        ]);

        // -----------------------------------------------------------------
        // 2. Execute BOTH migrations twice to guarantee full idempotency
        // -----------------------------------------------------------------
        $policyMigration = require base_path('database/migrations/2026_12_03_000001_update_thanhkhang_policies_from_brief.php');
        $contentMigration = require base_path('database/migrations/2026_12_03_000002_sync_zalo_oa_tax_code_and_remove_universal_brand.php');

        $policyMigration->up();
        $contentMigration->up();

        // Second run (idempotency check)
        $policyMigration->up();
        $contentMigration->up();

        // -----------------------------------------------------------------
        // 3. Assert Policies (migration 2026_12_03_000001)
        // -----------------------------------------------------------------
        $this->assertSame(6, DB::table('policies')->count());
        $this->assertSame(12, DB::table('policy_translations')->count());

        $orderedViSlugs = DB::table('policies')
            ->join('policy_translations', function ($j) {
                $j->on('policies.id', '=', 'policy_translations.policy_id')
                    ->where('policy_translations.locale', '=', 'vi');
            })
            ->orderBy('policies.position')
            ->pluck('policy_translations.slug', 'policies.position')
            ->all();

        $this->assertSame([
            1 => 'chinh-sach-ban-hang',
            2 => 'chinh-sach-bao-hanh',
            3 => 'chinh-sach-thanh-toan',
            4 => 'chinh-sach-van-chuyen',
            5 => 'chinh-sach-doi-tra',
            6 => 'chinh-sach-bao-mat',
        ], $orderedViSlugs);

        // Existing policy IDs were preserved (matched by slug, not duplicated)
        $warrantyId = DB::table('policy_translations')
            ->where('locale', 'vi')
            ->where('slug', 'chinh-sach-bao-hanh')
            ->value('policy_id');
        $this->assertSame($originalPolicyIds['chinh-sach-bao-hanh'], $warrantyId);

        $shippingContent = (string) DB::table('policy_translations')
            ->where('locale', 'vi')
            ->where('slug', 'chinh-sach-van-chuyen')
            ->value('content');
        $this->assertStringContainsString('<table', $shippingContent);

        // -----------------------------------------------------------------
        // 4. Assert Settings: Zalo OA, Tax Code, Brand & Origin (migration 2026_12_03_000002)
        // -----------------------------------------------------------------
        $settingsMap = DB::table('settings')
            ->where('group', 'general')
            ->pluck('val', 'name')
            ->all();

        $this->assertSame('https://zalo.me/42371340851284318', $settingsMap['general_zalo']);
        $this->assertSame('https://zalo.me/42371340851284318', $settingsMap['zalo']);
        $this->assertSame('https://zalo.me/42371340851284318', $settingsMap['social_zalo']);
        // Social/external URLs must NEVER be altered by text cleanup
        $this->assertSame('https://www.facebook.com/thanhkhangtecsat', $settingsMap['general_facebook']);
        $this->assertSame('0107621881', $settingsMap['tax_code']);
        $this->assertSame('0107621881', $settingsMap['general_tax_code']);
        $this->assertSame('Hàng nhập khẩu chính hãng', $settingsMap['product_detail_brand']);
        $this->assertSame('Genuine Imported Products', $settingsMap['product_detail_brand_en']);
        $this->assertSame('Hàng nhập khẩu chính hãng', $settingsMap['product_detail_origin']);
        $this->assertSame('Genuine Imported', $settingsMap['product_detail_origin_en']);

        // -----------------------------------------------------------------
        // 5. Assert Sliders (BANNER_GLOBAL_CTA + HOME_SLIDER + HOME_ABOUT_GALLERY)
        // -----------------------------------------------------------------
        $ctaLinks = DB::table('slider_translations')
            ->where('slider_id', $ctaSliderId)
            ->pluck('secondary_cta_link', 'locale')
            ->all();
        $this->assertSame('https://zalo.me/42371340851284318', $ctaLinks['vi']);
        $this->assertSame('https://zalo.me/42371340851284318', $ctaLinks['en']);

        $homeSliderVi = DB::table('slider_translations')
            ->where('slider_id', $homeSliderId)
            ->where('locale', 'vi')
            ->first();
        $this->assertSame('XÍCH TẢI CÔNG NGHIỆP NHẬP KHẨU CHÍNH HÃNG', $homeSliderVi->title);
        $this->assertStringNotContainsStringIgnoringCase('universal', (string) $homeSliderVi->image_mobile);
        $this->assertStringNotContainsStringIgnoringCase('tecsat', (string) $homeSliderVi->image_mobile);

        // -----------------------------------------------------------------
        // 6. Assert Products & Product Translations
        // -----------------------------------------------------------------
        $updatedChain = DB::table('products')->where('id', $chainProductId)->first();
        $this->assertSame('Thép hợp kim / Thép carbon nhiệt luyện (Hàng nhập khẩu chính hãng)', $updatedChain->material);
        $decodedMeta = json_decode((string) $updatedChain->pdp_metadata, true);
        $this->assertIsArray($decodedMeta);
        $this->assertStringContainsString('JB/T8545', $decodedMeta['feature2_desc']);
        $this->assertStringNotContainsStringIgnoringCase('universal', $decodedMeta['feature2_desc']);

        // Handrail product material remains null
        $this->assertNull(DB::table('products')->where('id', $handrailProductId)->value('material'));

        $chainEn = DB::table('product_translations')
            ->where('product_id', $chainProductId)
            ->where('locale', 'en')
            ->first();
        $this->assertSame(
            'Moving Walkway Passenger Chain RL133 (RL133) - Genuine imported industrial component distributed by Thanh Khang.',
            $chainEn->description
        );

        // -----------------------------------------------------------------
        // 7. Assert Category & Posts (including Document #10 slug/seo_slug rewrite)
        // -----------------------------------------------------------------
        $catEn = DB::table('product_category_translations')
            ->where('product_category_id', $catId)
            ->where('locale', 'en')
            ->first();
        $this->assertSame(
            'Complete inventory of genuine imported escalator step chains, passenger conveyor chains, main drive chains, and handrail drive chains.',
            $catEn->description
        );
        $this->assertSame($catEn->description, $catEn->seo_meta_description);

        $docVi = DB::table('post_translations')->where('post_id', $docId)->where('locale', 'vi')->first();
        $this->assertSame(
            'Catalogue tổng hợp Xích thang cuốn nhập khẩu chính hãng (Bậc thang thương mại & công cộng)',
            $docVi->title
        );
        $this->assertSame(
            'catalogue-tong-hop-xich-thang-cuon-nhap-khau-chinh-hang-bac-thang-thuong-mai-cong-cong',
            $docVi->slug
        );
        $this->assertSame($docVi->slug, $docVi->seo_slug);

        $docEn = DB::table('post_translations')->where('post_id', $docId)->where('locale', 'en')->first();
        $this->assertSame(
            'Genuine Imported Escalator Step Chain General Catalogue (Commercial & Public Duty)',
            $docEn->title
        );
        $this->assertSame(
            'genuine-imported-escalator-step-chain-general-catalogue-commercial-public-duty',
            $docEn->slug
        );
        $this->assertSame($docEn->slug, $docEn->seo_slug);

        $articleVi = DB::table('post_translations')->where('post_id', $articleId)->where('locale', 'vi')->first();
        $this->assertStringContainsString('mã xích nhập khẩu chính hãng', (string) $articleVi->content);

        // -----------------------------------------------------------------
        // 8. Global zero-residue sweep across all affected tables
        // -----------------------------------------------------------------
        $tablesToSweep = [
            'settings' => ['val'],
            'policy_translations' => ['title', 'slug', 'content', 'seo_meta_title', 'seo_slug', 'seo_meta_description'],
            'slider_translations' => ['title', 'subtitle', 'description', 'secondary_cta_link', 'image', 'image_mobile'],
            'products' => ['material', 'pdp_metadata'],
            'product_translations' => ['title', 'description', 'content'],
            'product_category_translations' => ['title', 'description', 'seo_meta_description'],
            'post_translations' => ['title', 'slug', 'description', 'content', 'seo_meta_title', 'seo_slug', 'seo_meta_description'],
        ];

        $forbiddenPatterns = ['universal', 'tecsat', 'zalo.me/0967732665', 'Trung Quốc'];
        foreach ($tablesToSweep as $table => $cols) {
            $selectCols = $table === 'settings' ? array_merge(['name'], $cols) : $cols;
            foreach (DB::table($table)->get($selectCols) as $row) {
                $isUrlSetting = $table === 'settings' && (bool) preg_match(
                    '/(facebook|youtube|tiktok|linkedin|instagram|zalo|map|url|link|email)/i',
                    (string) ($row->name ?? '')
                );
                foreach ($cols as $col) {
                    $val = (string) ($row->{$col} ?? '');
                    foreach ($forbiddenPatterns as $pattern) {
                        if ($isUrlSetting && $pattern === 'tecsat') {
                            continue;
                        }
                        $this->assertStringNotContainsStringIgnoringCase(
                            $pattern,
                            $val,
                            "Unexpected residual '{$pattern}' in {$table}.{$col}: {$val}"
                        );
                    }
                }
            }
        }
    }
}
