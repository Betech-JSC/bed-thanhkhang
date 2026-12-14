<template>
    <Head title="Bảng điều khiển - Thành Khang" />
    <div class="px-6 py-8 bg-[#FAFAFA] min-h-screen">
        <!-- Dashboard Header -->
        <div class="flex flex-wrap items-center justify-between gap-4 mb-8">
            <div>
                <h2 class="text-2xl font-bold text-[#00284B] flex items-center gap-2">
                    <span class="w-2.5 h-6 bg-[#005EA4] rounded-full inline-block"></span>
                    Bảng điều khiển Thành Khang
                </h2>
                <p class="text-slate-500 text-sm mt-1">
                    Tổng quan hiệu suất yêu cầu báo giá kỹ thuật (RFQ), cơ cấu thiết bị phụ tùng công nghiệp và đơn hàng.
                </p>
            </div>
            <div class="flex items-center gap-3">
                <Link
                    :href="route('admin.user-guide.index')"
                    class="inline-flex items-center gap-2 px-3.5 py-2.5 bg-white hover:bg-slate-50 text-slate-700 hover:text-[#005EA4] font-semibold text-sm rounded-xl border border-slate-200 shadow-sm transition-all"
                >
                    <i class="pi pi-book text-[#005EA4]"></i>
                    <span>Hướng dẫn sử dụng CMS</span>
                </Link>
                <div class="text-right bg-white px-4 py-2.5 rounded-xl border border-slate-200 shadow-sm">
                    <div class="text-xs font-bold text-slate-400 uppercase tracking-wider">Hôm nay</div>
                    <div class="text-slate-700 font-bold text-sm">
                        {{ toDate(new Date(), 'dddd, DD/MM/YYYY') }}
                    </div>
                </div>
            </div>
        </div>

        <!-- 4 Metric Cards -->
        <h3 class="text-xs font-black text-slate-400 uppercase tracking-[2px] mb-4 flex items-center gap-2">
            <span class="w-8 h-[2px] bg-slate-200"></span>
            Hiệu suất &amp; Chỉ số Báo giá Tháng {{ new Date().getMonth() + 1 }}
        </h3>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <!-- Metric 1: Báo giá hôm nay -->
            <div class="metric-card">
                <div class="metric-header">
                    <span class="metric-title">Báo giá hôm nay</span>
                    <div class="w-8 h-8 rounded-lg bg-[#EDF6FF] text-[#005EA4] flex items-center justify-center">
                        <i class="pi pi-send text-sm"></i>
                    </div>
                </div>
                <div class="metric-value text-[#005EA4]">
                    {{ todayQuote }}
                    <span class="text-xs font-normal text-slate-400">/ yêu cầu</span>
                </div>
                <div class="metric-footer">
                    <span class="text-slate-500">
                        {{ metrics.this_month_quotes }} yêu cầu trong tháng
                    </span>
                </div>
            </div>

            <!-- Metric 2: Dự báo RFQ tháng -->
            <div class="metric-card">
                <div class="metric-header">
                    <span class="metric-title">Dự báo báo giá tháng</span>
                    <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-500 flex items-center justify-center">
                        <i class="pi pi-bolt text-sm"></i>
                    </div>
                </div>
                <div class="metric-value">
                    {{ metrics.forecast_quotes }}
                    <span class="text-xs font-normal text-slate-400">/ dự kiến</span>
                </div>
                <div class="metric-footer">
                    <span class="text-slate-500">
                        Hiện có: <strong class="text-slate-700">{{ metrics.this_month_quotes }}</strong>
                    </span>
                </div>
                <div class="w-full bg-slate-100 h-1.5 rounded-full mt-3 overflow-hidden">
                    <div
                        class="bg-amber-400 h-full transition-all duration-1000"
                        :style="{
                            width:
                                Math.min(
                                    (metrics.this_month_quotes / Math.max(metrics.forecast_quotes, 1)) * 100,
                                    100
                                ) + '%',
                        }"
                    ></div>
                </div>
            </div>

            <!-- Metric 3: Tăng trưởng Báo giá MoM -->
            <div class="metric-card">
                <div class="metric-header">
                    <span class="metric-title">Tăng trưởng Báo giá</span>
                    <div
                        class="w-8 h-8 rounded-lg flex items-center justify-center"
                        :class="metrics.quote_growth >= 0 ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600'"
                    >
                        <i class="pi pi-chart-line text-sm"></i>
                    </div>
                </div>
                <div
                    class="metric-value"
                    :class="metrics.quote_growth >= 0 ? 'text-emerald-600' : 'text-rose-600'"
                >
                    {{ metrics.quote_growth > 0 ? '+' : '' }}{{ metrics.quote_growth }}%
                </div>
                <div class="metric-footer">
                    <span class="text-slate-400 text-[10px] uppercase">
                        So với tháng trước ({{ metrics.last_month_quotes }} yêu cầu)
                    </span>
                </div>
            </div>

            <!-- Metric 4: Tỉ lệ chuyển đổi & Đơn hàng -->
            <div class="metric-card">
                <div class="metric-header">
                    <span class="metric-title">Đơn hàng Cửa hàng</span>
                    <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
                        <i class="pi pi-shopping-bag text-sm"></i>
                    </div>
                </div>
                <div class="metric-value text-indigo-600">
                    {{ metrics.this_month_orders }}
                    <span class="text-xs font-normal text-slate-400">/ đơn tháng này</span>
                </div>
                <div class="metric-footer">
                    <span class="text-slate-500">
                        Tỉ lệ chuyển đổi: <strong class="text-slate-700">{{ metrics.conversion_rate }}%</strong>
                    </span>
                </div>
            </div>
        </div>

        <!-- Charts Grid (12 cols) -->
        <div class="grid grid-cols-12 gap-6 mb-8">
            <!-- Main Chart: Quote RFQ Trend -->
            <div class="col-span-12 lg:col-span-8">
                <div class="dashboard-card h-full">
                    <div class="card-header">
                        <div class="flex items-center gap-2">
                            <span class="header-icon bg-[#EDF6FF] text-[#005EA4]">
                                <i class="pi pi-chart-bar"></i>
                            </span>
                            <span class="font-bold uppercase tracking-tight">
                                YÊU CẦU BÁO GIÁ KỸ THUẬT (RFQ) NĂM {{ filterYear }}
                            </span>
                        </div>
                        <div class="filter-group">
                            <span class="text-xs text-slate-400 font-semibold">Năm:</span>
                            <select v-model="filterYear" @change="onYearChange" class="premium-select">
                                <option v-for="y in yearOptions" :key="y" :value="y">{{ y }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="card-body">
                        <div class="h-[360px]">
                            <Chart
                                v-if="quoteChartData.labels?.length"
                                type="bar"
                                :data="quoteChartData"
                                :options="quoteChartOptions"
                                class="h-full w-full"
                            />
                            <div v-else class="empty-chart">
                                <i class="pi pi-database mb-2 text-2xl text-slate-300"></i>
                                <p>Chưa có dữ liệu báo giá cho năm {{ filterYear }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Side Chart: Service Distribution -->
            <div class="col-span-12 lg:col-span-4">
                <div class="dashboard-card h-full flex flex-col justify-between">
                    <div>
                        <div class="card-header">
                            <div class="flex items-center gap-2">
                                <span class="header-icon bg-cyan-100 text-cyan-700">
                                    <i class="pi pi-chart-pie"></i>
                                </span>
                                <span class="font-bold uppercase tracking-tight">CƠ CẤU THIẾT BỊ & PHỤ TÙNG CÔNG NGHIỆP</span>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="h-[230px] flex items-center justify-center">
                                <Chart
                                    v-if="servicePieData.labels?.length"
                                    type="doughnut"
                                    :data="servicePieData"
                                    :options="servicePieOptions"
                                    class="h-full w-full"
                                    aria-label="Cơ cấu thiết bị và phụ tùng công nghiệp"
                                />
                                <div v-else class="empty-chart">
                                    <p>Chưa có dữ liệu dịch vụ</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Breakdown Table -->
                    <div class="px-6 pb-6 pt-2 border-t border-slate-100 space-y-2.5">
                        <div
                            v-for="(color, name) in serviceColors"
                            :key="name"
                            class="flex items-center justify-between text-xs"
                        >
                            <div class="flex items-center gap-2">
                                <span class="w-3 h-3 rounded-full" :style="{ backgroundColor: color }"></span>
                                <span class="font-medium text-slate-700">{{ name }}</span>
                            </div>
                            <div class="font-bold text-slate-800">
                                {{ servicePercentages[name] || 0 }}%
                                <span class="text-slate-400 font-normal">({{ serviceCounts[name] || 0 }})</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Analytics Section: Thống kê Truy cập & Tải tài liệu -->
        <div class="mb-8">
            <div class="flex flex-wrap items-center justify-between gap-4 mb-4">
                <div>
                    <h3 class="text-xs font-black text-slate-400 uppercase tracking-[2px] flex items-center gap-2">
                        <span class="w-8 h-[2px] bg-slate-200"></span>
                        Thống kê Truy cập &amp; Tải tài liệu
                    </h3>
                    <p class="text-slate-500 text-xs mt-1 ml-10">
                        Dữ liệu ghi nhận trực tiếp trên website
                    </p>
                </div>
                <div class="filter-group">
                    <span class="text-xs text-slate-400 font-semibold">Khoảng thời gian:</span>
                    <select
                        v-model="selectedAnalyticsRange"
                        @change="onAnalyticsRangeChange"
                        class="premium-select"
                        aria-label="Chọn khoảng thời gian thống kê truy cập"
                    >
                        <option value="7d">7 ngày qua</option>
                        <option value="30d">30 ngày qua</option>
                        <option value="year">Theo năm ({{ filterYear }})</option>
                    </select>
                </div>
            </div>

            <!-- 3 Analytics KPI Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                <!-- KPI 1: Lượt nhấp / xem trang -->
                <div class="metric-card">
                    <div class="metric-header">
                        <span class="metric-title">Lượt nhấp / xem trang</span>
                        <div class="w-8 h-8 rounded-lg bg-[#EDF6FF] text-[#005EA4] flex items-center justify-center">
                            <i class="pi pi-globe text-sm"></i>
                        </div>
                    </div>
                    <div class="metric-value text-[#005EA4]">
                        {{ formatCount(analyticsSummary.page_views.total) }}
                        <span class="text-xs font-normal text-slate-400">/ lượt</span>
                    </div>
                    <div class="metric-footer flex items-center justify-between gap-2">
                        <span class="text-slate-500">
                            Hôm nay:
                            <strong class="text-slate-700">+{{ formatCount(analyticsSummary.page_views.today) }}</strong>
                        </span>
                        <span
                            class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold"
                            :class="getGrowthBadgeClass(analyticsSummary.page_views.growth)"
                        >
                            {{ formatGrowth(analyticsSummary.page_views.growth) }}
                        </span>
                    </div>
                </div>

                <!-- KPI 2: Lượt xem sản phẩm -->
                <div class="metric-card">
                    <div class="metric-header">
                        <span class="metric-title">Lượt xem sản phẩm</span>
                        <div class="w-8 h-8 rounded-lg bg-cyan-50 text-cyan-600 flex items-center justify-center">
                            <i class="pi pi-box text-sm"></i>
                        </div>
                    </div>
                    <div class="metric-value text-cyan-700">
                        {{ formatCount(analyticsSummary.product_views.total) }}
                        <span class="text-xs font-normal text-slate-400">/ lượt</span>
                    </div>
                    <div class="metric-footer flex items-center justify-between gap-2">
                        <span class="text-slate-500">
                            Hôm nay:
                            <strong class="text-slate-700">+{{ formatCount(analyticsSummary.product_views.today) }}</strong>
                        </span>
                        <span
                            class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold"
                            :class="getGrowthBadgeClass(analyticsSummary.product_views.growth)"
                        >
                            {{ formatGrowth(analyticsSummary.product_views.growth) }}
                        </span>
                    </div>
                </div>

                <!-- KPI 3: Lượt tải tài liệu -->
                <div class="metric-card">
                    <div class="metric-header">
                        <span class="metric-title">Lượt tải tài liệu</span>
                        <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                            <i class="pi pi-download text-sm"></i>
                        </div>
                    </div>
                    <div class="metric-value text-emerald-600">
                        {{ formatCount(analyticsSummary.document_downloads.total) }}
                        <span class="text-xs font-normal text-slate-400">/ lượt</span>
                    </div>
                    <div class="metric-footer flex items-center justify-between gap-2">
                        <span class="text-slate-500">
                            Hôm nay:
                            <strong class="text-slate-700">+{{ formatCount(analyticsSummary.document_downloads.today) }}</strong>
                        </span>
                        <span
                            class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold"
                            :class="getGrowthBadgeClass(analyticsSummary.document_downloads.growth)"
                        >
                            {{ formatGrowth(analyticsSummary.document_downloads.growth) }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Analytics Trend Chart -->
            <div class="dashboard-card mb-6">
                <div class="card-header">
                    <div class="flex items-center gap-2">
                        <span class="header-icon bg-[#EDF6FF] text-[#005EA4]">
                            <i class="pi pi-chart-line"></i>
                        </span>
                        <span class="font-bold uppercase tracking-tight">
                            XU HƯỚNG TRUY CẬP, XEM SẢN PHẨM &amp; TẢI TÀI LIỆU
                        </span>
                    </div>
                    <span class="text-xs font-semibold text-slate-400">
                        {{ analyticsRangeLabel }}
                    </span>
                </div>
                <div class="card-body">
                    <div class="h-[320px]">
                        <Chart
                            v-if="hasAnalyticsTrendData"
                            type="line"
                            :data="analyticsTrendChartData"
                            :options="analyticsTrendChartOptions"
                            class="h-full w-full"
                            aria-label="Biểu đồ xu hướng truy cập, xem sản phẩm và tải tài liệu"
                        />
                        <div v-else class="empty-chart">
                            <i class="pi pi-chart-line mb-2 text-2xl text-slate-300"></i>
                            <p>Chưa có dữ liệu trong khoảng thời gian này</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Top 3 Compact Tables -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Table 1: Top Sản phẩm xem nhiều -->
                <div class="dashboard-card flex flex-col">
                    <div class="card-header">
                        <div class="flex items-center gap-2">
                            <span class="header-icon bg-cyan-50 text-cyan-700">
                                <i class="pi pi-box"></i>
                            </span>
                            <span class="font-bold uppercase tracking-tight">Top Sản phẩm xem nhiều</span>
                        </div>
                    </div>
                    <div class="overflow-x-auto flex-1">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-100 text-[11px] font-bold uppercase text-slate-400 tracking-wider">
                                    <th class="py-2.5 px-4 w-12">#</th>
                                    <th class="py-2.5 px-3">Sản phẩm</th>
                                    <th class="py-2.5 px-4 text-right whitespace-nowrap">Lượt xem</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-xs">
                                <tr
                                    v-for="(item, index) in topProducts"
                                    :key="item.id || item.slug || index"
                                    class="hover:bg-slate-50/80 transition-colors"
                                >
                                    <td class="py-3 px-4 font-bold text-slate-400">
                                        <span
                                            class="inline-flex items-center justify-center w-5 h-5 rounded-full text-[10px]"
                                            :class="getRankBadgeClass(index)"
                                        >
                                            {{ index + 1 }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-3">
                                        <div class="font-semibold text-slate-700 line-clamp-2" :title="item.title">
                                            {{ item.title || item.slug || '-' }}
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 text-right whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-cyan-50 text-cyan-700">
                                            {{ formatCount(item.count) }}
                                        </span>
                                    </td>
                                </tr>
                                <tr v-if="!topProducts.length">
                                    <td colspan="3" class="py-8 px-4 text-center text-slate-400 text-xs italic">
                                        Chưa có dữ liệu trong khoảng thời gian này
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Table 2: Top Tài liệu tải nhiều -->
                <div class="dashboard-card flex flex-col">
                    <div class="card-header">
                        <div class="flex items-center gap-2">
                            <span class="header-icon bg-emerald-50 text-emerald-700">
                                <i class="pi pi-file-pdf"></i>
                            </span>
                            <span class="font-bold uppercase tracking-tight">Top Tài liệu tải nhiều</span>
                        </div>
                    </div>
                    <div class="overflow-x-auto flex-1">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-100 text-[11px] font-bold uppercase text-slate-400 tracking-wider">
                                    <th class="py-2.5 px-4 w-12">#</th>
                                    <th class="py-2.5 px-3">Tài liệu</th>
                                    <th class="py-2.5 px-4 text-right whitespace-nowrap">Lượt tải</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-xs">
                                <tr
                                    v-for="(item, index) in topDocuments"
                                    :key="item.id || index"
                                    class="hover:bg-slate-50/80 transition-colors"
                                >
                                    <td class="py-3 px-4 font-bold text-slate-400">
                                        <span
                                            class="inline-flex items-center justify-center w-5 h-5 rounded-full text-[10px]"
                                            :class="getRankBadgeClass(index)"
                                        >
                                            {{ index + 1 }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-3">
                                        <div class="font-semibold text-slate-700 line-clamp-2" :title="item.title">
                                            {{ item.title || '-' }}
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 text-right whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700">
                                            {{ formatCount(item.count) }}
                                        </span>
                                    </td>
                                </tr>
                                <tr v-if="!topDocuments.length">
                                    <td colspan="3" class="py-8 px-4 text-center text-slate-400 text-xs italic">
                                        Chưa có dữ liệu trong khoảng thời gian này
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Table 3: Top Trang truy cập nhiều -->
                <div class="dashboard-card flex flex-col">
                    <div class="card-header">
                        <div class="flex items-center gap-2">
                            <span class="header-icon bg-[#EDF6FF] text-[#005EA4]">
                                <i class="pi pi-compass"></i>
                            </span>
                            <span class="font-bold uppercase tracking-tight">Top Trang truy cập nhiều</span>
                        </div>
                    </div>
                    <div class="overflow-x-auto flex-1">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-100 text-[11px] font-bold uppercase text-slate-400 tracking-wider">
                                    <th class="py-2.5 px-4 w-12">#</th>
                                    <th class="py-2.5 px-3">Trang</th>
                                    <th class="py-2.5 px-4 text-right whitespace-nowrap">Lượt nhấp</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-xs">
                                <tr
                                    v-for="(item, index) in topPages"
                                    :key="item.path || index"
                                    class="hover:bg-slate-50/80 transition-colors"
                                >
                                    <td class="py-3 px-4 font-bold text-slate-400">
                                        <span
                                            class="inline-flex items-center justify-center w-5 h-5 rounded-full text-[10px]"
                                            :class="getRankBadgeClass(index)"
                                        >
                                            {{ index + 1 }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-3 min-w-0">
                                        <div
                                            class="font-semibold text-slate-700 truncate max-w-[200px]"
                                            :title="item.title || item.path"
                                        >
                                            {{ item.title || item.path || '/' }}
                                        </div>
                                        <div
                                            v-if="item.path && item.title && item.title !== item.path"
                                            class="text-[11px] text-slate-400 font-mono truncate max-w-[200px]"
                                            :title="item.path"
                                        >
                                            {{ item.path }}
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 text-right whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#EDF6FF] text-[#005EA4]">
                                            {{ formatCount(item.count) }}
                                        </span>
                                    </td>
                                </tr>
                                <tr v-if="!topPages.length">
                                    <td colspan="3" class="py-8 px-4 text-center text-slate-400 text-xs italic">
                                        Chưa có dữ liệu trong khoảng thời gian này
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bottom Section: Recent Quotes (Báo giá kỹ thuật gần đây) -->
        <div class="dashboard-card">
            <div class="card-header">
                <div class="flex items-center gap-2">
                    <span class="header-icon bg-[#EDF6FF] text-[#005EA4]">
                        <i class="pi pi-list"></i>
                    </span>
                    <span class="font-bold uppercase tracking-tight">YÊU CẦU BÁO GIÁ KỸ THUẬT GẦN ĐÂY (RFQ)</span>
                </div>
                <Link
                    v-if="can('admin.contacts.index')"
                    :href="route('admin.contacts.index')"
                    class="text-xs font-semibold text-[#005EA4] hover:text-[#004D86] flex items-center gap-1 transition-colors"
                >
                    <span>Xem tất cả</span>
                    <i class="pi pi-arrow-right text-[10px]"></i>
                </Link>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-100 text-[11px] font-bold uppercase text-slate-400 tracking-wider">
                            <th class="py-3 px-6">ID</th>
                            <th class="py-3 px-6">Khách hàng</th>
                            <th class="py-3 px-6">Số điện thoại</th>
                            <th class="py-3 px-6">Dịch vụ yêu cầu</th>
                            <th class="py-3 px-6 text-center">Tệp CAD</th>
                            <th class="py-3 px-6">Trạng thái</th>
                            <th class="py-3 px-6">Thời gian</th>
                            <th class="py-3 px-6 text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        <tr
                            v-for="quote in recentQuotes"
                            :key="quote.id"
                            class="hover:bg-slate-50/80 transition-colors"
                        >
                            <td class="py-3.5 px-6 font-mono text-xs text-slate-500">
                                #{{ quote.id }}
                            </td>
                            <td class="py-3.5 px-6 font-semibold text-slate-800">
                                {{ quote.name }}
                                <div class="text-xs text-slate-400 font-normal">{{ quote.email }}</div>
                            </td>
                            <td class="py-3.5 px-6 text-slate-600">
                                <a
                                    v-if="quote.phone && quote.phone !== '-'"
                                    :href="`tel:${quote.phone}`"
                                    class="text-[#005EA4] hover:underline"
                                >
                                    {{ quote.phone }}
                                </a>
                                <span v-else>-</span>
                            </td>
                            <td class="py-3.5 px-6">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700">
                                    {{ quote.service }}
                                </span>
                            </td>
                            <td class="py-3.5 px-6 text-center">
                                <span
                                    v-if="quote.has_cad"
                                    class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800"
                                >
                                    <i class="pi pi-box text-[10px]"></i> CAD
                                </span>
                                <span v-else class="text-xs text-slate-300">-</span>
                            </td>
                            <td class="py-3.5 px-6">
                                <span
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                    :class="getStatusBadgeClass(quote.status)"
                                >
                                    {{ quote.formatted_status }}
                                </span>
                            </td>
                            <td class="py-3.5 px-6 text-xs text-slate-400 whitespace-nowrap">
                                {{ quote.created_at }}
                            </td>
                            <td class="py-3.5 px-6 text-right whitespace-nowrap">
                                <Link
                                    v-if="can('admin.contacts.form')"
                                    :href="route('admin.contacts.form', { id: quote.id })"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-[#EDF6FF] text-slate-700 hover:text-[#005EA4] text-xs font-semibold transition-colors"
                                >
                                    <span>Xem</span>
                                    <i class="pi pi-external-link text-[10px]"></i>
                                </Link>
                            </td>
                        </tr>
                        <tr v-if="!recentQuotes.length">
                            <td colspan="8" class="py-8 text-center text-slate-400 text-sm italic">
                                Chưa có yêu cầu báo giá kỹ thuật nào được ghi nhận.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>

<script>
import { Head, Link } from '@inertiajs/inertia-vue3'
import Chart from 'primevue/chart'

export default {
    components: {
        Head,
        Link,
        Chart,
    },
    props: {
        dashboard: {
            type: Object,
            default: () => ({}),
        },
        analytics: {
            type: Object,
            default: () => ({}),
        },
    },
    data() {
        const currentYear = new Date().getFullYear()
        const urlParams =
            typeof window !== 'undefined' ? new URLSearchParams(window.location.search) : null
        const initialYear = Number(urlParams?.get('year')) || currentYear
        const initialRange =
            this.analytics?.range ||
            urlParams?.get('analytics_range') ||
            '30d'

        return {
            filterYear: initialYear,
            selectedAnalyticsRange: ['7d', '30d', 'year'].includes(initialRange) ? initialRange : '30d',
            yearOptions: Array.from({ length: 5 }, (_, i) => currentYear - i),
            serviceColors: {
                'Linh kiện thang cuốn': '#005EA4',
                'Linh kiện thang nâng ô tô': '#06B6D4',
                'Hệ thống băng tải hành lý': '#10B981',
                'Linh kiện dây chuyền đóng gói': '#F59E0B',
                'Giải pháp tiết kiệm điện': '#8B5CF6',
                'Khác': '#64748B',
            },
        }
    },
    watch: {
        'analyticsData.range'(newRange) {
            if (newRange && ['7d', '30d', 'year'].includes(newRange)) {
                this.selectedAnalyticsRange = newRange
            }
        },
    },
    computed: {
        dashboardData() {
            return (
                this.dashboard && Object.keys(this.dashboard).length
                    ? this.dashboard
                    : this.$page?.props?.dashboard ?? {}
            ) || {}
        },
        todayQuote() {
            return this.dashboardData.today_quote_count ?? 0
        },
        metrics() {
            return (
                this.dashboardData.metrics ?? {
                    this_month_quotes: 0,
                    forecast_quotes: 0,
                    quote_growth: 0,
                    this_month_orders: 0,
                    order_growth: 0,
                    conversion_rate: 0,
                    last_month_quotes: 0,
                }
            )
        },
        quoteStats() {
            return this.dashboardData.quote_stats ?? { labels: [], totalByPeriod: {} }
        },
        serviceDistribution() {
            return (
                this.dashboardData.service_distribution ?? {
                    counts: {},
                    percentages: {},
                    total: 0,
                }
            )
        },
        serviceCounts() {
            return this.serviceDistribution.counts ?? {}
        },
        servicePercentages() {
            return this.serviceDistribution.percentages ?? {}
        },
        recentQuotes() {
            return this.dashboardData.recent_quotes ?? []
        },
        analyticsData() {
            if (this.analytics && Object.keys(this.analytics).length) {
                return this.analytics
            }
            return this.$page?.props?.analytics ?? this.dashboardData.analytics ?? {}
        },
        analyticsSummary() {
            const summary = this.analyticsData.summary ?? {}
            const normalizeMetric = (m) => ({
                total: Number(m?.total ?? 0),
                today: Number(m?.today ?? 0),
                growth: Number(m?.growth ?? 0),
            })

            return {
                page_views: normalizeMetric(summary.page_views),
                product_views: normalizeMetric(summary.product_views),
                document_downloads: normalizeMetric(summary.document_downloads),
            }
        },
        analyticsTrend() {
            const trend = this.analyticsData.trend ?? {}
            return {
                labels: Array.isArray(trend.labels) ? trend.labels : [],
                page_views: Array.isArray(trend.page_views) ? trend.page_views : [],
                product_views: Array.isArray(trend.product_views) ? trend.product_views : [],
                document_downloads: Array.isArray(trend.document_downloads) ? trend.document_downloads : [],
            }
        },
        hasAnalyticsTrendData() {
            return this.analyticsTrend.labels.length > 0
        },
        analyticsRangeLabel() {
            if (this.selectedAnalyticsRange === '7d') return '7 ngày qua'
            if (this.selectedAnalyticsRange === 'year') return `Năm ${this.filterYear}`
            return '30 ngày qua'
        },
        topProducts() {
            return Array.isArray(this.analyticsData.top_products) ? this.analyticsData.top_products : []
        },
        topDocuments() {
            return Array.isArray(this.analyticsData.top_documents) ? this.analyticsData.top_documents : []
        },
        topPages() {
            return Array.isArray(this.analyticsData.top_pages) ? this.analyticsData.top_pages : []
        },
        analyticsTrendChartData() {
            return {
                labels: this.analyticsTrend.labels,
                datasets: [
                    {
                        label: 'Lượt xem trang',
                        data: this.analyticsTrend.page_views,
                        borderColor: '#005EA4',
                        backgroundColor: 'rgba(0, 94, 164, 0.08)',
                        pointBackgroundColor: '#005EA4',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 1.5,
                        pointRadius: 3,
                        pointHoverRadius: 5,
                        borderWidth: 2,
                        tension: 0.35,
                        fill: true,
                    },
                    {
                        label: 'Lượt xem sản phẩm',
                        data: this.analyticsTrend.product_views,
                        borderColor: '#06B6D4',
                        backgroundColor: 'rgba(6, 182, 212, 0.08)',
                        pointBackgroundColor: '#06B6D4',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 1.5,
                        pointRadius: 3,
                        pointHoverRadius: 5,
                        borderWidth: 2,
                        tension: 0.35,
                        fill: true,
                    },
                    {
                        label: 'Lượt tải tài liệu',
                        data: this.analyticsTrend.document_downloads,
                        borderColor: '#10B981',
                        backgroundColor: 'rgba(16, 185, 129, 0.08)',
                        pointBackgroundColor: '#10B981',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 1.5,
                        pointRadius: 3,
                        pointHoverRadius: 5,
                        borderWidth: 2,
                        tension: 0.35,
                        fill: true,
                    },
                ],
            }
        },
        analyticsTrendChartOptions() {
            return {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        align: 'end',
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'circle',
                            boxWidth: 8,
                            boxHeight: 8,
                            padding: 16,
                            color: '#475569',
                            font: {
                                size: 12,
                                weight: '600',
                            },
                        },
                    },
                    tooltip: {
                        padding: 12,
                        cornerRadius: 8,
                    },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0,
                        },
                        grid: {
                            color: 'rgba(226, 232, 240, 0.6)',
                        },
                    },
                    x: {
                        grid: { display: false },
                        ticks: {
                            maxRotation: 0,
                            autoSkip: true,
                            maxTicksLimit: 12,
                        },
                    },
                },
            }
        },
        quoteChartData() {
            const labels = this.quoteStats.labels ?? []
            const dataMap = this.quoteStats.totalByPeriod ?? {}
            const values = labels.map((l) => dataMap[l] ?? 0)

            return {
                labels,
                datasets: [
                    {
                        label: 'Số yêu cầu báo giá',
                        data: values,
                        backgroundColor: 'rgba(0, 94, 164, 0.80)',
                        borderColor: '#005EA4',
                        borderRadius: 6,
                        borderWidth: 1,
                    },
                ],
            }
        },
        quoteChartOptions() {
            return {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        padding: 12,
                        cornerRadius: 8,
                    },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1 },
                        grid: {
                            color: 'rgba(226, 232, 240, 0.6)',
                        },
                    },
                    x: {
                        grid: { display: false },
                    },
                },
            }
        },
        servicePieData() {
            const labels = Object.keys(this.serviceColors)
            const data = labels.map((name) => this.serviceCounts[name] || 0)
            const backgroundColor = labels.map((name) => this.serviceColors[name])

            return {
                labels,
                datasets: [
                    {
                        data,
                        backgroundColor,
                        borderWidth: 2,
                        borderColor: '#ffffff',
                    },
                ],
            }
        },
        servicePieOptions() {
            return {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '70%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        padding: 10,
                        cornerRadius: 8,
                    },
                },
            }
        },
    },
    methods: {
        onYearChange() {
            this.$inertia.get(
                this.route('admin.dashboard.index'),
                {
                    year: this.filterYear,
                    analytics_range: this.selectedAnalyticsRange,
                },
                { preserveState: true, preserveScroll: true, replace: true }
            )
        },
        onAnalyticsRangeChange() {
            this.$inertia.get(
                this.route('admin.dashboard.index'),
                {
                    year: this.filterYear,
                    analytics_range: this.selectedAnalyticsRange,
                },
                { preserveState: true, preserveScroll: true, replace: true }
            )
        },
        formatCount(value) {
            const num = Number(value ?? 0)
            return Number.isFinite(num) ? num.toLocaleString('vi-VN') : '0'
        },
        formatGrowth(value) {
            const num = Number(value ?? 0)
            if (!Number.isFinite(num) || num === 0) return '0%'
            return `${num > 0 ? '+' : ''}${num}%`
        },
        getGrowthBadgeClass(value) {
            const num = Number(value ?? 0)
            if (num > 0) return 'bg-emerald-50 text-emerald-600'
            if (num < 0) return 'bg-rose-50 text-rose-600'
            return 'bg-slate-100 text-slate-500'
        },
        getRankBadgeClass(index) {
            if (index === 0) return 'bg-[#005EA4] text-white'
            if (index === 1) return 'bg-[#EDF6FF] text-[#005EA4]'
            if (index === 2) return 'bg-slate-200 text-slate-700'
            return 'bg-slate-100 text-slate-500'
        },
        getStatusBadgeClass(status) {
            switch (status) {
                case 'NEW':
                    return 'bg-[#EDF6FF] text-[#005EA4]'
                case 'RESPONSE':
                    return 'bg-amber-100 text-amber-800'
                case 'CONFIRMED':
                    return 'bg-purple-100 text-purple-800'
                case 'PROCESSED':
                    return 'bg-emerald-100 text-emerald-800'
                case 'CLOSE':
                    return 'bg-slate-100 text-slate-600'
                case 'IS_SPAM':
                    return 'bg-rose-100 text-rose-700'
                default:
                    return 'bg-slate-100 text-slate-700'
            }
        },
    },
}
</script>

<style lang="scss" scoped>
.dashboard-card {
    @apply bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden;

    .card-header {
        @apply px-6 py-4 border-b border-slate-50 flex flex-wrap items-center justify-between gap-4;

        .header-icon {
            @apply w-8 h-8 rounded-lg flex items-center justify-center text-sm;
        }

        span.font-bold {
            @apply text-slate-700 text-sm tracking-tight;
        }
    }

    .card-body {
        @apply p-6;
    }
}

.filter-group {
    @apply flex items-center gap-2;
}

.premium-select {
    @apply bg-slate-50 border border-slate-200 rounded-lg text-xs font-bold text-slate-600 px-3 py-1.5 cursor-pointer transition-all;

    &:focus {
        outline: none;
        background-color: #ffffff;
        border-color: #005EA4;
        box-shadow: 0 0 0 2px rgba(0, 94, 164, 0.2);
    }
}

.metric-card {
    @apply bg-white p-5 rounded-2xl shadow-sm border border-slate-100 flex flex-col transition-all duration-300 relative overflow-hidden;

    &:hover {
        @apply shadow-md border-slate-200 -translate-y-0.5;
    }

    .metric-header {
        @apply flex items-center justify-between mb-3;

        .metric-title {
            @apply text-slate-400 text-[10px] font-black uppercase tracking-wider;
        }
    }

    .metric-value {
        @apply text-2xl font-black text-slate-800 mb-1 flex items-baseline gap-1;
    }

    .metric-footer {
        @apply text-[11px] font-semibold mt-auto;
    }
}

.empty-chart {
    @apply h-full flex flex-col items-center justify-center text-slate-400 text-sm italic bg-slate-50/50 rounded-xl border border-dashed border-slate-200;
}
</style>
