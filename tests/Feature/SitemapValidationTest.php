<?php

namespace Tests\Feature;

use App\Models\Policy\Policy;
use App\Models\Post\Post;
use App\Models\Product\Product;
use App\Models\Product\ProductCategory;
use App\Models\Service;
use Database\Seeders\ThanhKhangPolicySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use JamstackVietnam\Sitemap\Sitemap;
use Tests\TestCase;

class SitemapValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_emits_only_valid_absolute_urls_for_policies_services_posts_products_and_static_routes(): void
    {
        $this->seed(ThanhKhangPolicySeeder::class);

        Post::create([
            'status' => Post::STATUS_ACTIVE,
            'type' => Post::TYPE_POST,
            'published_at' => now()->subDay(),
            'vi' => [
                'title' => 'Bài viết kiểm tra sitemap',
                'slug' => 'bai-viet-kiem-tra-sitemap',
                'content' => '<p>Nội dung VI</p>',
            ],
            'en' => [
                'title' => 'Sitemap test article',
                'slug' => 'sitemap-test-article',
                'content' => '<p>EN content</p>',
            ],
        ]);

        $rootCategory = ProductCategory::create([
            'parent_id' => 0,
            'status' => ProductCategory::STATUS_ACTIVE,
            'position' => 1,
            'vi' => [
                'title' => 'Linh kiện thang cuốn kiểm tra',
                'slug' => 'linh-kien-thang-cuon-sitemap',
                'seo_slug' => 'linh-kien-thang-cuon-sitemap',
            ],
            'en' => [
                'title' => 'Escalator parts sitemap test',
                'slug' => 'escalator-parts-sitemap',
                'seo_slug' => 'escalator-parts-sitemap',
            ],
        ]);

        ProductCategory::create([
            'parent_id' => $rootCategory->id,
            'status' => ProductCategory::STATUS_ACTIVE,
            'position' => 1,
            'vi' => [
                'title' => 'Tay vịn thang cuốn kiểm tra',
                'slug' => 'tay-vin-thang-cuon-sitemap',
                'seo_slug' => 'tay-vin-thang-cuon-sitemap',
            ],
            'en' => [
                'title' => 'Escalator handrails sitemap test',
                'slug' => 'escalator-handrails-sitemap',
                'seo_slug' => 'escalator-handrails-sitemap',
            ],
        ]);

        Product::create([
            'status' => Product::STATUS_ACTIVE,
            'sku' => 'TK-SM-01',
            'vi' => [
                'title' => 'Xích thang cuốn kiểm tra',
                'slug' => 'xich-thang-cuon-kiem-tra',
                'description' => 'Mô tả sản phẩm',
            ],
            'en' => [
                'title' => 'Escalator chain test',
                'slug' => 'escalator-chain-test',
                'description' => 'Product description',
            ],
        ]);

        Service::create([
            'status' => Service::STATUS_ACTIVE,
            'vi' => [
                'title' => 'Cung ứng linh kiện thang cuốn',
                'slug' => 'cung-ung-linh-kien-thang-cuon',
                'description' => 'Dịch vụ VI',
            ],
            'en' => [
                'title' => 'Escalator parts supply',
                'slug' => 'escalator-parts-supply',
                'description' => 'Service EN',
            ],
        ]);

        Service::create([
            'status' => Service::STATUS_INACTIVE,
            'vi' => [
                'title' => 'Dịch vụ đang tắt',
                'slug' => 'dich-vu-dang-tat',
            ],
            'en' => [
                'title' => 'Inactive service',
                'slug' => 'inactive-service',
            ],
        ]);

        $response = $this->get('/sitemap.xml');
        $response->assertStatus(200);
        $this->assertStringContainsString('text/xml', (string) $response->headers->get('Content-Type'));

        $xmlContent = $response->getContent();
        $xml = simplexml_load_string($xmlContent);
        $this->assertNotFalse($xml, 'sitemap.xml must be valid XML');

        $locs = [];
        foreach ($xml->url as $urlNode) {
            $loc = (string) $urlNode->loc;
            $locs[] = $loc;

            $this->assertMatchesRegularExpression('#^https?://#i', $loc, "Sitemap URL must include http(s) scheme: {$loc}");
            $this->assertNotFalse(filter_var($loc, FILTER_VALIDATE_URL), "Sitemap URL must pass FILTER_VALIDATE_URL: {$loc}");
            $this->assertDoesNotMatchRegularExpression('#(?<!:)/{2,}#', $loc, "Sitemap URL must not contain double slashes: {$loc}");
            $this->assertStringNotContainsString('?', $loc, "Sitemap URL must never contain query params: {$loc}");
            $this->assertNotEmpty((string) $urlNode->lastmod, "Sitemap URL must include lastmod: {$loc}");
        }

        $this->assertNotEmpty($locs);

        // Verify all 12 Policy URLs (6 VI + 6 EN) are present as full absolute URLs
        $expectedPolicyPaths = [
            '/chinh-sach/chinh-sach-ban-hang',
            '/en/policies/sales-policy',
            '/chinh-sach/chinh-sach-bao-hanh',
            '/en/policies/warranty-policy',
            '/chinh-sach/chinh-sach-thanh-toan',
            '/en/policies/payment-policy',
            '/chinh-sach/chinh-sach-van-chuyen',
            '/en/policies/shipping-policy',
            '/chinh-sach/chinh-sach-doi-tra',
            '/en/policies/return-refund-policy',
            '/chinh-sach/chinh-sach-bao-mat',
            '/en/policies/privacy-policy',
        ];
        foreach ($expectedPolicyPaths as $path) {
            $this->assertContains(url($path), $locs, "Missing absolute policy URL: {$path}");
            $this->assertStringNotContainsString("<loc>{$path}</loc>", $xmlContent, "Relative policy URL must never appear: {$path}");
        }

        // Verify /en/about-us and /gioi-thieu are included while redirect/private/dev routes are excluded
        $this->assertContains(url('/'), $locs);
        $this->assertContains(url('/gioi-thieu'), $locs);
        $this->assertContains(url('/en/about-us'), $locs);

        foreach (['/about', '/about-us', '/ve-chung-toi', '/routes', '/robots.txt', '/dang-nhap', '/tim-kiem', '/en/search'] as $excludedPath) {
            $this->assertNotContains(url($excludedPath), $locs, "Excluded route must not appear in sitemap: {$excludedPath}");
        }

        // Verify static ProductCategory (root + subcategory) URLs (VI + EN)
        $this->assertContains(url('/san-pham/linh-kien-thang-cuon-sitemap'), $locs);
        $this->assertContains(url('/en/products/escalator-parts-sitemap'), $locs);
        $this->assertContains(url('/san-pham/linh-kien-thang-cuon-sitemap/tay-vin-thang-cuon-sitemap'), $locs);
        $this->assertContains(url('/en/products/escalator-parts-sitemap/escalator-handrails-sitemap'), $locs);

        // Verify Post, Product, and active Service URLs (VI + EN)
        $this->assertContains(url('/tin-tuc/bai-viet-kiem-tra-sitemap'), $locs);
        $this->assertContains(url('/en/posts/sitemap-test-article'), $locs);
        $this->assertContains(url('/san-pham/xich-thang-cuon-kiem-tra'), $locs);
        $this->assertContains(url('/en/products/escalator-chain-test'), $locs);
        $this->assertContains(url('/dich-vu/cung-ung-linh-kien-thang-cuon'), $locs);
        $this->assertContains(url('/en/services/escalator-parts-supply'), $locs);

        // Inactive service must not appear
        $this->assertNotContains(url('/dich-vu/dich-vu-dang-tat'), $locs);
        $this->assertNotContains(url('/en/services/inactive-service'), $locs);
    }

    public function test_policy_model_get_url_attribute_returns_absolute_urls_and_skips_empty_slugs(): void
    {
        $policy = Policy::create([
            'status' => Policy::STATUS_ACTIVE,
            'vi' => [
                'title' => 'Chính sách kiểm tra URL tuyệt đối',
                'slug' => 'chinh-sach-kiem-tra-url-tuyet-doi',
                'seo_slug' => '',
                'content' => '<p>VI</p>',
            ],
            'en' => [
                'title' => 'Absolute URL check policy',
                'slug' => 'absolute-url-check-policy',
                'seo_slug' => 'absolute-url-check-policy',
                'content' => '<p>EN</p>',
            ],
        ]);

        $urls = $policy->fresh()->url;

        $this->assertSame(url('/chinh-sach/chinh-sach-kiem-tra-url-tuyet-doi'), $urls['VI']);
        $this->assertSame(url('/en/policies/absolute-url-check-policy'), $urls['EN']);
        $this->assertMatchesRegularExpression('#^https?://#i', $urls['VI']);
        $this->assertMatchesRegularExpression('#^https?://#i', $urls['EN']);
    }

    public function test_sitemap_defensively_normalizes_relative_urls_rejects_invalid_and_prefers_updated_at(): void
    {
        $createdAt = Carbon::parse('2026-01-10T00:00:00+07:00');
        $updatedAt = Carbon::parse('2026-12-01T10:30:00+07:00');

        $policy = Policy::create([
            'status' => Policy::STATUS_ACTIVE,
            'vi' => [
                'title' => 'Chính sách kiểm tra lastmod',
                'slug' => 'chinh-sach-kiem-tra-lastmod',
                'content' => '<p>VI</p>',
            ],
        ]);
        Policy::whereKey($policy->id)->update([
            'created_at' => $createdAt,
            'updated_at' => $updatedAt,
        ]);

        $response = Sitemap::create()
            ->add('/chinh-sach/relative-fallback')
            ->add('javascript:alert(1)')
            ->add('not-a-valid-url')
            ->add('')
            ->add($policy->fresh())
            ->render();

        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml);

        $entries = [];
        foreach ($xml->url as $urlNode) {
            $entries[(string) $urlNode->loc] = (string) $urlNode->lastmod;
        }

        $this->assertArrayHasKey(url('/chinh-sach/relative-fallback'), $entries);
        $this->assertArrayHasKey(url('/chinh-sach/chinh-sach-kiem-tra-lastmod'), $entries);
        $this->assertTrue(
            Carbon::parse($entries[url('/chinh-sach/chinh-sach-kiem-tra-lastmod')])->equalTo($updatedAt),
            'Sitemap lastmod should reflect updated_at rather than created_at'
        );
        $this->assertCount(2, $entries);
    }
}
