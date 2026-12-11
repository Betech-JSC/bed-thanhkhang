<?php

namespace Tests\Feature;

use App\Models\Product\Product;
use App\Models\Product\ProductCategory;
use App\Services\ProductSearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        DB::table('product_ref_categories')->delete();
        DB::table('product_translations')->delete();
        DB::table('products')->delete();
        DB::table('product_category_translations')->delete();
        DB::table('product_categories')->delete();
        $this->seedSearchCatalog();
    }

    protected function seedSearchCatalog(): void
    {
        $now = now();

        // --- Root L0 Categories ---
        $rootEscalatorId = $this->createCategory(0, 1, [
            'vi' => ['title' => 'Linh kiện thang cuốn', 'slug' => 'linh-kien-thang-cuon', 'desc' => 'Xích bậc thang cuốn và xích truyền động thang cuốn chính hãng.'],
            'en' => ['title' => 'Escalator Spare Parts', 'slug' => 'escalator-spare-parts', 'desc' => 'Genuine escalator step chains and drive chains.'],
        ], $now);

        $rootParkingId = $this->createCategory(0, 2, [
            'vi' => ['title' => 'Linh kiện bãi đỗ xe thông minh', 'slug' => 'linh-kien-thang-nang-o-to', 'desc' => 'Xích bãi đỗ xe lập thể và tuần hoàn đứng chịu tải trọng lớn.'],
            'en' => ['title' => 'Smart Parking System Components', 'slug' => 'car-parking-lift-components', 'desc' => 'Heavy-duty chains for automated car parking lifts.'],
        ], $now);

        $rootBaggageId = $this->createCategory(0, 3, [
            'vi' => ['title' => 'Linh kiện băng tải hành lý', 'slug' => 'he-thong-bang-tai-hanh-ly', 'desc' => 'Xích con lăn cạnh và xích con lăn trên chuyên dụng cho băng tải hành lý sân bay và kho vận logistics.'],
            'en' => ['title' => 'Baggage Conveyor Components', 'slug' => 'baggage-conveyor-systems', 'desc' => 'Side roller and top roller conveyor chains engineered for airport baggage handling and logistics systems.'],
        ], $now);

        $rootPackagingId = $this->createCategory(0, 4, [
            'vi' => ['title' => 'Linh kiện dây chuyền đóng gói', 'slug' => 'linh-kien-day-chuyen-dong-goi', 'desc' => 'Xích chốt rỗng, xích con lăn trên cho dây chuyền đóng gói và băng tải nhẹ.'],
            'en' => ['title' => 'Packaging Line Components', 'slug' => 'packaging-line-components', 'desc' => 'Hollow pin chains and top roller chains for packaging lines and light conveyors.'],
        ], $now);

        // --- Mid L1 Categories ---
        $l1EscalatorChains = $this->createCategory($rootEscalatorId, 1, [
            'vi' => ['title' => 'Xích thang cuốn', 'slug' => 'xich-thang-cuon', 'desc' => 'Các dòng xích tải bậc và xích truyền động thang cuốn.'],
            'en' => ['title' => 'Escalator Chains', 'slug' => 'escalator-chains', 'desc' => 'Escalator step and drive chains.'],
        ], $now);

        $l1Parking = $this->createCategory($rootParkingId, 1, [
            'vi' => ['title' => 'Xích bãi đỗ xe', 'slug' => 'xich-bai-do-xe', 'desc' => 'Xích bãi đỗ xe lập thể.'],
            'en' => ['title' => 'Car Parking Lift Chains', 'slug' => 'car-parking-lift-chains', 'desc' => 'Parking lift chains.'],
        ], $now);

        $l1Logistics = $this->createCategory($rootBaggageId, 1, [
            'vi' => ['title' => 'Xích băng tải hành lý/logistics', 'slug' => 'xich-bang-tai-hanh-ly-logistics', 'desc' => 'Xích con lăn cạnh và xích con lăn trên cho hệ thống băng tải hành lý và logistics.'],
            'en' => ['title' => 'Baggage & Logistics Conveyor Chains', 'slug' => 'baggage-logistics-conveyor-chains', 'desc' => 'Conveyor chains for baggage handling and logistics.'],
        ], $now);

        $l1Packaging = $this->createCategory($rootPackagingId, 1, [
            'vi' => ['title' => 'Xích dây chuyền đóng gói', 'slug' => 'xich-day-chuyen-dong-goi', 'desc' => 'Xích cho máy đóng gói và băng tải định hình.'],
            'en' => ['title' => 'Packaging Line Chains', 'slug' => 'packaging-line-chains', 'desc' => 'Chains for packaging machinery.'],
        ], $now);

        // --- Leaf L2 Categories (generic titles WITHOUT "dây chuyền đóng gói" or "logistics") ---
        $l2StepChain = $this->createCategory($l1EscalatorChains, 1, [
            'vi' => ['title' => 'Xích tải bậc thang cuốn', 'slug' => 'xich-tai-bac-thang-cuon', 'desc' => 'Xích tải bậc thang cuốn'],
            'en' => ['title' => 'Escalator Step Chains', 'slug' => 'escalator-step-chains', 'desc' => 'Escalator Step Chains'],
        ], $now);

        $l2DriveChain = $this->createCategory($l1EscalatorChains, 2, [
            'vi' => ['title' => 'Xích truyền động thang cuốn', 'slug' => 'xich-dan-dong-chinh', 'desc' => 'Xích truyền động thang cuốn'],
            'en' => ['title' => 'Escalator Drive Chains', 'slug' => 'escalator-drive-chains', 'desc' => 'Escalator Drive Chains'],
        ], $now);

        $l2ParkingMulti = $this->createCategory($l1Parking, 1, [
            'vi' => ['title' => 'Xích bãi đỗ xe lập thể', 'slug' => 'xich-bai-do-xe-lap-the', 'desc' => 'Xích bãi đỗ xe lập thể'],
            'en' => ['title' => 'Multi-Level Parking Chains', 'slug' => 'multi-level-parking-chains', 'desc' => 'Multi-Level Parking Chains'],
        ], $now);

        $l2SideRoller = $this->createCategory($l1Logistics, 1, [
            'vi' => ['title' => 'Xích con lăn cạnh', 'slug' => 'xich-con-lan-canh', 'desc' => 'Xích con lăn cạnh'],
            'en' => ['title' => 'Side Roller Conveyor Chains', 'slug' => 'side-roller-conveyor-chains', 'desc' => 'Side Roller Conveyor Chains'],
        ], $now);

        $l2HollowPin = $this->createCategory($l1Packaging, 1, [
            'vi' => ['title' => 'Xích chốt rỗng', 'slug' => 'xich-chot-rong-dong-goi', 'desc' => 'Xích chốt rỗng'],
            'en' => ['title' => 'Hollow Pin Chains', 'slug' => 'hollow-pin-chains', 'desc' => 'Hollow Pin Chains'],
        ], $now);

        // --- Products (attached ONLY to leaf L2 categories, matching production convention) ---
        $this->createProduct([
            'sku' => 'TL133',
            'position' => 1,
            'is_featured' => 1,
            'material' => 'Thép hợp kim cường độ cao',
            'categories' => [$l2StepChain],
            'vi' => [
                'title' => 'Xích tải bậc thang cuốn TL133',
                'slug' => 'xich-bac-thang-cuon-thuong-mai-tl133',
                'description' => 'TL133 có bước xích 133.33 mm, con lăn Ø70 mm, chốt Ø14.63 mm và lực kéo đứt tối thiểu 180 kN.',
                'content' => '<p>Thiết kế theo tiêu chuẩn JB/T8545 cho thang cuốn tại nhà ga, sân bay, trung tâm thương mại.</p>',
            ],
            'en' => [
                'title' => 'Escalator Step Chain TL133',
                'slug' => 'commercial-escalator-step-chain-tl133',
                'description' => 'Escalator Step Chain TL133 - Genuine imported component.',
                'content' => '<p>Standard JB/T8545 step chain.</p>',
            ],
            'specifications' => [
                ['label' => 'Mã sản phẩm', 'value' => 'TL133'],
                ['label' => 'Bước xích P (mm)', 'value' => '133.33'],
                ['label' => 'Đường kính con lăn d1* (mm)', 'value' => '70'],
                ['label' => 'Đường kính chốt d2 max (mm)', 'value' => '14.63'],
                ['label' => 'Lực kéo đứt tối thiểu Q min (kN)', 'value' => '180'],
            ],
        ], $now);

        // Control product with 170, 270, 700, 70.5 — MUST NOT match pure numeric query "70" or "Ø70"
        $this->createProduct([
            'sku' => 'TL135H-CTRL',
            'position' => 2,
            'is_featured' => 0,
            'categories' => [$l2StepChain],
            'vi' => [
                'title' => 'Xích tải bậc thang cuốn TL135H-CTRL',
                'slug' => 'xich-tai-bac-thang-cuon-tl135h-ctrl',
                'description' => 'Bước xích 135.47 mm, con lăn Ø70.5 mm, lực kéo đứt 170 kN, chiều dài 270 mm, tải trọng 700 kg.',
                'content' => '<p>Sản phẩm đối chứng kiểm tra biên số nguyên.</p>',
            ],
            'en' => [
                'title' => 'Escalator Step Chain TL135H-CTRL',
                'slug' => 'escalator-step-chain-tl135h-ctrl',
                'description' => 'Boundary test product.',
                'content' => '<p>Boundary test product.</p>',
            ],
            'specifications' => [
                ['label' => 'Mã sản phẩm', 'value' => 'TL135H-CTRL'],
                ['label' => 'Bước xích P (mm)', 'value' => '135.47'],
                ['label' => 'Đường kính con lăn d1* (mm)', 'value' => '70.5'],
                ['label' => 'Lực kéo đứt tối thiểu Q min (kN)', 'value' => '170'],
            ],
        ], $now);

        // 20A Drive Chains
        $this->createProduct([
            'sku' => '20A-2F',
            'position' => 3,
            'is_featured' => 0,
            'categories' => [$l2DriveChain],
            'vi' => [
                'title' => 'Xích truyền động thang cuốn 20A-2F',
                'slug' => 'xich-dan-dong-chinh-20a-2f',
                'description' => '20A-2F bước xích 31.75 mm, lực kéo đứt tối thiểu 173.5 kN.',
                'content' => '<p>Xích con lăn hai hàng.</p>',
            ],
            'en' => [
                'title' => 'Escalator Drive Chain 20A-2F',
                'slug' => 'escalator-main-drive-chain-20a-2f',
                'description' => 'Escalator Drive Chain 20A-2F.',
                'content' => '<p>Duplex roller chain.</p>',
            ],
            'specifications' => [
                ['label' => 'Mã sản phẩm', 'value' => '20A-2F'],
                ['label' => 'Bước xích P (mm)', 'value' => '31.75'],
                ['label' => 'Lực kéo đứt tối thiểu Q min (kN)', 'value' => '173.5'],
            ],
        ], $now);

        $this->createProduct([
            'sku' => '20AFT-2',
            'position' => 4,
            'is_featured' => 0,
            'categories' => [$l2DriveChain],
            'vi' => [
                'title' => 'Xích truyền động thang cuốn 20AFT-2',
                'slug' => 'xich-dan-dong-chinh-20aft-2',
                'description' => '20AFT-2 bước xích 31.75 mm, lực kéo đứt 211.68 kN.',
                'content' => '<p>Xích chịu lực tăng cường.</p>',
            ],
            'en' => [
                'title' => 'Escalator Drive Chain 20AFT-2',
                'slug' => 'escalator-main-drive-chain-20aft-2',
                'description' => 'Escalator Drive Chain 20AFT-2.',
                'content' => '<p>Reinforced drive chain.</p>',
            ],
            'specifications' => [
                ['label' => 'Mã sản phẩm', 'value' => '20AFT-2'],
                ['label' => 'Bước xích P (mm)', 'value' => '31.75'],
            ],
        ], $now);

        // Control product 120A — MUST NOT match "20A"
        $this->createProduct([
            'sku' => '120A-1',
            'position' => 5,
            'is_featured' => 0,
            'categories' => [$l2DriveChain],
            'vi' => [
                'title' => 'Xích truyền động hạng nặng 120A-1',
                'slug' => 'xich-truyen-dong-120a-1',
                'description' => 'Xích hạng nặng 120A-1.',
                'content' => '<p>Heavy duty 120A-1.</p>',
            ],
            'en' => [
                'title' => 'Heavy Drive Chain 120A-1',
                'slug' => 'heavy-drive-chain-120a-1',
                'description' => 'Heavy Drive Chain 120A-1.',
                'content' => '<p>Heavy duty 120A-1.</p>',
            ],
            'specifications' => [
                ['label' => 'Mã sản phẩm', 'value' => '120A-1'],
            ],
        ], $now);

        // Parking chain LT40-1 (with hyphen & 12.70 decimal)
        $this->createProduct([
            'sku' => 'LT40-1',
            'position' => 6,
            'is_featured' => 1,
            'categories' => [$l2ParkingMulti],
            'vi' => [
                'title' => 'Xích bãi đỗ xe lập thể LT40-1',
                'slug' => 'xich-bai-do-xe-lap-the-lt40-1',
                'description' => 'LT40-1 bước xích 12.70 mm, cỡ bu lông M10, lực kéo đứt tối thiểu 16 kN.',
                'content' => '<p>Dùng cho hệ thống nâng hạ và bãi đỗ xe tuần hoàn đứng.</p>',
            ],
            'en' => [
                'title' => 'Multi-Level Car Parking Chain LT40-1',
                'slug' => 'multi-level-car-parking-chain-lt40-1',
                'description' => 'Multi-Level Car Parking Chain LT40-1.',
                'content' => '<p>Multi-level car parking chain.</p>',
            ],
            'specifications' => [
                ['label' => 'Mã sản phẩm', 'value' => 'LT40-1'],
                ['label' => 'Bước xích P (mm)', 'value' => '12.7'],
                ['label' => 'Lực kéo đứt tối thiểu Q min (kN)', 'value' => '16'],
            ],
        ], $now);

        // Logistics Side Roller 40-SR (NO mention of "logistics" in title/desc/content/leaf cat — only in L1/L0 ancestor!)
        $this->createProduct([
            'sku' => '40-SR',
            'position' => 7,
            'is_featured' => 1,
            'categories' => [$l2SideRoller],
            'vi' => [
                'title' => 'Xích con lăn cạnh 40-SR',
                'slug' => 'xich-con-lan-canh-40-sr',
                'description' => '40SR là Xích con lăn cạnh, bước xích 12.7 mm, con lăn ngoài 15.88 mm.',
                'content' => '<p>Dùng trong các băng tải đường cong cần dẫn hướng bằng ray.</p>',
            ],
            'en' => [
                'title' => 'Side Roller Conveyor Chain 40-SR',
                'slug' => 'side-roller-conveyor-chain-40-sr',
                'description' => 'Side Roller Conveyor Chain 40-SR.',
                'content' => '<p>Curved conveyor chain.</p>',
            ],
            'specifications' => [
                ['label' => 'Mã sản phẩm', 'value' => '40-SR'],
                ['label' => 'Bước xích P (mm)', 'value' => '12.7'],
            ],
        ], $now);

        // Packaging Hollow Pin 40HP (NO mention of "dây chuyền đóng gói" in title/desc/content/leaf cat — only in L1/L0 ancestor!)
        $this->createProduct([
            'sku' => '40HP',
            'position' => 8,
            'is_featured' => 0,
            'categories' => [$l2HollowPin],
            'vi' => [
                'title' => 'Xích chốt rỗng 40HP',
                'slug' => 'xich-chot-rong-40hp',
                'description' => '40HP là xích chốt rỗng bước xích 12.7 mm cho phép lắp phụ kiện xuyên chốt.',
                'content' => '<p>Kết cấu chốt rỗng linh hoạt cho các ứng dụng lắp thanh gạt.</p>',
            ],
            'en' => [
                'title' => 'Hollow Pin Chain 40HP',
                'slug' => 'hollow-pin-chain-40hp',
                'description' => 'Hollow Pin Chain 40HP.',
                'content' => '<p>Hollow pin conveyor chain.</p>',
            ],
            'specifications' => [
                ['label' => 'Mã sản phẩm', 'value' => '40HP'],
                ['label' => 'Bước xích P (mm)', 'value' => '12.7'],
            ],
            'pdp_metadata' => [
                'application_industry' => 'Thực phẩm, dược phẩm, kho lạnh',
                'badges' => ['Chống ăn mòn'],
            ],
        ], $now);

        ProductSearchService::clearCache();
    }

    protected function createCategory(int $parentId, int $position, array $locales, $now): int
    {
        $catId = DB::table('product_categories')->insertGetId([
            'parent_id' => $parentId,
            'position' => $position,
            'status' => ProductCategory::STATUS_ACTIVE,
            'view_count' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach ($locales as $locale => $data) {
            DB::table('product_category_translations')->insert([
                'product_category_id' => $catId,
                'locale' => $locale,
                'title' => $data['title'],
                'slug' => $data['slug'],
                'seo_slug' => $data['slug'],
                'description' => $data['desc'] ?? null,
            ]);
        }

        return $catId;
    }

    protected function createProduct(array $spec, $now): int
    {
        $productId = DB::table('products')->insertGetId([
            'status' => Product::STATUS_ACTIVE,
            'is_featured' => $spec['is_featured'] ?? 0,
            'is_new' => 0,
            'is_stock' => 1,
            'position' => $spec['position'] ?? 1,
            'view_count' => 0,
            'sku' => $spec['sku'],
            'material' => $spec['material'] ?? null,
            'specifications' => isset($spec['specifications']) ? json_encode($spec['specifications'], JSON_UNESCAPED_UNICODE) : null,
            'pdp_metadata' => isset($spec['pdp_metadata']) ? json_encode($spec['pdp_metadata'], JSON_UNESCAPED_UNICODE) : null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach (['vi', 'en'] as $locale) {
            if (!isset($spec[$locale])) {
                continue;
            }
            DB::table('product_translations')->insert([
                'product_id' => $productId,
                'locale' => $locale,
                'title' => $spec[$locale]['title'],
                'slug' => $spec[$locale]['slug'],
                'seo_slug' => $spec[$locale]['slug'],
                'description' => $spec[$locale]['description'] ?? null,
                'content' => $spec[$locale]['content'] ?? null,
            ]);
        }

        foreach ($spec['categories'] ?? [] as $catId) {
            DB::table('product_ref_categories')->insert([
                'product_id' => $productId,
                'product_category_id' => $catId,
            ]);
        }

        return $productId;
    }

    public function test_ii2_multi_token_non_contiguous_search_matches_xich_20a_without_false_positive_120a(): void
    {
        $res = $this->getJson('/search-v2?keyword=' . urlencode('xích 20A') . '&locale=vi')
            ->assertStatus(200)
            ->json();

        $this->assertTrue($res['success']);
        $skus = array_column($res['products'], 'sku');
        $this->assertContains('20A-2F', $skus);
        $this->assertContains('20AFT-2', $skus);
        $this->assertNotContains('120A-1', $skus);
        $this->assertNotContains('TL133', $skus);
        $this->assertSame(2, $res['total']);
    }

    public function test_ii3_case_and_vietnamese_diacritic_folding_including_d_bar(): void
    {
        $resUnsigned = $this->getJson('/search-v2?keyword=' . urlencode('day chuyen dong goi') . '&locale=vi')
            ->assertStatus(200)
            ->json();
        $resUpper = $this->getJson('/search-v2?keyword=' . urlencode('DAY CHUYEN DONG GOI') . '&locale=vi')
            ->assertStatus(200)
            ->json();

        $this->assertContains('40HP', array_column($resUnsigned['products'], 'sku'));
        $this->assertSame(
            array_column($resUnsigned['products'], 'sku'),
            array_column($resUpper['products'], 'sku')
        );

        $resParking = $this->getJson('/search-v2?keyword=' . urlencode('bai do xe lap the') . '&locale=vi')
            ->assertStatus(200)
            ->json();
        $this->assertContains('LT40-1', array_column($resParking['products'], 'sku'));
    }

    public function test_ii3_decimal_comma_and_dot_and_trailing_zero_normalization(): void
    {
        $dotRes = $this->getJson('/search-v2?keyword=' . urlencode('133.33') . '&locale=vi')
            ->assertStatus(200)
            ->json();
        $commaRes = $this->getJson('/search-v2?keyword=' . urlencode('133,33') . '&locale=vi')
            ->assertStatus(200)
            ->json();

        $this->assertSame(['TL133'], array_column($dotRes['products'], 'sku'));
        $this->assertSame(
            array_column($dotRes['products'], 'sku'),
            array_column($commaRes['products'], 'sku')
        );

        // Trailing zero normalization: 12,70 matches 12.7 in specs
        $trailingZeroRes = $this->getJson('/search-v2?keyword=' . urlencode('12,70') . '&locale=vi')
            ->assertStatus(200)
            ->json();
        $skus = array_column($trailingZeroRes['products'], 'sku');
        $this->assertContains('LT40-1', $skus);
        $this->assertContains('40-SR', $skus);
        $this->assertContains('40HP', $skus);
    }

    public function test_ii3_diameter_symbol_and_strict_whole_number_boundary_matching(): void
    {
        foreach (['Ø70', 'ø70', 'Ø 70', '70', '70mm', 'con lăn Ø70', 'con lan 70'] as $q) {
            $res = $this->getJson('/search-v2?keyword=' . urlencode($q) . '&locale=vi')
                ->assertStatus(200)
                ->json();

            $skus = array_column($res['products'], 'sku');
            $this->assertContains('TL133', $skus, "Query '{$q}' must match TL133");
            $this->assertNotContains('TL135H-CTRL', $skus, "Query '{$q}' must NOT match 70.5/170/270/700 in TL135H-CTRL");
        }
    }

    public function test_ii3_code_hyphen_space_and_compact_normalization(): void
    {
        foreach (['LT40-1', 'LT 40 1', 'LT401', 'lt401', 'lt 40 1', 'xích LT 40 1'] as $q) {
            $res = $this->getJson('/search-v2?keyword=' . urlencode($q) . '&locale=vi')
                ->assertStatus(200)
                ->json();

            $skus = array_column($res['products'], 'sku');
            $this->assertSame('LT40-1', $skus[0] ?? null, "Query '{$q}' must rank LT40-1 first");
            $this->assertNotContains('40-SR', $skus, "Query '{$q}' must not match unrelated 40-SR");
        }

        // Also test 40SR / 40-SR / 40 SR
        foreach (['40-SR', '40 SR', '40SR'] as $q) {
            $res = $this->getJson('/search-v2?keyword=' . urlencode($q) . '&locale=vi')
                ->assertStatus(200)
                ->json();
            $this->assertSame('40-SR', $res['products'][0]['sku'] ?? null, "Query '{$q}' must rank 40-SR first");
        }
    }

    public function test_ii4_expanded_fields_packaging_line_logistics_specs_content_and_industry(): void
    {
        // 1. "dây chuyền đóng gói" -> matches leaf product 40HP via L1/L0 ancestor category
        $pkgRes = $this->getJson('/search-v2?keyword=' . urlencode('dây chuyền đóng gói') . '&locale=vi')
            ->assertStatus(200)
            ->json();
        $this->assertSame(['40HP'], array_column($pkgRes['products'], 'sku'));

        // 2. "logistics" -> matches leaf product 40-SR via L1/L0 ancestor category & description
        $logRes = $this->getJson('/search-v2?keyword=' . urlencode('logistics') . '&locale=vi')
            ->assertStatus(200)
            ->json();
        $this->assertSame(['40-SR'], array_column($logRes['products'], 'sku'));

        // 3. Technical specs in JSON (including EN locale where description lacks specs)
        $specEnRes = $this->getJson('/search-v2?keyword=' . urlencode('14,63') . '&locale=en')
            ->assertStatus(200)
            ->json();
        $this->assertSame(['TL133'], array_column($specEnRes['products'], 'sku'));

        $forceRes = $this->getJson('/search-v2?keyword=' . urlencode('lực kéo đứt 180') . '&locale=vi')
            ->assertStatus(200)
            ->json();
        $this->assertSame(['TL133'], array_column($forceRes['products'], 'sku'));

        // 4. Rich HTML content (standard code JB/T8545)
        $contentRes = $this->getJson('/search-v2?keyword=' . urlencode('JB/T8545') . '&locale=vi')
            ->assertStatus(200)
            ->json();
        $this->assertSame(['TL133'], array_column($contentRes['products'], 'sku'));

        // 5. Industry metadata (pdp_metadata.application_industry)
        $industryRes = $this->getJson('/search-v2?keyword=' . urlencode('kho lanh duoc pham') . '&locale=vi')
            ->assertStatus(200)
            ->json();
        $this->assertSame(['40HP'], array_column($industryRes['products'], 'sku'));

        // 6. Bilingual EN reverse lookup (resources/lang/en/ui.php)
        $bilingualRes = $this->getJson('/search-v2?keyword=' . urlencode('High-Tensile') . '&locale=en')
            ->assertStatus(200)
            ->json();
        $this->assertSame(['TL133'], array_column($bilingualRes['products'], 'sku'));
    }

    public function test_ii1_total_count_limit_and_parity_with_products_index_results_page(): void
    {
        // Search broad term "xích" with limit=2 -> returns 2 products but true total = 8
        $apiRes = $this->getJson('/search-v2?keyword=' . urlencode('xích') . '&limit=2&locale=vi')
            ->assertStatus(200)
            ->json();
        $this->assertTrue($apiRes['success']);
        $this->assertCount(2, $apiRes['products']);
        $this->assertSame(8, $apiRes['total']);

        // Parity between /search-v2 and /san-pham?search=...
        $keyword = 'xích 20A';
        $apiAll = $this->getJson('/search-v2?keyword=' . urlencode($keyword) . '&limit=20&locale=vi')
            ->assertStatus(200)
            ->json();
        $apiIds = array_column($apiAll['products'], 'id');

        $indexPayload = $this->getJson('/san-pham?search=' . urlencode($keyword))
            ->assertStatus(200)
            ->json();
        $this->assertSame($keyword, $indexPayload['initialSearch']);
        $this->assertSame($apiIds, $indexPayload['searchMatchedIds']);

        // EN results page parity
        $enIndexPayload = $this->getJson('/en/products?search=' . urlencode('logistics'))
            ->assertStatus(200)
            ->json();
        $this->assertSame('logistics', $enIndexPayload['initialSearch']);
        $this->assertCount(1, $enIndexPayload['searchMatchedIds']);

        // When no search parameter is provided, searchMatchedIds is null and initialSearch is empty
        $noSearchPayload = $this->getJson('/san-pham')
            ->assertStatus(200)
            ->json();
        $this->assertNull($noSearchPayload['searchMatchedIds']);
        $this->assertSame('', $noSearchPayload['initialSearch']);
    }

    public function test_cache_invalidation_picks_up_newly_created_product_immediately(): void
    {
        // Warm cache
        $before = $this->getJson('/search-v2?keyword=NEWCODE999&locale=vi')
            ->assertStatus(200)
            ->json();
        $this->assertSame(0, $before['total']);

        // Create product via Eloquent (triggers Product::clearProductCaches())
        $product = Product::create([
            'status' => Product::STATUS_ACTIVE,
            'sku' => 'NEWCODE-999',
            'position' => 99,
        ]);
        DB::table('product_translations')->insert([
            'product_id' => $product->id,
            'locale' => 'vi',
            'title' => 'Xích thử nghiệm NEWCODE-999',
            'slug' => 'xich-thu-nghiem-newcode-999',
        ]);
        Product::clearProductCaches($product);

        $after = $this->getJson('/search-v2?keyword=NEWCODE999&locale=vi')
            ->assertStatus(200)
            ->json();
        $this->assertSame(1, $after['total']);
        $this->assertSame('NEWCODE-999', $after['products'][0]['sku']);
    }

    public function test_ii1_search_modal_vue_enforces_enter_and_icon_submit_to_results_page(): void
    {
        $vue = file_get_contents(resource_path('Frontend/js/Components/SearchModal.vue'));
        $this->assertIsString($vue);

        // Search icon is a clickable button wired to submitSearch
        $this->assertStringContainsString('@click="submitSearch"', $vue);
        // Enter key calls handleEnterKey -> submitSearch -> viewAllResults, NEVER auto-jumping to results[0]
        $this->assertStringContainsString('@keydown.enter.prevent="handleEnterKey"', $vue);
        $this->assertStringNotContainsString('this.goToProduct(this.results[0])', $vue);
        // Footer CTA button shows displayTotal and navigates to viewAllResults
        $this->assertStringContainsString('@click="viewAllResults"', $vue);
        $this->assertStringContainsString('displayTotal', $vue);
    }

    public function test_real_thanhkhang_catalog_seeder_end_to_end_client_queries(): void
    {
        $this->seed(\Database\Seeders\ThanhKhangProductCatalogSeeder::class);
        ProductSearchService::clearCache();

        // Real catalog: "dây chuyền đóng gói" -> returns packaging line chains (40HP, 40-TR, 40SB, M20, FV40, etc.)
        $pkgRes = $this->getJson('/search-v2?keyword=' . urlencode('dây chuyền đóng gói') . '&limit=20&locale=vi')
            ->assertStatus(200)
            ->json();
        $this->assertGreaterThanOrEqual(20, $pkgRes['total']);
        $this->assertCount(20, $pkgRes['products']);

        $pkgIndex = $this->getJson('/san-pham?search=' . urlencode('dây chuyền đóng gói'))
            ->assertStatus(200)
            ->json();
        $this->assertSame($pkgRes['total'], count($pkgIndex['searchMatchedIds']));
        $product40Hp = Product::where('sku', '40HP')->firstOrFail();
        $this->assertContains($product40Hp->id, $pkgIndex['searchMatchedIds']);

        // Real catalog: "logistics" -> returns baggage/logistics roller chains (40-SR..100-SR, 40-TR..100-TR)
        $logRes = $this->getJson('/search-v2?keyword=' . urlencode('logistics') . '&limit=20&locale=vi')
            ->assertStatus(200)
            ->json();
        $this->assertGreaterThanOrEqual(10, $logRes['total']);
        $logSkus = array_column($logRes['products'], 'sku');
        $this->assertContains('40-SR', $logSkus);
        $this->assertContains('40-TR', $logSkus);

        // Real catalog: "xích 20A" -> matches 20A-1, 20A-2, 20A-2F, 20A-3, 20AFT-2, 20AFT-3
        $c20aRes = $this->getJson('/search-v2?keyword=' . urlencode('xích 20A') . '&limit=20&locale=vi')
            ->assertStatus(200)
            ->json();
        $this->assertGreaterThanOrEqual(6, $c20aRes['total']);
        $this->assertContains('20A-2F', array_column($c20aRes['products'], 'sku'));

        // Real catalog: 133,33 / 133.33 and Ø70 / 70 and LT40-1 / LT 40 1 / LT401
        $p133Comma = $this->getJson('/search-v2?keyword=' . urlencode('133,33') . '&limit=20&locale=vi')->assertStatus(200)->json();
        $p133Dot = $this->getJson('/search-v2?keyword=' . urlencode('133.33') . '&limit=20&locale=vi')->assertStatus(200)->json();
        $this->assertGreaterThanOrEqual(13, $p133Comma['total']);
        $this->assertSame($p133Dot['total'], $p133Comma['total']);

        $phi70 = $this->getJson('/search-v2?keyword=' . urlencode('Ø70') . '&limit=20&locale=vi')->assertStatus(200)->json();
        $this->assertGreaterThanOrEqual(3, $phi70['total']);
        $this->assertContains('TL133', array_column($phi70['products'], 'sku'));

        foreach (['LT40-1', 'LT 40 1', 'LT401'] as $ltQuery) {
            $ltRes = $this->getJson('/search-v2?keyword=' . urlencode($ltQuery) . '&locale=vi')->assertStatus(200)->json();
            $this->assertSame('LT40-1', $ltRes['products'][0]['sku'] ?? null);
        }
    }
}
