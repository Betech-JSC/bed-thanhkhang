<?php

namespace App\Http\Controllers\Backend;

use App\Models\AnalyticsEvent;
use App\Models\Contact;
use App\Models\Order;
use App\Models\Post\Post;
use App\Models\Product\Product;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        if (!current_admin()->can('admin.dashboard.index')) {
            $permissions = current_admin()->getAllPermissions()->pluck('name')->toArray();
            foreach ($permissions as $perm) {
                if (\Illuminate\Support\Str::endsWith($perm, '.index')) {
                    $localizedRoute = current_locale() . '.' . $perm;
                    if (\Illuminate\Support\Facades\Route::has($localizedRoute)) {
                        return redirect()->route($localizedRoute);
                    } elseif (\Illuminate\Support\Facades\Route::has($perm)) {
                        return redirect()->route($perm);
                    }
                }
            }
            return abort(403);
        }

        $today = Carbon::today();
        $thisMonth = Carbon::now()->startOfMonth();
        $lastMonth = Carbon::now()->subMonth()->startOfMonth();
        $year = (int) ($request->get('year') ?? now()->year);

        // 1. Thống kê Yêu cầu báo giá B2B (CONTACT_FORM)
        $todayQuotes = 0;
        $thisMonthQuotes = 0;
        $lastMonthQuotes = 0;
        try {
            if (Schema::hasTable('contacts')) {
                $todayQuotes = Contact::where('type', 'CONTACT_FORM')
                    ->whereDate('created_at', $today)
                    ->count();

                $thisMonthQuotes = Contact::where('type', 'CONTACT_FORM')
                    ->where('created_at', '>=', $thisMonth)
                    ->count();

                $lastMonthQuotes = Contact::where('type', 'CONTACT_FORM')
                    ->whereBetween('created_at', [$lastMonth, $thisMonth])
                    ->count();
            }
        } catch (\Throwable $e) {
            report($e);
        }

        // 2. Thống kê Đơn hàng (Order nếu có)
        $todayOrders = 0;
        $thisMonthOrders = 0;
        $lastMonthOrders = 0;
        try {
            if (class_exists(Order::class) && Schema::hasTable('orders')) {
                $todayOrders = Order::whereDate('created_at', $today)->count();
                $thisMonthOrders = Order::where('created_at', '>=', $thisMonth)->count();
                $lastMonthOrders = Order::whereBetween('created_at', [$lastMonth, $thisMonth])->count();
            }
        } catch (\Throwable $e) {
            report($e);
        }

        // 3. Tính toán Hiệu suất & Dự báo
        $daysInMonth = Carbon::now()->daysInMonth;
        $dayOfMonth = Carbon::now()->day;

        $forecastQuotes = $dayOfMonth > 0 ? (int) round(($thisMonthQuotes / $dayOfMonth) * $daysInMonth) : 0;
        $quoteGrowth = $lastMonthQuotes > 0 ? (($thisMonthQuotes - $lastMonthQuotes) / $lastMonthQuotes) * 100 : 0;
        $orderGrowth = $lastMonthOrders > 0 ? (($thisMonthOrders - $lastMonthOrders) / $lastMonthOrders) * 100 : 0;
        $conversionRate = $thisMonthQuotes > 0 ? ($thisMonthOrders / $thisMonthQuotes) * 100 : 0;

        // 4. Cơ cấu Nhu cầu kỹ thuật B2B quan tâm
        $serviceStats = $this->getServiceDistribution($year);

        // 5. Thống kê Báo giá theo tháng trong năm
        $quoteStats = $this->getQuoteStats($year);

        // 6. Danh sách Yêu cầu báo giá gần đây
        $recentQuotes = collect();
        try {
            if (Schema::hasTable('contacts')) {
                $recentQuotes = Contact::where('type', 'CONTACT_FORM')
                    ->latest('id')
                    ->take(8)
                    ->get()
                    ->map(function ($c) {
                        $d = $c->data ?? [];
                        if (!is_array($d)) {
                            $d = [];
                        }
                        $name = $d['Họ và tên'] ?? $d['Họ tên'] ?? $d['name'] ?? $d['full_name'] ?? 'Khách hàng';
                        $phone = $d['Số điện thoại'] ?? $d['Số ĐT'] ?? $d['phone'] ?? $d['telephone'] ?? '-';
                        $email = $d['Email'] ?? $d['email'] ?? ($c->data_contact->email ?? '-');
                        $service = $d['Dịch vụ quan tâm'] ?? $d['Dịch vụ'] ?? ($d['Service']['title'] ?? null) ?? $d['service'] ?? 'Tư vấn kỹ thuật';
                        if (is_array($service)) {
                            $service = $service['title'] ?? 'Tư vấn kỹ thuật';
                        }

                        $hasCad = !empty($c->images) || !empty($d['File đính kèm']) || !empty($d['files']);

                        return [
                            'id' => $c->id,
                            'name' => $name,
                            'phone' => $phone,
                            'email' => $email,
                            'service' => $service,
                            'status' => $c->status,
                            'formatted_status' => $c->formatted_status ?: 'Mới',
                            'has_cad' => $hasCad,
                            'created_at' => $c->created_at ? $c->created_at->format('d/m/Y H:i') : '-',
                        ];
                    });
            }
        } catch (\Throwable $e) {
            report($e);
        }

        $dashboard = [
            'today_quote_count' => $todayQuotes,
            'today_order_count' => $todayOrders,
            'quote_stats' => $quoteStats,
            'service_distribution' => $serviceStats,
            'recent_quotes' => $recentQuotes,
            'metrics' => [
                'this_month_quotes' => $thisMonthQuotes,
                'forecast_quotes' => $forecastQuotes,
                'quote_growth' => round($quoteGrowth, 1),
                'this_month_orders' => $thisMonthOrders,
                'order_growth' => round($orderGrowth, 1),
                'conversion_rate' => round($conversionRate, 1),
                'last_month_quotes' => $lastMonthQuotes,
            ],
        ];

        $analyticsRange = (string) $request->query('analytics_range', '30d');
        if (!in_array($analyticsRange, ['7d', '30d', 'year'], true)) {
            $analyticsRange = '30d';
        }

        $analytics = Cache::remember(
            "admin_dashboard_analytics_{$analyticsRange}_{$year}",
            60,
            fn () => $this->getAnalyticsData($analyticsRange, $year)
        );

        return Inertia::render('Dashboard', [
            'dashboard' => $dashboard,
            'analytics' => $analytics,
        ]);
    }

    /**
     * Thống kê số lượng báo giá theo từng tháng trong năm
     */
    private function getQuoteStats(int $year): array
    {
        $base = collect();
        try {
            if (Schema::hasTable('contacts')) {
                $base = Contact::where('type', 'CONTACT_FORM')
                    ->whereYear('created_at', $year)
                    ->orderBy('created_at')
                    ->get();
            }
        } catch (\Throwable $e) {
            report($e);
        }

        $labels = array_map(fn($m) => sprintf('T%02d', $m), range(1, 12));
        $fullLabels = array_map(fn($m) => sprintf('Tháng %d', $m), range(1, 12));

        $groups = $base->groupBy(fn($c) => sprintf('T%02d', $c->created_at->month));

        $totalByPeriod = [];
        foreach ($labels as $label) {
            $totalByPeriod[$label] = isset($groups[$label]) ? $groups[$label]->count() : 0;
        }

        return [
            'labels' => $labels,
            'fullLabels' => $fullLabels,
            'totalByPeriod' => $totalByPeriod,
            'total' => $base->count(),
        ];
    }

    /**
     * Phân loại cơ cấu nhu cầu kỹ thuật B2B theo từ khóa
     */
    private function getServiceDistribution(int $year): array
    {
        $contacts = collect();
        try {
            if (Schema::hasTable('contacts')) {
                $contacts = Contact::where('type', 'CONTACT_FORM')
                    ->whereYear('created_at', $year)
                    ->get();
            }
        } catch (\Throwable $e) {
            report($e);
        }

        $distribution = [
            'Linh kiện thang cuốn & Thang nâng' => 0,
            'Xích tải & Băng tải công nghiệp' => 0,
            'Quạt BLDC & Tiết kiệm điện' => 0,
            'Tư vấn kỹ thuật khác' => 0,
        ];

        foreach ($contacts as $contact) {
            $category = $this->classifyService($contact);
            $distribution[$category] = ($distribution[$category] ?? 0) + 1;
        }

        $total = array_sum($distribution);
        $percentages = [];
        foreach ($distribution as $key => $count) {
            $percentages[$key] = $total > 0 ? round(($count / $total) * 100, 1) : 0;
        }

        return [
            'counts' => $distribution,
            'percentages' => $percentages,
            'total' => $total,
        ];
    }

    private function classifyService(Contact $contact): string
    {
        $data = $contact->data ?? [];
        if (!is_array($data)) {
            return 'Tư vấn kỹ thuật khác';
        }

        $text = ($data['Dịch vụ quan tâm'] ?? '') . ' ' .
                ($data['Dịch vụ'] ?? '') . ' ' .
                ($data['Service']['title'] ?? '') . ' ' .
                ($data['service'] ?? '') . ' ' .
                ($data['Nội dung cần hỗ trợ'] ?? '') . ' ' .
                ($data['note'] ?? '') . ' ' .
                ($data['customer_note'] ?? '');
        $text = mb_strtolower($text);

        if (preg_match('/thang cuốn|escalator|thang nâng|bãi đỗ xe|tay vịn|bậc thang/u', $text)) {
            return 'Linh kiện thang cuốn & Thang nâng';
        }
        if (preg_match('/xích|chain|băng tải|conveyor|hành lý|đóng gói/u', $text)) {
            return 'Xích tải & Băng tải công nghiệp';
        }
        if (preg_match('/quạt|bldc|hvls|tiết kiệm điện/u', $text)) {
            return 'Quạt BLDC & Tiết kiệm điện';
        }

        return 'Tư vấn kỹ thuật khác';
    }

    public function userGuide()
    {
        return Inertia::render('UserGuide');
    }

    private function getAnalyticsData(string $range, int $year): array
    {
        $now = Carbon::now();
        $todayStart = $now->copy()->startOfDay();
        $todayEnd = $now->copy()->endOfDay();

        if ($range === '7d') {
            $start = $todayStart->copy()->subDays(6);
            $end = $todayEnd->copy();
            $prevStart = $start->copy()->subDays(7);
            $prevEnd = $start->copy()->subSecond();
        } elseif ($range === 'year') {
            $start = Carbon::create($year, 1, 1)->startOfDay();
            $end = Carbon::create($year, 12, 31)->endOfDay();
            $prevStart = Carbon::create($year - 1, 1, 1)->startOfDay();
            $prevEnd = Carbon::create($year - 1, 12, 31)->endOfDay();
        } else {
            $range = '30d';
            $start = $todayStart->copy()->subDays(29);
            $end = $todayEnd->copy();
            $prevStart = $start->copy()->subDays(30);
            $prevEnd = $start->copy()->subSecond();
        }

        $labels = [];
        $bucketKeys = [];
        if ($range === 'year') {
            for ($m = 1; $m <= 12; $m++) {
                $labels[] = 'T' . $m;
                $bucketKeys[] = (string) $m;
            }
        } else {
            $cursor = $start->copy();
            while ($cursor->lte($todayStart)) {
                $labels[] = $cursor->format('d/m');
                $bucketKeys[] = $cursor->format('Y-m-d');
                $cursor->addDay();
            }
        }

        $zeroSeries = array_fill(0, count($labels), 0);
        $emptyResult = [
            'range' => $range,
            'summary' => [
                'page_views' => ['total' => 0, 'today' => 0, 'growth' => 0.0],
                'product_views' => ['total' => 0, 'today' => 0, 'growth' => 0.0],
                'document_downloads' => ['total' => 0, 'today' => 0, 'growth' => 0.0],
            ],
            'trend' => [
                'labels' => $labels,
                'page_views' => $zeroSeries,
                'product_views' => $zeroSeries,
                'document_downloads' => $zeroSeries,
            ],
            'top_products' => [],
            'top_documents' => [],
            'top_pages' => [],
        ];

        try {
            if (!Schema::hasTable('analytics_events')) {
                return $emptyResult;
            }

            $eventTypes = [
                'page_views' => AnalyticsEvent::EVENT_PAGE_VIEW,
                'product_views' => AnalyticsEvent::EVENT_PRODUCT_VIEW,
                'document_downloads' => AnalyticsEvent::EVENT_DOCUMENT_DOWNLOAD,
            ];

            $currentCounts = AnalyticsEvent::query()
                ->select('event_type', DB::raw('COUNT(*) as cnt'))
                ->whereBetween('created_at', [$start, $end])
                ->groupBy('event_type')
                ->pluck('cnt', 'event_type')
                ->all();

            $prevCounts = AnalyticsEvent::query()
                ->select('event_type', DB::raw('COUNT(*) as cnt'))
                ->whereBetween('created_at', [$prevStart, $prevEnd])
                ->groupBy('event_type')
                ->pluck('cnt', 'event_type')
                ->all();

            $todayCounts = AnalyticsEvent::query()
                ->select('event_type', DB::raw('COUNT(*) as cnt'))
                ->whereBetween('created_at', [$todayStart, $todayEnd])
                ->groupBy('event_type')
                ->pluck('cnt', 'event_type')
                ->all();

            $summary = [];
            foreach ($eventTypes as $metricKey => $eventType) {
                $total = (int) ($currentCounts[$eventType] ?? 0);
                $prevTotal = (int) ($prevCounts[$eventType] ?? 0);
                $today = (int) ($todayCounts[$eventType] ?? 0);

                if ($prevTotal > 0) {
                    $growth = round((($total - $prevTotal) / $prevTotal) * 100, 1);
                } else {
                    $growth = $total > 0 ? 100.0 : 0.0;
                }

                $summary[$metricKey] = [
                    'total' => $total,
                    'today' => $today,
                    'growth' => $growth,
                ];
            }

            // Trend series
            $bucketIndex = array_flip($bucketKeys);
            $trendData = [
                AnalyticsEvent::EVENT_PAGE_VIEW => $zeroSeries,
                AnalyticsEvent::EVENT_PRODUCT_VIEW => $zeroSeries,
                AnalyticsEvent::EVENT_DOCUMENT_DOWNLOAD => $zeroSeries,
            ];

            $events = AnalyticsEvent::query()
                ->whereBetween('created_at', [$start, $end])
                ->get(['event_type', 'created_at']);

            foreach ($events as $event) {
                if (!isset($trendData[$event->event_type]) || !$event->created_at) {
                    continue;
                }
                $key = $range === 'year'
                    ? (string) $event->created_at->month
                    : $event->created_at->format('Y-m-d');

                if (isset($bucketIndex[$key])) {
                    $trendData[$event->event_type][$bucketIndex[$key]]++;
                }
            }

            // Top 5 Products
            $topProductRows = AnalyticsEvent::query()
                ->select('entity_id', DB::raw('COUNT(*) as cnt'), DB::raw('MAX(title) as fallback_title'))
                ->where('event_type', AnalyticsEvent::EVENT_PRODUCT_VIEW)
                ->whereNotNull('entity_id')
                ->whereBetween('created_at', [$start, $end])
                ->groupBy('entity_id')
                ->orderByDesc('cnt')
                ->limit(5)
                ->get();

            $productIds = $topProductRows->pluck('entity_id')->filter()->all();
            $productsById = (!empty($productIds) && Schema::hasTable('products'))
                ? Product::query()->with('translations')->whereIn('id', $productIds)->get()->keyBy('id')
                : collect();

            $topProducts = $topProductRows->map(function ($row) use ($productsById) {
                $id = (int) $row->entity_id;
                $product = $productsById->get($id);
                $title = $product?->title ?: ($row->fallback_title ?: ('#' . $id));
                $slug = $product ? ($product->seo_slug ?: $product->slug ?: null) : null;

                return [
                    'id' => $id,
                    'title' => (string) $title,
                    'slug' => $slug !== null && trim((string) $slug) !== '' ? (string) $slug : null,
                    'count' => (int) $row->cnt,
                ];
            })->values()->all();

            // Top 5 Documents
            $topDocRows = AnalyticsEvent::query()
                ->select('entity_id', DB::raw('COUNT(*) as cnt'), DB::raw('MAX(title) as fallback_title'))
                ->where('event_type', AnalyticsEvent::EVENT_DOCUMENT_DOWNLOAD)
                ->whereNotNull('entity_id')
                ->whereBetween('created_at', [$start, $end])
                ->groupBy('entity_id')
                ->orderByDesc('cnt')
                ->limit(5)
                ->get();

            $docIds = $topDocRows->pluck('entity_id')->filter()->all();
            $docsById = (!empty($docIds) && Schema::hasTable('posts'))
                ? Post::query()->with('translations')->whereIn('id', $docIds)->get()->keyBy('id')
                : collect();

            $topDocuments = $topDocRows->map(function ($row) use ($docsById) {
                $id = (int) $row->entity_id;
                $doc = $docsById->get($id);
                $title = $doc?->title ?: ($row->fallback_title ?: ('#' . $id));

                return [
                    'id' => $id,
                    'title' => (string) $title,
                    'count' => (int) $row->cnt,
                ];
            })->values()->all();

            // Top 5 Pages
            $topPages = AnalyticsEvent::query()
                ->select('path', DB::raw('MAX(title) as page_title'), DB::raw('COUNT(*) as cnt'))
                ->where('event_type', AnalyticsEvent::EVENT_PAGE_VIEW)
                ->whereBetween('created_at', [$start, $end])
                ->groupBy('path')
                ->orderByDesc('cnt')
                ->limit(5)
                ->get()
                ->map(fn ($row) => [
                    'path' => (string) $row->path,
                    'title' => $row->page_title !== null && trim((string) $row->page_title) !== ''
                        ? (string) $row->page_title
                        : null,
                    'count' => (int) $row->cnt,
                ])
                ->values()
                ->all();

            return [
                'range' => $range,
                'summary' => $summary,
                'trend' => [
                    'labels' => $labels,
                    'page_views' => $trendData[AnalyticsEvent::EVENT_PAGE_VIEW],
                    'product_views' => $trendData[AnalyticsEvent::EVENT_PRODUCT_VIEW],
                    'document_downloads' => $trendData[AnalyticsEvent::EVENT_DOCUMENT_DOWNLOAD],
                ],
                'top_products' => $topProducts,
                'top_documents' => $topDocuments,
                'top_pages' => $topPages,
            ];
        } catch (\Throwable $e) {
            report($e);

            return $emptyResult;
        }
    }
}
