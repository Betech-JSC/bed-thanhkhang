<?php

namespace Tests\Feature;

use App\Models\AnalyticsEvent;
use App\Models\Post\Post;
use App\Models\Product\Product;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use JamstackVietnam\Core\Models\Admin;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected Admin $admin;

    protected function refreshDatabase()
    {
        if (
            config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.database') !== ':memory:'
        ) {
            $this->fail('SAFETY ABORT: RefreshDatabase is strictly restricted to sqlite :memory: only.');
        }

        $this->usingInMemoryDatabase()
            ? $this->refreshInMemoryDatabase()
            : $this->refreshTestDatabase();
    }

    protected function setUp(): void
    {
        parent::setUp();

        if (!Schema::hasTable('settings')) {
            $this->artisan('migrate', [
                '--path' => 'packages/bed-package-essentials/laravel-settings/src/migrations',
            ]);
        }

        if (!Schema::hasTable('posts')) {
            $this->artisan('migrate', ['--path' => 'database/migrations/blog']);
        }

        if (!Schema::hasTable('products')) {
            $this->artisan('migrate', ['--path' => 'database/migrations/product']);
        }

        if (!Schema::hasTable('analytics_events')) {
            $this->artisan('migrate', [
                '--path' => 'database/migrations/2026_12_14_000001_create_analytics_events_table.php',
            ]);
        }

        Cache::flush();

        $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'admin']);
        Gate::before(fn () => true);

        $this->admin = Admin::firstOrCreate(
            ['email' => 'admin_analytics_test@jamstackvietnam.com'],
            [
                'name' => 'Analytics Tester',
                'password' => bcrypt('secret123'),
                'status' => Admin::STATUS_ACTIVE,
            ]
        );
        $this->admin->assignRole($role);
    }

    public function test_page_view_tracking_dedup_and_bot_filter(): void
    {
        $browserUa = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 Chrome/120.0.0.0 Safari/537.36';

        // 1. Bot request should be ignored
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.10'])
            ->withHeader('User-Agent', 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)')
            ->get('/')
            ->assertStatus(200);

        $this->assertSame(0, AnalyticsEvent::where('event_type', AnalyticsEvent::EVENT_PAGE_VIEW)->count());

        // 2. Normal browser request should record 1 page_view
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.11'])
            ->withHeader('User-Agent', $browserUa)
            ->get('/')
            ->assertStatus(200);

        $this->assertSame(1, AnalyticsEvent::where('event_type', AnalyticsEvent::EVENT_PAGE_VIEW)->count());

        // 3. Same IP + UA within 15 minutes should be deduplicated
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.11'])
            ->withHeader('User-Agent', $browserUa)
            ->get('/')
            ->assertStatus(200);

        $this->assertSame(1, AnalyticsEvent::where('event_type', AnalyticsEvent::EVENT_PAGE_VIEW)->count());

        // 4. Different visitor IP should record another page_view
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.12'])
            ->withHeader('User-Agent', $browserUa)
            ->get('/')
            ->assertStatus(200);

        $this->assertSame(2, AnalyticsEvent::where('event_type', AnalyticsEvent::EVENT_PAGE_VIEW)->count());
    }

    public function test_product_view_tracking_increments_view_count_even_when_pdp_cached(): void
    {
        $product = Product::create([
            'status' => Product::STATUS_ACTIVE,
            'sku' => 'TK-TEST-001',
            'view_count' => 0,
        ]);

        DB::table('product_translations')->insert([
            'product_id' => $product->id,
            'locale' => 'vi',
            'title' => 'Xích bước thang cuốn T105',
            'slug' => 'xich-buoc-thang-cuon-t105',
            'seo_slug' => 'xich-buoc-thang-cuon-t105',
        ]);

        $browserUa = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/121.0.0.0 Safari/537.36';

        // First visit (populates product_show cache)
        $response = $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])
            ->withHeader('User-Agent', $browserUa)
            ->get('/san-pham/xich-buoc-thang-cuon-t105', ['Accept' => 'application/json']);

        $response->assertStatus(200);
        $json = $response->json();
        $this->assertArrayNotHasKey('view_count', $json['product'] ?? []);

        $this->assertSame(1, (int) $product->fresh()->view_count);
        $this->assertSame(1, AnalyticsEvent::where('event_type', AnalyticsEvent::EVENT_PRODUCT_VIEW)
            ->where('entity_id', $product->id)
            ->count());

        // Same visitor immediately -> deduped
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])
            ->withHeader('User-Agent', $browserUa)
            ->get('/san-pham/xich-buoc-thang-cuon-t105', ['Accept' => 'application/json'])
            ->assertStatus(200);

        $this->assertSame(1, (int) $product->fresh()->view_count);

        // Second visitor (hits product_show cache) -> MUST still record product_view & increment view_count
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.2'])
            ->withHeader('User-Agent', $browserUa)
            ->get('/san-pham/xich-buoc-thang-cuon-t105', ['Accept' => 'application/json'])
            ->assertStatus(200);

        $this->assertSame(2, (int) $product->fresh()->view_count);
        $this->assertSame(2, AnalyticsEvent::where('event_type', AnalyticsEvent::EVENT_PRODUCT_VIEW)
            ->where('entity_id', $product->id)
            ->count());
    }

    public function test_document_download_tracking_and_redirect(): void
    {
        $doc = Post::create([
            'status' => Post::STATUS_ACTIVE,
            'type' => Post::TYPE_DOCUMENT,
            'published_at' => now(),
            'download' => '/assets/docs/catalogue-t105.pdf',
        ]);

        DB::table('post_translations')->insert([
            'post_id' => $doc->id,
            'locale' => 'vi',
            'title' => 'Catalogue Linh Kiện Thang Cuốn 2026',
            'slug' => 'catalogue-linh-kien-thang-cuon-2026',
            'seo_slug' => 'catalogue-linh-kien-thang-cuon-2026',
        ]);

        $docWithoutFile = Post::create([
            'status' => Post::STATUS_ACTIVE,
            'type' => Post::TYPE_DOCUMENT,
            'published_at' => now(),
            'download' => null,
        ]);

        DB::table('post_translations')->insert([
            'post_id' => $docWithoutFile->id,
            'locale' => 'vi',
            'title' => 'Tài liệu chưa có file',
            'slug' => 'tai-lieu-chua-co-file',
            'seo_slug' => 'tai-lieu-chua-co-file',
        ]);

        // Library JSON exposes tracked download_url while preserving file_url
        $libResponse = $this->get('/tai-lieu/thu-vien?search=' . urlencode('Catalogue Linh Kiện Thang Cuốn 2026'), ['Accept' => 'application/json']);
        $libResponse->assertStatus(200);
        $docs = collect($libResponse->json('documents'))->keyBy('id');
        $this->assertTrue($docs->has($doc->id));
        $this->assertSame('/assets/docs/catalogue-t105.pdf', $docs[$doc->id]['file_url']);
        $this->assertSame('/documents/' . $doc->id . '/download', $docs[$doc->id]['download_url']);

        $libNoFileResponse = $this->get('/tai-lieu/thu-vien?search=' . urlencode('Tài liệu chưa có file'), ['Accept' => 'application/json']);
        $libNoFileResponse->assertStatus(200);
        $docsNoFile = collect($libNoFileResponse->json('documents'))->keyBy('id');
        $this->assertTrue($docsNoFile->has($docWithoutFile->id));
        $this->assertNull($docsNoFile[$docWithoutFile->id]['download_url']);

        $browserUa = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) Chrome/121.0.0.0 Safari/537.36';

        // Download redirects & logs 1 document_download (and NO page_view)
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.2.1'])
            ->withHeader('User-Agent', $browserUa)
            ->get('/documents/' . $doc->id . '/download')
            ->assertRedirect('/assets/docs/catalogue-t105.pdf');

        $this->assertSame(1, AnalyticsEvent::where('event_type', AnalyticsEvent::EVENT_DOCUMENT_DOWNLOAD)
            ->where('entity_id', $doc->id)
            ->count());

        // Same visitor within 2 min -> deduped
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.2.1'])
            ->withHeader('User-Agent', $browserUa)
            ->get('/documents/' . $doc->id . '/download')
            ->assertRedirect('/assets/docs/catalogue-t105.pdf');

        $this->assertSame(1, AnalyticsEvent::where('event_type', AnalyticsEvent::EVENT_DOCUMENT_DOWNLOAD)
            ->where('entity_id', $doc->id)
            ->count());

        // Document without file -> 404
        $this->get('/documents/' . $docWithoutFile->id . '/download')->assertStatus(404);
        // Non-existent document -> 404
        $this->get('/documents/999999/download')->assertStatus(404);
    }

    public function test_dashboard_analytics_aggregation_for_7d_30d_and_year(): void
    {
        $product = Product::create([
            'status' => Product::STATUS_ACTIVE,
            'sku' => 'TK-DASH-01',
            'view_count' => 3,
        ]);
        DB::table('product_translations')->insert([
            'product_id' => $product->id,
            'locale' => 'vi',
            'title' => 'Quạt công nghiệp BLDC',
            'slug' => 'quat-cong-nghiep-bldc',
            'seo_slug' => 'quat-cong-nghiep-bldc',
        ]);

        $doc = Post::create([
            'status' => Post::STATUS_ACTIVE,
            'type' => Post::TYPE_DOCUMENT,
            'published_at' => now(),
            'download' => '/assets/docs/bldc-brochure.pdf',
        ]);
        DB::table('post_translations')->insert([
            'post_id' => $doc->id,
            'locale' => 'vi',
            'title' => 'Brochure Quạt BLDC',
            'slug' => 'brochure-quat-bldc',
            'seo_slug' => 'brochure-quat-bldc',
        ]);

        $now = Carbon::now();
        $hash = str_repeat('a', 64);

        // Today events (within 7d, 30d, year)
        AnalyticsEvent::create([
            'event_type' => AnalyticsEvent::EVENT_PAGE_VIEW,
            'path' => '/san-pham',
            'title' => 'Sản phẩm Thành Khang',
            'locale' => 'vi',
            'visitor_hash' => $hash,
            'created_at' => $now->copy()->subMinutes(10),
        ]);
        AnalyticsEvent::create([
            'event_type' => AnalyticsEvent::EVENT_PAGE_VIEW,
            'path' => '/san-pham',
            'title' => 'Sản phẩm Thành Khang',
            'locale' => 'vi',
            'visitor_hash' => str_repeat('b', 64),
            'created_at' => $now->copy()->subDays(2),
        ]);
        AnalyticsEvent::create([
            'event_type' => AnalyticsEvent::EVENT_PRODUCT_VIEW,
            'entity_type' => AnalyticsEvent::ENTITY_PRODUCT,
            'entity_id' => $product->id,
            'path' => '/san-pham/quat-cong-nghiep-bldc',
            'title' => 'Quạt công nghiệp BLDC',
            'locale' => 'vi',
            'visitor_hash' => $hash,
            'created_at' => $now->copy()->subMinutes(5),
        ]);
        AnalyticsEvent::create([
            'event_type' => AnalyticsEvent::EVENT_DOCUMENT_DOWNLOAD,
            'entity_type' => AnalyticsEvent::ENTITY_DOCUMENT,
            'entity_id' => $doc->id,
            'path' => '/documents/' . $doc->id . '/download',
            'title' => 'Brochure Quạt BLDC',
            'locale' => 'vi',
            'visitor_hash' => $hash,
            'created_at' => $now->copy()->subMinutes(3),
        ]);

        // Previous 7d period event (10 days ago: outside 7d, inside 30d)
        AnalyticsEvent::create([
            'event_type' => AnalyticsEvent::EVENT_PAGE_VIEW,
            'path' => '/gioi-thieu',
            'title' => 'Giới thiệu',
            'locale' => 'vi',
            'visitor_hash' => str_repeat('c', 64),
            'created_at' => $now->copy()->subDays(10),
        ]);

        // Guest cannot access admin dashboard
        $this->get('/admin/dashboard')->assertStatus(302);

        // 1. 7d range
        Cache::flush();
        $res7d = $this->actingAs($this->admin, 'admin')->get('/admin/dashboard?analytics_range=7d');
        $res7d->assertStatus(200);
        $res7d->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('analytics.range', '7d')
            ->where('analytics.summary.page_views.total', 2)
            ->where('analytics.summary.page_views.today', 1)
            ->where('analytics.summary.page_views.growth', 100)
            ->where('analytics.summary.product_views.total', 1)
            ->where('analytics.summary.product_views.today', 1)
            ->where('analytics.summary.document_downloads.total', 1)
            ->where('analytics.summary.document_downloads.today', 1)
            ->has('analytics.trend.labels', 7)
            ->has('analytics.trend.page_views', 7)
            ->has('analytics.trend.product_views', 7)
            ->has('analytics.trend.document_downloads', 7)
            ->where('analytics.top_products.0.id', $product->id)
            ->where('analytics.top_products.0.slug', 'quat-cong-nghiep-bldc')
            ->where('analytics.top_products.0.count', 1)
            ->where('analytics.top_documents.0.id', $doc->id)
            ->where('analytics.top_documents.0.count', 1)
            ->where('analytics.top_pages.0.path', '/san-pham')
            ->where('analytics.top_pages.0.count', 2)
        );

        // 2. 30d range (includes the 10-days-ago page_view -> total 3)
        Cache::flush();
        $res30d = $this->actingAs($this->admin, 'admin')->get('/admin/dashboard?analytics_range=30d');
        $res30d->assertStatus(200);
        $res30d->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('analytics.range', '30d')
            ->where('analytics.summary.page_views.total', 3)
            ->has('analytics.trend.labels', 30)
            ->has('analytics.trend.page_views', 30)
        );

        // 3. year range (12 monthly buckets T1..T12)
        Cache::flush();
        $resYear = $this->actingAs($this->admin, 'admin')->get('/admin/dashboard?analytics_range=year');
        $resYear->assertStatus(200);
        $resYear->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('analytics.range', 'year')
            ->where('analytics.trend.labels.0', 'T1')
            ->where('analytics.trend.labels.11', 'T12')
            ->has('analytics.trend.labels', 12)
            ->has('analytics.trend.page_views', 12)
        );
    }
}
