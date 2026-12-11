<?php

namespace Tests\Feature;

use App\Models\Product\Product;
use App\Services\ProductSearchService;
use Database\Seeders\ThanhKhangProductCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use JamstackVietnam\Core\Models\Admin;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductApplicationIndustryTest extends TestCase
{
    use RefreshDatabase;

    protected Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') === 'sqlite') {
            $this->artisan('migrate', ['--path' => 'database/migrations/blog']);
            $this->artisan('migrate', ['--path' => 'database/migrations/product']);
        }

        $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'admin']);
        Gate::before(fn () => true);

        $this->admin = Admin::firstOrCreate(
            ['email' => 'admin_industry_test@jamstackvietnam.com'],
            [
                'name' => 'Admin Industry Tester',
                'password' => bcrypt('secret123'),
                'status' => Admin::STATUS_ACTIVE,
            ]
        );
        $this->admin->assignRole($role);
    }

    public function test_schema_migration_and_idempotent_backfill_populate_103_chains_and_preserve_manual_edits(): void
    {
        $this->assertTrue(Schema::hasColumn('product_translations', 'application_industry'));

        $this->seed(ThanhKhangProductCatalogSeeder::class);

        // Verify seeder populated all 103 chains in VI & EN
        $this->assertSame(
            103,
            DB::table('product_translations')->where('locale', 'vi')->whereNotNull('application_industry')->count()
        );
        $this->assertSame(
            103,
            DB::table('product_translations')->where('locale', 'en')->whereNotNull('application_industry')->count()
        );

        // Add the 3 Semperit handrails (blank sheet in Excel -> must stay NULL)
        $now = now();
        $handrailIds = [];
        foreach (['CSM' => 'tay-vin-cao-su-csm', 'SBR' => 'tay-vin-cao-su-sbr', 'Hybrid' => 'tay-vin-cao-su-hybrid'] as $sku => $slug) {
            $pid = DB::table('products')->insertGetId([
                'status' => Product::STATUS_ACTIVE,
                'sku' => $sku,
                'is_stock' => 1,
                'view_count' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $handrailIds[$sku] = $pid;

            DB::table('product_translations')->insert([
                [
                    'product_id' => $pid,
                    'locale' => 'vi',
                    'title' => 'Tay vịn cao su ' . $sku,
                    'slug' => $slug,
                    'seo_slug' => $slug,
                    'application_industry' => null,
                ],
                [
                    'product_id' => $pid,
                    'locale' => 'en',
                    'title' => $sku . ' Rubber Handrail',
                    'slug' => strtolower($sku) . '-rubber-handrail',
                    'seo_slug' => strtolower($sku) . '-rubber-handrail',
                    'application_industry' => null,
                ],
            ]);
        }

        // Simulate existing production rows before backfill (all NULL except 1 manual CMS edit on TL133)
        DB::table('product_translations')->update(['application_industry' => null]);

        $tl133Id = (int) DB::table('products')->where('sku', 'TL133')->value('id');
        DB::table('product_translations')
            ->where('product_id', $tl133Id)
            ->where('locale', 'vi')
            ->update(['application_industry' => 'Giá trị chỉnh tay từ CMS Production']);

        // Run backfill migration twice (must be idempotent and never overwrite manual CMS value)
        $migration = require database_path('migrations/2026_12_11_150100_backfill_product_application_industry.php');
        $migration->up();
        $migration->up();

        // Manual CMS edit on TL133 VI must remain untouched; TL133 EN filled
        $this->assertSame(
            'Giá trị chỉnh tay từ CMS Production',
            DB::table('product_translations')->where('product_id', $tl133Id)->where('locale', 'vi')->value('application_industry')
        );
        $this->assertSame(
            'Escalator Chains',
            DB::table('product_translations')->where('product_id', $tl133Id)->where('locale', 'en')->value('application_industry')
        );

        // Spot-check all 5 distinct industry values across the 103 chains
        $cases = [
            'TL133H' => ['Xích thang cuốn', 'Escalator Chains'],
            'HR-16B-1' => ['Xích thang cuốn', 'Escalator Chains'],
            '16B-1' => ['Xích thang cuốn', 'Escalator Chains'],
            'LT40-1' => ['Xích thang nâng ô tô', 'Car Parking Lift Chains'],
            'LTAL666' => ['Xích thang nâng ô tô', 'Car Parking Lift Chains'],
            '40-SR' => ['Xích băng tải hành lý', 'Baggage Conveyor Chains'],
            '100-TR' => ['Xích băng tải hành lý', 'Baggage Conveyor Chains'],
            '40-TR' => ['Xích dây chuyền đóng gói, Xích băng tải hành lý', 'Packaging Line Chains, Baggage Conveyor Chains'],
            '80-TR' => ['Xích dây chuyền đóng gói, Xích băng tải hành lý', 'Packaging Line Chains, Baggage Conveyor Chains'],
            '40HP' => ['Xích dây chuyền đóng gói', 'Packaging Line Chains'],
            '40SB' => ['Xích dây chuyền đóng gói', 'Packaging Line Chains'],
            'M20' => ['Xích dây chuyền đóng gói', 'Packaging Line Chains'],
            'FV630' => ['Xích dây chuyền đóng gói', 'Packaging Line Chains'],
        ];

        foreach ($cases as $sku => [$expectedVi, $expectedEn]) {
            $pid = (int) DB::table('products')->where('sku', $sku)->value('id');
            $this->assertGreaterThan(0, $pid, "Product SKU {$sku} should exist");
            $this->assertSame(
                $expectedVi,
                DB::table('product_translations')->where('product_id', $pid)->where('locale', 'vi')->value('application_industry'),
                "VI industry mismatch for SKU {$sku}"
            );
            $this->assertSame(
                $expectedEn,
                DB::table('product_translations')->where('product_id', $pid)->where('locale', 'en')->value('application_industry'),
                "EN industry mismatch for SKU {$sku}"
            );
        }

        // Exact 103 filled in VI and EN; the 3 Semperit handrails remain NULL
        $this->assertSame(
            103,
            DB::table('product_translations')->where('locale', 'vi')->whereNotNull('application_industry')->count()
        );
        $this->assertSame(
            103,
            DB::table('product_translations')->where('locale', 'en')->whereNotNull('application_industry')->count()
        );
        foreach ($handrailIds as $sku => $pid) {
            $this->assertNull(
                DB::table('product_translations')->where('product_id', $pid)->where('locale', 'vi')->value('application_industry'),
                "Handrail {$sku} VI must remain NULL"
            );
            $this->assertNull(
                DB::table('product_translations')->where('product_id', $pid)->where('locale', 'en')->value('application_industry'),
                "Handrail {$sku} EN must remain NULL"
            );
        }
    }

    public function test_admin_can_save_application_industry_vi_and_en_and_invalidate_pdp_cache(): void
    {
        $createRes = $this->actingAs($this->admin, 'admin')->post('/admin/products/store', [
            'title' => 'Xích Công Nghiệp Kiểm Thử',
            'slug' => 'xich-cong-nghiep-kiem-thu',
            'sku' => 'TK-IND-001',
            'application_industry' => 'Xích dây chuyền đóng gói, Logistics sân bay',
            'status' => Product::STATUS_ACTIVE,
        ]);
        $this->assertContains($createRes->getStatusCode(), [200, 302]);

        $product = Product::where('sku', 'TK-IND-001')->firstOrFail();

        $this->assertDatabaseHas('product_translations', [
            'product_id' => $product->id,
            'locale' => 'vi',
            'application_industry' => 'Xích dây chuyền đóng gói, Logistics sân bay',
        ]);

        // Warm VI PDP cache
        $pdpBefore = $this->getJson('/san-pham/xich-cong-nghiep-kiem-thu');
        $pdpBefore->assertStatus(200);
        $this->assertSame(
            'Xích dây chuyền đóng gói, Logistics sân bay',
            $pdpBefore->json('product.application_industry')
        );

        // Save EN translation via admin EN route
        $enRes = $this->actingAs($this->admin, 'admin')->post('/admin/en/products/store', [
            'id' => $product->id,
            'title' => 'Industrial Test Chain',
            'slug' => 'industrial-test-chain',
            'sku' => 'TK-IND-001',
            'application_industry' => 'Packaging Line Chains, Airport Logistics',
            'status' => Product::STATUS_ACTIVE,
        ]);
        $this->assertContains($enRes->getStatusCode(), [200, 302]);

        $this->assertDatabaseHas('product_translations', [
            'product_id' => $product->id,
            'locale' => 'en',
            'application_industry' => 'Packaging Line Chains, Airport Logistics',
        ]);

        // Update VI value and confirm PDP cache is invalidated immediately
        $updateRes = $this->actingAs($this->admin, 'admin')->post('/admin/products/store', [
            'id' => $product->id,
            'title' => 'Xích Công Nghiệp Kiểm Thử',
            'slug' => 'xich-cong-nghiep-kiem-thu',
            'sku' => 'TK-IND-001',
            'application_industry' => 'Xích băng tải hành lý',
            'status' => Product::STATUS_ACTIVE,
        ]);
        $this->assertContains($updateRes->getStatusCode(), [200, 302]);

        $pdpViAfter = $this->getJson('/san-pham/xich-cong-nghiep-kiem-thu');
        $pdpViAfter->assertStatus(200);
        $this->assertSame('Xích băng tải hành lý', $pdpViAfter->json('product.application_industry'));

        $pdpEnAfter = $this->getJson('/en/products/industrial-test-chain');
        $pdpEnAfter->assertStatus(200);
        $this->assertSame('Packaging Line Chains, Airport Logistics', $pdpEnAfter->json('product.application_industry'));

        // Admin edit form JSON returns application_industry
        $formRes = $this->actingAs($this->admin, 'admin')->getJson("/admin/products/form/{$product->id}");
        $formRes->assertStatus(200);
        $this->assertSame('Xích băng tải hành lý', $formRes->json('application_industry'));
    }

    public function test_pdp_returns_null_application_industry_when_empty_zero_fallback(): void
    {
        $now = now();
        $pid = DB::table('products')->insertGetId([
            'status' => Product::STATUS_ACTIVE,
            'sku' => 'CSM-EMPTY-TEST',
            'is_stock' => 1,
            'view_count' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('product_translations')->insert([
            [
                'product_id' => $pid,
                'locale' => 'vi',
                'title' => 'Tay vịn cao su CSM',
                'slug' => 'tay-vin-cao-su-csm-empty-test',
                'seo_slug' => 'tay-vin-cao-su-csm-empty-test',
                'application_industry' => null,
            ],
            [
                'product_id' => $pid,
                'locale' => 'en',
                'title' => 'CSM Rubber Handrail',
                'slug' => 'csm-rubber-handrail-empty-test',
                'seo_slug' => 'csm-rubber-handrail-empty-test',
                'application_industry' => null,
            ],
        ]);

        $viRes = $this->getJson('/san-pham/tay-vin-cao-su-csm-empty-test');
        $viRes->assertStatus(200);
        $this->assertNull($viRes->json('product.application_industry'));

        $enRes = $this->getJson('/en/products/csm-rubber-handrail-empty-test');
        $enRes->assertStatus(200);
        $this->assertNull($enRes->json('product.application_industry'));
    }

    public function test_product_search_service_indexes_application_industry_vi_and_en(): void
    {
        $this->seed(ThanhKhangProductCatalogSeeder::class);

        // Also add a dedicated product whose ONLY match for "Nhiệt điện Xi măng" is application_industry
        $now = now();
        $customId = DB::table('products')->insertGetId([
            'status' => Product::STATUS_ACTIVE,
            'sku' => 'TK-CUSTOM-IND-99',
            'is_stock' => 1,
            'view_count' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('product_translations')->insert([
            [
                'product_id' => $customId,
                'locale' => 'vi',
                'title' => 'Linh kiện truyền động đặc thù',
                'slug' => 'linh-kien-truyen-dong-dac-thu',
                'seo_slug' => 'linh-kien-truyen-dong-dac-thu',
                'application_industry' => 'Nhiệt điện và Xi măng',
            ],
            [
                'product_id' => $customId,
                'locale' => 'en',
                'title' => 'Specialized Drive Component',
                'slug' => 'specialized-drive-component',
                'seo_slug' => 'specialized-drive-component',
                'application_industry' => 'Thermal Power and Cement',
            ],
        ]);

        ProductSearchService::clearCache();

        $queries = [
            ['thang nâng ô tô', 'LT40-1'],
            ['băng tải hành lý', '40-SR'],
            ['Escalator Chains', 'TL133'],
            ['Packaging Line Chains', '40HP'],
            ['nhiet dien xi mang', 'TK-CUSTOM-IND-99'],
            ['Thermal Power Cement', 'TK-CUSTOM-IND-99'],
        ];

        foreach ($queries as [$keyword, $expectedSku]) {
            $res = $this->getJson('/search-v2?q=' . urlencode($keyword) . '&limit=50');
            $res->assertStatus(200);
            $skus = collect($res->json('products'))->pluck('sku')->all();
            $this->assertContains(
                $expectedSku,
                $skus,
                "Expected SKU {$expectedSku} when searching application_industry with '{$keyword}'"
            );
        }
    }
}
