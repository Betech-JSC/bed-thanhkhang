<?php

namespace Tests\Feature;

use Database\Seeders\ThanhKhangPolicySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PolicyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ThanhKhangPolicySeeder::class);
    }

    public function test_policies_index_vietnamese()
    {
        $response = $this->get('/chinh-sach');
        $response->assertStatus(200);
    }

    public function test_policies_index_english()
    {
        $response = $this->get('/en/policies');
        $response->assertStatus(200);
    }

    public function test_policies_order_matches_google_doc_brief()
    {
        $responseVi = $this->getJson('/chinh-sach');
        $responseVi->assertStatus(200);
        $this->assertSame([
            'chinh-sach-ban-hang',
            'chinh-sach-bao-hanh',
            'chinh-sach-thanh-toan',
            'chinh-sach-van-chuyen',
            'chinh-sach-doi-tra',
            'chinh-sach-bao-mat',
        ], array_column($responseVi->json('list_sidebar'), 'slug'));

        $responseEn = $this->getJson('/en/policies');
        $responseEn->assertStatus(200);
        $this->assertSame([
            'sales-policy',
            'warranty-policy',
            'payment-policy',
            'shipping-policy',
            'return-refund-policy',
            'privacy-policy',
        ], array_column($responseEn->json('list_sidebar'), 'slug'));
    }

    public function test_policy_show_vietnamese_slugs()
    {
        $slugs = [
            'chinh-sach-ban-hang',
            'chinh-sach-bao-hanh',
            'chinh-sach-thanh-toan',
            'chinh-sach-van-chuyen',
            'chinh-sach-doi-tra',
            'chinh-sach-bao-mat',
        ];

        foreach ($slugs as $slug) {
            $response = $this->get('/chinh-sach/' . $slug);
            $response->assertStatus(200);
        }
    }

    public function test_policy_show_english_slugs()
    {
        $slugs = [
            'sales-policy',
            'warranty-policy',
            'payment-policy',
            'shipping-policy',
            'return-refund-policy',
            'privacy-policy',
        ];

        foreach ($slugs as $slug) {
            $response = $this->get('/en/policies/' . $slug);
            $response->assertStatus(200);
        }
    }

    public function test_policy_show_non_existent_slug_returns_404()
    {
        $this->get('/chinh-sach/slug-khong-ton-tai')->assertStatus(404);
        $this->get('/en/policies/non-existent-slug')->assertStatus(404);
    }

    public function test_policy_show_json_data_and_brief_content()
    {
        $responsePrivacyVi = $this->getJson('/chinh-sach/chinh-sach-bao-mat');
        $responsePrivacyVi->assertStatus(200);
        $responsePrivacyVi->assertJsonPath('content.slug', 'chinh-sach-bao-mat');
        $this->assertStringContainsString('Thành Khang cam kết bảo vệ thông tin cá nhân', $responsePrivacyVi->json('content.content'));
        $this->assertStringNotContainsString('Tecsat', $responsePrivacyVi->json('content.content'));

        $responsePrivacyEn = $this->getJson('/en/policies/privacy-policy');
        $responsePrivacyEn->assertStatus(200);
        $responsePrivacyEn->assertJsonPath('content.slug', 'privacy-policy');
        $this->assertStringContainsString('Thanh Khang is committed to protecting', $responsePrivacyEn->json('content.content'));
        $this->assertStringNotContainsString('Tecsat', $responsePrivacyEn->json('content.content'));

        $responseShippingVi = $this->getJson('/chinh-sach/chinh-sach-van-chuyen');
        $responseShippingVi->assertStatus(200);
        $this->assertStringContainsString('<table>', $responseShippingVi->json('content.content'));
        $this->assertStringContainsString('Hà Nội &amp; lân cận', $responseShippingVi->json('content.content'));
        $this->assertStringContainsString('Miền Trung &amp; Miền Nam', $responseShippingVi->json('content.content'));

        $responseWarrantyVi = $this->getJson('/chinh-sach/chinh-sach-bao-hanh');
        $responseWarrantyVi->assertStatus(200);
        $this->assertStringContainsString('12 tháng', $responseWarrantyVi->json('content.content'));
        $this->assertStringContainsString('0967732665', $responseWarrantyVi->json('content.content'));

        $responseSalesVi = $this->getJson('/chinh-sach/chinh-sach-ban-hang');
        $responseSalesVi->assertStatus(200);
        $this->assertStringContainsString('Test Report', $responseSalesVi->json('content.content'));
        $this->assertStringNotContainsString('zalo.me/0967732665', $responseSalesVi->json('content.content'));
    }

    public function test_policy_brief_migration_overwrites_stale_data_and_is_idempotent()
    {
        $idsBefore = \Illuminate\Support\Facades\DB::table('policy_translations')
            ->where('locale', 'vi')
            ->pluck('policy_id', 'slug')
            ->toArray();

        // Simulate stale VPS / pre-brief DB state
        \Illuminate\Support\Facades\DB::table('policies')
            ->where('id', $idsBefore['chinh-sach-bao-hanh'])
            ->update(['position' => 5]);
        \Illuminate\Support\Facades\DB::table('policy_translations')
            ->where('policy_id', $idsBefore['chinh-sach-bao-mat'])
            ->where('locale', 'vi')
            ->update(['content' => '<p>Thành Khang Tecsat stale privacy policy</p>']);
        \Illuminate\Support\Facades\DB::table('policy_translations')
            ->where('policy_id', $idsBefore['chinh-sach-ban-hang'])
            ->where('locale', 'vi')
            ->update(['content' => '<p>Old sales policy https://zalo.me/0967732665</p>']);
        \Illuminate\Support\Facades\DB::table('policy_translations')
            ->where('policy_id', $idsBefore['chinh-sach-doi-tra'])
            ->where('locale', 'en')
            ->update(['slug' => 'return-exchange-policy', 'seo_slug' => 'return-exchange-policy']);

        $migration = require database_path('migrations/2026_12_03_000001_update_thanhkhang_policies_from_brief.php');
        $migration->up();
        $migration->up();

        $this->assertSame(6, \Illuminate\Support\Facades\DB::table('policies')->count());
        $this->assertSame(12, \Illuminate\Support\Facades\DB::table('policy_translations')->count());

        $idsAfter = \Illuminate\Support\Facades\DB::table('policy_translations')
            ->where('locale', 'vi')
            ->pluck('policy_id', 'slug')
            ->toArray();
        $this->assertSame($idsBefore, $idsAfter);

        $this->assertSame(2, (int) \Illuminate\Support\Facades\DB::table('policies')->where('id', $idsAfter['chinh-sach-bao-hanh'])->value('position'));
        $this->assertSame(5, (int) \Illuminate\Support\Facades\DB::table('policies')->where('id', $idsAfter['chinh-sach-doi-tra'])->value('position'));
        $this->assertSame(
            'return-refund-policy',
            \Illuminate\Support\Facades\DB::table('policy_translations')
                ->where('policy_id', $idsAfter['chinh-sach-doi-tra'])
                ->where('locale', 'en')
                ->value('slug')
        );

        $allContent = \Illuminate\Support\Facades\DB::table('policy_translations')->pluck('content')->implode("\n");
        $this->assertStringNotContainsString('Tecsat', $allContent);
        $this->assertStringNotContainsString('zalo.me/0967732665', $allContent);
    }
}
