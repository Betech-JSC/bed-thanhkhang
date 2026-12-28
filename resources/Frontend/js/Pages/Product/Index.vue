<template>
    <div class="bg-[#FAFAFA] text-[#364152] min-h-screen overflow-x-clip selection:bg-primary selection:text-white">
        <!-- SEO Head -->
        <Head>
            <title v-if="pageTitle">{{ pageTitle }}</title>
            <meta v-if="pageDescription" name="description" :content="pageDescription" />
            <meta v-if="pageTitle" property="og:title" :content="pageTitle" />
            <meta v-if="pageDescription" property="og:description" :content="pageDescription" />
            <meta property="og:type" content="website" />
        </Head>

        <!-- 1. Hero Banner (Figma Node 979:30380 — CMS BANNER_PRODUCT_HERO) -->
        <ProductHeroBanner
            :hero-banner="heroBanner"
            :active-category="activeCategory"
            :active-parent-category="activeParentCategory"
        />

        <!-- 2. Product Catalog Section (Figma Node 979:30392) -->
        <section class="w-full bg-[#FAFAFA] py-8 md:py-16 lg:pt-[48px] lg:pb-[80px]">
            <div class="app-container-narrow">
                <EmptyState
                    v-if="isEmptyCatalog"
                    variant="light"
                    :heading-tag="hasHeroBannerContent ? 'h2' : 'h1'"
                    :title="tt('Danh mục sản phẩm đang được cập nhật')"
                    :description="tt('Quý khách vui lòng quay lại sau hoặc liên hệ trực tiếp để được đội ngũ kỹ sư hỗ trợ thông tin linh kiện và báo giá.')"
                    :primary-action-text="tt('Liên hệ tư vấn')"
                    :primary-action-href="contactHref"
                />

                <div
                    v-else
                    class="flex flex-col lg:flex-row lg:justify-between gap-6 lg:gap-[32px] items-start"
                >
                    <!-- Block 2A: Desktop Sidebar Filter (Figma Node 979:30394 — 264px) -->
                    <aside
                        v-if="hasCategories"
                        class="hidden lg:block lg:w-[264px] shrink-0 lg:sticky lg:top-[96px]"
                    >
                        <ProductFilter
                            :categories="resolvedCategories"
                            :selected-ids="selectedCategoryIds"
                            :restore-on-reload="isInitialReloadSession"
                            :synced-accordion="sharedAccordionState"
                            @update:selected-ids="handleSelectedIdsUpdate"
                            @accordion-change="handleAccordionChange"
                        />
                    </aside>

                    <!-- Mobile Off-Canvas Filter Drawer (< lg) -->
                    <Teleport v-if="hasCategories" to="body">
                        <Transition
                            enter-active-class="transition-opacity duration-250 ease-out"
                            enter-from-class="opacity-0"
                            enter-to-class="opacity-100"
                            leave-active-class="transition-opacity duration-200 ease-in"
                            leave-from-class="opacity-100"
                            leave-to-class="opacity-0"
                        >
                            <div
                                v-if="isMobileFilterOpen"
                                class="fixed inset-0 z-[1040] lg:hidden bg-[#00284B]/50 backdrop-blur-[2px]"
                                aria-hidden="true"
                                @click="isMobileFilterOpen = false"
                            />
                        </Transition>

                        <Transition
                            enter-active-class="transition-transform duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]"
                            enter-from-class="-translate-x-full"
                            enter-to-class="translate-x-0"
                            leave-active-class="transition-transform duration-200 ease-[cubic-bezier(0.22,1,0.36,1)]"
                            leave-from-class="translate-x-0"
                            leave-to-class="-translate-x-full"
                        >
                            <aside
                                v-if="isMobileFilterOpen"
                                role="dialog"
                                aria-modal="true"
                                :aria-label="tt('Bộ lọc sản phẩm')"
                                class="fixed inset-y-0 left-0 z-[1050] lg:hidden w-[85vw] max-w-[320px] bg-[#FAFAFA] border-r border-[#E3E8EF] shadow-2xl h-full overflow-y-auto p-5"
                            >
                                <ProductFilter
                                    :categories="resolvedCategories"
                                    :selected-ids="selectedCategoryIds"
                                    :show-mobile-header="true"
                                    :restore-on-reload="isInitialReloadSession"
                                    :synced-accordion="sharedAccordionState"
                                    @update:selected-ids="handleSelectedIdsUpdate"
                                    @accordion-change="handleAccordionChange"
                                    @close="isMobileFilterOpen = false"
                                />
                            </aside>
                        </Transition>
                    </Teleport>

                    <!-- Right Column: Product Results (Figma Node 979:30446 — 856px) -->
                    <div
                        id="product-catalog-section"
                        ref="productCatalogTop"
                        :class="[
                            'w-full min-w-0 flex flex-col gap-6',
                            hasCategories ? 'lg:w-[856px] lg:flex-1' : '',
                        ]"
                    >
                        <!-- Block 2B: Toolbar & Active Filter Chips (Figma Node 979:30447) -->
                        <div class="w-full flex flex-col gap-3">
                            <!-- Top Row: Result Count + Mobile Filter Button + Sort Dropdown (Figma 979:30448) -->
                            <div class="w-full min-h-[40px] flex flex-wrap items-center justify-between gap-3">
                                <!-- Result Count (Figma 979:30449) -->
                                <p class="text-[14px] leading-[22px] font-normal text-[#364152] font-sans">
                                    <template v-if="totalFilteredCount > 0">
                                        {{ tt('Hiển thị') }} {{ displayRangeStart }}–{{ displayRangeEnd }} {{ tt('trên') }} {{ totalFilteredCount }} {{ tt('sản phẩm') }}
                                    </template>
                                    <template v-else>
                                        {{ tt('Hiển thị') }} 0 {{ tt('sản phẩm') }}
                                    </template>
                                </p>

                                <!-- Controls: Mobile Filter Trigger + Sort Dropdown -->
                                <div class="flex items-center gap-2 sm:gap-3 ml-auto shrink-0">
                                    <!-- Mobile Filter Trigger (< lg) -->
                                    <button
                                        v-if="hasCategories"
                                        type="button"
                                        @click="isMobileFilterOpen = true"
                                        class="lg:hidden min-h-[44px] px-[13px] rounded-[4px] border border-[#CDD5DF] bg-white hover:bg-[#EEF2F6] inline-flex items-center gap-2 text-[14px] leading-[22px] font-medium text-[#364152] font-sans transition-colors cursor-pointer select-none focus:outline-none focus-visible:ring-2 focus-visible:ring-[#005EA4]"
                                    >
                                        <img
                                            src="/assets/figma/san-pham/filter-lines.svg"
                                            alt=""
                                            aria-hidden="true"
                                            width="20"
                                            height="20"
                                            class="w-5 h-5 shrink-0"
                                        />
                                        <span>{{ tt('Bộ lọc') }}</span>
                                        <span
                                            v-if="selectedCategoryIds.length > 0"
                                            class="min-w-[18px] h-[18px] px-1 rounded-[2px] bg-[#005EA4] text-[#FAFAFA] text-[11px] leading-[18px] font-semibold text-center"
                                        >
                                            {{ selectedCategoryIds.length }}
                                        </span>
                                    </button>

                                    <!-- Sort Dropdown (Figma 979:30450) -->
                                    <div class="relative shrink-0" ref="sortDropdownRef">
                                        <button
                                            type="button"
                                            @click="isSortOpen = !isSortOpen"
                                            class="min-w-[141px] min-h-[44px] lg:min-h-0 lg:h-[40px] px-[13px] py-[9px] rounded-[4px] border border-[#CDD5DF] bg-white hover:bg-[#EEF2F6] inline-flex items-center justify-between gap-2 text-[14px] leading-[22px] font-medium text-[#364152] font-sans transition-colors cursor-pointer select-none whitespace-nowrap focus:outline-none focus-visible:ring-2 focus-visible:ring-[#005EA4]"
                                            aria-haspopup="listbox"
                                            :aria-expanded="isSortOpen"
                                        >
                                            <span>{{ sortButtonLabel }}</span>
                                            <img
                                                src="/assets/figma/san-pham/filter-lines.svg"
                                                alt=""
                                                aria-hidden="true"
                                                width="20"
                                                height="20"
                                                class="w-5 h-5 shrink-0"
                                            />
                                        </button>

                                        <Transition
                                            enter-active-class="transition-all duration-150 ease-out"
                                            enter-from-class="opacity-0 -translate-y-1"
                                            enter-to-class="opacity-100 translate-y-0"
                                            leave-active-class="transition-all duration-100 ease-in"
                                            leave-from-class="opacity-100 translate-y-0"
                                            leave-to-class="opacity-0 -translate-y-1"
                                        >
                                            <div
                                                v-if="isSortOpen"
                                                class="absolute right-0 mt-1.5 min-w-[180px] bg-white border border-[#CDD5DF] rounded-[4px] shadow-md py-1 z-30 overflow-hidden"
                                                role="listbox"
                                            >
                                                <button
                                                    v-for="opt in sortOptions"
                                                    :key="opt.value"
                                                    type="button"
                                                    @click="selectSort(opt.value)"
                                                    class="w-full min-h-[44px] lg:min-h-[40px] text-left px-3.5 py-2 text-[14px] leading-[22px] flex items-center justify-between gap-2 transition-colors cursor-pointer"
                                                    :class="
                                                        sortBy === opt.value
                                                            ? 'bg-[#EDF6FF] text-[#005EA4] font-semibold'
                                                            : 'text-[#364152] hover:bg-[#EEF2F6]'
                                                    "
                                                    role="option"
                                                    :aria-selected="sortBy === opt.value"
                                                >
                                                    <span>{{ opt.label }}</span>
                                                    <span
                                                        v-if="sortBy === opt.value"
                                                        class="w-1.5 h-1.5 rounded-full bg-[#005EA4] shrink-0"
                                                        aria-hidden="true"
                                                    />
                                                </button>
                                            </div>
                                        </Transition>
                                    </div>
                                </div>
                            </div>

                            <!-- Active Filter Chips Row & Reset Button (Figma 979:30453) -->
                            <div
                                v-if="hasActiveFilters"
                                class="w-full flex flex-wrap items-center gap-2 select-none"
                            >
                                <!-- Reset All Button (Figma 979:30457) -->
                                <button
                                    type="button"
                                    @click="resetAllFilters"
                                    class="min-h-[44px] lg:min-h-0 lg:h-[40px] px-[13px] py-[9px] rounded-[4px] border border-[#CDD5DF] bg-transparent hover:bg-[#EEF2F6] inline-flex items-center justify-between gap-2 text-[14px] leading-[22px] font-medium text-[#364152] font-sans transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#005EA4]"
                                >
                                    <span>{{ tt('Đặt lại tất cả') }}</span>
                                    <img
                                        src="/assets/figma/san-pham/refresh-ccw.svg"
                                        alt=""
                                        aria-hidden="true"
                                        width="20"
                                        height="20"
                                        class="w-5 h-5 shrink-0"
                                    />
                                </button>

                                <!-- Active Search Keyword Chip -->
                                <div
                                    v-if="trimmedSearch"
                                    class="min-h-[44px] lg:min-h-0 lg:h-[38px] px-[14px] py-[8px] rounded-[4px] bg-[#E3E8EF] inline-flex items-center gap-2 text-[14px] leading-[22px] text-[#364152] font-sans max-w-full"
                                >
                                    <span class="truncate max-w-[220px]">
                                        {{ tt('Từ khoá:') }} "{{ trimmedSearch }}"
                                    </span>
                                    <button
                                        type="button"
                                        @click="clearSearch"
                                        class="min-w-[44px] min-h-[44px] -my-2 -mr-2 lg:min-w-0 lg:min-h-0 lg:w-5 lg:h-5 lg:my-0 lg:mr-0 inline-flex items-center justify-center rounded-[2px] hover:bg-[#CDD5DF]/70 transition-colors cursor-pointer shrink-0 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#005EA4]"
                                        :aria-label="tt('Xoá tìm kiếm')"
                                        :title="tt('Xoá tìm kiếm')"
                                    >
                                        <img
                                            src="/assets/figma/san-pham/chip-close-x.svg"
                                            alt=""
                                            aria-hidden="true"
                                            width="20"
                                            height="20"
                                            class="w-5 h-5"
                                        />
                                    </button>
                                </div>

                                <!-- Active Category Chips (Figma 979:30454) -->
                                <div
                                    v-for="chip in activeCategoryChips"
                                    :key="chip.key"
                                    class="min-h-[44px] lg:min-h-0 lg:h-[38px] px-[14px] py-[8px] rounded-[4px] bg-[#E3E8EF] inline-flex items-center gap-2 text-[14px] leading-[22px] text-[#364152] font-sans max-w-full"
                                >
                                    <span class="truncate max-w-[240px]">{{ chip.label }}</span>
                                    <button
                                        type="button"
                                        @click="removeChip(chip)"
                                        class="min-w-[44px] min-h-[44px] -my-2 -mr-2 lg:min-w-0 lg:min-h-0 lg:w-5 lg:h-5 lg:my-0 lg:mr-0 inline-flex items-center justify-center rounded-[2px] hover:bg-[#CDD5DF]/70 transition-colors cursor-pointer shrink-0 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#005EA4]"
                                        :aria-label="`${tt('Xoá bộ lọc')} ${chip.label}`"
                                        :title="tt('Xoá bộ lọc')"
                                    >
                                        <img
                                            src="/assets/figma/san-pham/chip-close-x.svg"
                                            alt=""
                                            aria-hidden="true"
                                            width="20"
                                            height="20"
                                            class="w-5 h-5"
                                        />
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Block 2C: Product Grid (Figma 979:30460 — 3x3 Desktop, 2-col Mobile) -->
                        <div
                            v-if="paginatedProducts.length > 0"
                            class="w-full grid grid-cols-2 md:grid-cols-2 lg:grid-cols-3 gap-3 md:gap-6 lg:gap-x-[32px] lg:gap-y-[24px]"
                        >
                            <ProductCard
                                v-for="(product, idx) in paginatedProducts"
                                :key="product.id || product.slug || idx"
                                :product="product"
                            />
                        </div>

                        <!-- Empty State (Re-use @/Components/EmptyState.vue variant="light") -->
                        <div v-else @click.capture="handleEmptyStateClick">
                            <EmptyState
                                variant="light"
                                heading-tag="h3"
                                :title="tt('Không tìm thấy sản phẩm phù hợp')"
                                :description="tt('Rất tiếc, không có sản phẩm nào đáp ứng các tiêu chí lọc hiện tại. Bạn vui lòng thử thay đổi từ khoá tìm kiếm hoặc đặt lại bộ lọc.')"
                                :primary-action-text="tt('Liên hệ tư vấn')"
                                :primary-action-href="contactHref"
                                :secondary-action-text="hasActiveFilters ? tt('Đặt lại tất cả') : ''"
                                :secondary-action-href="hasActiveFilters ? productsIndexHref : ''"
                            />
                        </div>

                        <!-- Block 2D: Pagination (Figma 979:30473) -->
                        <ProductPagination
                            v-if="totalFilteredCount > 0"
                            :current-page="currentPage"
                            :total-pages="totalPages"
                            @change-page="handlePageChange"
                        />
                    </div>
                </div>
            </div>
        </section>

        <!-- P1-4 & P1-5: Active Category Editorial Block (Description, Specs, Direct PDF Downloads, FAQ — SSR HTML) -->
        <section
            v-if="hasCategoryEditorialContent"
            id="category-editorial-section"
            class="w-full bg-white border-t border-[#E3E8EF] py-10 md:py-14"
        >
            <div class="app-container-narrow flex flex-col gap-8 md:gap-10">
                <!-- Category Description -->
                <div v-if="activeCategoryDescription" class="flex flex-col gap-3 max-w-[920px]">
                    <div class="flex items-center gap-2.5">
                        <span class="block w-3 h-3 rounded-[2px] bg-[#005EA4] shrink-0" aria-hidden="true" />
                        <h2 class="text-[18px] md:text-[20px] font-bold leading-[1.5] text-[#00284B]">
                            {{ activeCategory?.title }}
                        </h2>
                    </div>
                    <div
                        class="text-[15px] leading-[1.7] text-[#364152] space-y-3 [&_a]:text-[#005EA4] [&_a]:underline [&_ul]:list-disc [&_ul]:pl-5 [&_ol]:list-decimal [&_ol]:pl-5"
                        v-html="activeCategoryDescription"
                    />
                </div>

                <!-- Category Specs Table -->
                <div v-if="activeCategorySpecs.length > 0" class="flex flex-col gap-3">
                    <h2 class="text-[18px] font-bold leading-[1.5] text-[#00284B]">
                        {{ tt('Thông số kỹ thuật tổng quan') }}
                    </h2>
                    <div class="overflow-x-auto border border-[#E3E8EF] rounded-[8px]">
                        <table class="w-full text-left border-collapse text-[14px]">
                            <tbody>
                                <tr
                                    v-for="(spec, sIdx) in activeCategorySpecs"
                                    :key="`cat-spec-${sIdx}`"
                                    class="border-b border-[#E3E8EF] last:border-b-0 odd:bg-[#FAFAFA] even:bg-white"
                                >
                                    <th class="py-3 px-4 font-semibold text-[#00284B] w-1/3 md:w-[32%]">
                                        {{ spec.label }}
                                    </th>
                                    <td class="py-3 px-4 text-[#364152]">
                                        {{ spec.value }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Category Direct PDF Download Links (P1-5) -->
                <div v-if="activeCategoryDocuments.length > 0" class="flex flex-col gap-3">
                    <h2 class="text-[18px] font-bold leading-[1.5] text-[#00284B]">
                        {{ tt('Tài liệu kỹ thuật & Catalogue PDF') }}
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 md:gap-4">
                        <a
                            v-for="doc in activeCategoryDocuments"
                            :key="doc.id || doc.download_url"
                            :href="doc.download_url || doc.file_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            download
                            class="group bg-[#FAFAFA] hover:bg-white border border-[#E3E8EF] hover:border-[#005EA4] rounded-[8px] px-4 py-3.5 flex items-center justify-between gap-3 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#005EA4]"
                        >
                            <span class="min-w-0 flex-1 text-[14px] leading-[1.5] font-bold text-[#00284B] group-hover:text-[#005EA4] break-words">
                                {{ doc.title }}
                            </span>
                            <span
                                class="w-10 h-10 rounded-[8px] bg-[#EEF2F6] group-hover:bg-[#E0ECF8] shrink-0 flex items-center justify-center text-[#005EA4]"
                                aria-hidden="true"
                            >
                                <svg
                                    width="18"
                                    height="18"
                                    viewBox="0 0 40 40"
                                    fill="none"
                                    xmlns="http://www.w3.org/2000/svg"
                                    class="w-[18px] h-[18px]"
                                >
                                    <path
                                        d="M35 25V27C35 29.8003 35 31.2004 34.455 32.27C33.9757 33.2108 33.2108 33.9757 32.27 34.455C31.2004 35 29.8003 35 27 35H13C10.1997 35 8.79961 35 7.73005 34.455C6.78924 33.9757 6.02433 33.2108 5.54497 32.27C5 31.2004 5 29.8003 5 27V25M11.6667 16.6667L20 25L28.3333 16.6667M20 25V5"
                                        stroke="currentColor"
                                        stroke-width="4"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                </svg>
                            </span>
                        </a>
                    </div>
                </div>

                <!-- Category FAQ Accordion -->
                <div v-if="activeCategoryFaqs.length > 0" class="flex flex-col gap-3">
                    <h2 class="text-[18px] font-bold leading-[1.5] text-[#00284B]">
                        {{ tt('Câu hỏi thường gặp') }}
                    </h2>
                    <div class="divide-y divide-[#E3E8EF] border border-[#E3E8EF] rounded-[8px] bg-[#FAFAFA]">
                        <details
                            v-for="(faq, fIdx) in activeCategoryFaqs"
                            :key="faq.id || `cat-faq-${fIdx}`"
                            class="group px-4 py-3.5"
                            :open="fIdx === 0"
                        >
                            <summary class="cursor-pointer list-none flex items-center justify-between gap-3 font-semibold text-[15px] text-[#00284B] group-open:text-[#005EA4]">
                                <span>{{ faq.question }}</span>
                                <span class="text-[#005EA4] shrink-0 text-[18px] leading-none group-open:rotate-45 transition-transform">+</span>
                            </summary>
                            <p class="mt-2.5 text-[14px] leading-[1.65] text-[#4B5565] whitespace-pre-line">
                                {{ faq.answer }}
                            </p>
                        </details>
                    </div>
                </div>
            </div>
        </section>
    </div>
</template>

<script>
import MainLayout from '@/Layouts/MainLayout.vue'

const SCROLL_STORAGE_PREFIX = 'tk_product_catalog_scroll:'
const SCROLL_SAVE_THROTTLE_MS = 120
let hasConsumedInitialReload = false

export default {
    name: 'ProductIndex',
    layout: MainLayout,
}
</script>

<script setup>
import { computed, getCurrentInstance, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Inertia } from '@inertiajs/inertia'
import { useTranslate } from '@/composables/useTranslate.js'
import ProductHeroBanner from './Components/ProductHeroBanner.vue'
import ProductFilter from './Components/ProductFilter.vue'
import ProductCard from './Components/ProductCard.vue'
import ProductPagination from './Components/ProductPagination.vue'
import EmptyState from '@/Components/EmptyState.vue'

const PAGE_SIZE = 9

const props = defineProps({
    products: {
        type: Array,
        default: () => [],
    },
    pagination: {
        type: Object,
        default: null,
    },
    categories: {
        type: Array,
        default: () => [],
    },
    heroBanner: {
        type: Object,
        default: null,
    },
    seo: {
        type: Object,
        default: null,
    },
    activeCategory: {
        type: Object,
        default: null,
    },
    activeParentCategory: {
        type: Object,
        default: null,
    },
    searchMatchedIds: {
        type: Array,
        default: null,
    },
    initialSearch: {
        type: String,
        default: '',
    },
    initialSort: {
        type: String,
        default: 'popular',
    },
    initialPage: {
        type: Number,
        default: 1,
    },
})

const instance = getCurrentInstance()
const { translate, currentLocale, isEn, page, pageProps } = useTranslate()

function safeRoute(name, params, fallback) {
    const proxy = instance?.proxy
    if (proxy && typeof proxy.route === 'function') {
        if (typeof proxy.routes === 'function') {
            const allRoutes = proxy.routes() || {}
            const localizedName =
                typeof proxy.routeLocaleName === 'function' ? proxy.routeLocaleName(name) : name
            if (!allRoutes[localizedName] && !allRoutes[name]) {
                return fallback
            }
        }
        try {
            const url = proxy.route(name, params)
            if (url && url !== '#') return url
        } catch (e) {
            // Fall through to localized fallback
        }
    }
    return fallback
}

const productsIndexHref = computed(() =>
    safeRoute('products.index', undefined, isEn.value ? '/en/products' : '/san-pham')
)

const contactHref = computed(() =>
    safeRoute('contact', undefined, isEn.value ? '/en/contact' : '/lien-he')
)

function pickNonEmpty(...values) {
    for (const val of values) {
        if (typeof val === 'string' && val.trim() !== '') {
            return val.trim()
        }
    }
    return ''
}

const globalConfig = computed(() => ({
    ...(pageProps.value?.global || {}),
    ...(pageProps.value?.configs || {}),
}))

const pageTitle = computed(() =>
    pickNonEmpty(
        props.seo?.seo_meta_title,
        props.seo?.title,
        globalConfig.value.seo_meta_title,
        globalConfig.value.general_site_name,
        globalConfig.value.general_business_name
    )
)

const pageDescription = computed(() =>
    pickNonEmpty(
        props.seo?.seo_meta_description,
        props.seo?.description,
        globalConfig.value.seo_meta_description,
        globalConfig.value.general_description
    )
)

const activeCategoryDescription = computed(() => {
    const raw = props.activeCategory?.description
    return typeof raw === 'string' && raw.trim() !== '' ? raw.trim() : ''
})

const activeCategorySpecs = computed(() => {
    const list = props.activeCategory?.specifications
    return Array.isArray(list)
        ? list.filter((s) => s && typeof s === 'object' && s.label && s.value)
        : []
})

const activeCategoryDocuments = computed(() => {
    const list = props.activeCategory?.documents
    return Array.isArray(list)
        ? list.filter((d) => d && typeof d === 'object' && (d.download_url || d.file_url))
        : []
})

const activeCategoryFaqs = computed(() => {
    const list = props.activeCategory?.faqs
    return Array.isArray(list)
        ? list.filter((f) => f && typeof f === 'object' && f.question && f.answer)
        : []
})

const hasCategoryEditorialContent = computed(() =>
    Boolean(
        activeCategoryDescription.value ||
            activeCategorySpecs.value.length > 0 ||
            activeCategoryDocuments.value.length > 0 ||
            activeCategoryFaqs.value.length > 0
    )
)

// ---------------------------------------------------------------------------
// 3-Tier Category Tree Indexer (L0 -> L1 -> L2 from shared product_categories)
// ---------------------------------------------------------------------------
const resolvedCategories = computed(() => {
    if (Array.isArray(props.categories) && props.categories.length > 0) {
        return props.categories
    }
    const shared = pageProps.value?.product_categories
    return Array.isArray(shared) ? shared : []
})

function extractRawChildren(node) {
    if (!node || typeof node !== 'object') return []
    if (Array.isArray(node.children) && node.children.length > 0) return node.children
    return []
}

const categoryIndex = computed(() => {
    const nodeById = new Map()
    const nodeBySlug = new Map()
    const roots = []

    function buildNode(raw, level, parentId, rootId) {
        if (!raw || typeof raw !== 'object') return null
        const id = raw.id
        const title = String(raw.title || raw.name || '').trim()
        if (!id || !title) return null

        const resolvedId = Number.isNaN(Number(id)) ? String(id) : Number(id)
        const resolvedRootId = level === 0 ? resolvedId : rootId
        const slug = String(raw.slug || raw.seo_slug || resolvedId).trim()
        const rawChildren = extractRawChildren(raw)
        const children = rawChildren
            .map((child) => buildNode(child, level + 1, resolvedId, resolvedRootId))
            .filter(Boolean)

        const leafIds =
            children.length > 0 ? children.flatMap((c) => c.leafIds) : [resolvedId]
        const descendantIds = [resolvedId, ...children.flatMap((c) => c.descendantIds)]
        const descendantSlugs = [
            slug.toLowerCase(),
            ...children.flatMap((c) => c.descendantSlugs),
        ]

        const entry = {
            id: resolvedId,
            slug,
            title,
            level,
            parentId,
            rootId: resolvedRootId,
            children,
            leafIds,
            descendantIds,
            descendantSlugs,
        }

        nodeById.set(String(resolvedId), entry)
        if (slug) {
            nodeBySlug.set(slug.toLowerCase(), entry)
        }
        return entry
    }

    resolvedCategories.value.forEach((rawRoot) => {
        const built = buildNode(rawRoot, 0, null, null)
        if (built) roots.push(built)
    })

    return { roots, nodeById, nodeBySlug }
})

function findNodeInSubtree(rootNode, query) {
    if (!rootNode || !query) return null
    const q = String(query).trim().toLowerCase()
    if (String(rootNode.id).toLowerCase() === q || rootNode.slug.toLowerCase() === q) {
        return rootNode
    }
    for (const child of rootNode.children || []) {
        const hit = findNodeInSubtree(child, q)
        if (hit) return hit
    }
    return null
}

function findCategoryNode(identifier, preferredRoot = null) {
    if (!identifier) return null
    const key = String(identifier).trim().toLowerCase()
    if (!key) return null

    if (preferredRoot) {
        const scoped = findNodeInSubtree(preferredRoot, key)
        if (scoped) return scoped
    }

    return (
        categoryIndex.value.nodeBySlug.get(key) ||
        categoryIndex.value.nodeById.get(String(identifier).trim()) ||
        null
    )
}

// ---------------------------------------------------------------------------
// Reactive Filter, Sort & Pagination State
// ---------------------------------------------------------------------------
const selectedCategoryIds = ref([])
const unmatchedCategorySlug = ref('')
const unmatchedSubcategorySlug = ref('')
const searchKeyword = ref('')
const sortBy = ref('popular')
const currentPage = ref(1)
const isMobileFilterOpen = ref(false)
const isSortOpen = ref(false)
const sortDropdownRef = ref(null)
const productCatalogTop = ref(null)
const sharedAccordionState = ref(null)

// ---------------------------------------------------------------------------
// F5 Reload Detection & Scroll Position Persistence (SSR-Safe)
// ---------------------------------------------------------------------------
function getScrollStorageKey() {
    if (typeof window === 'undefined' || !window.location) return ''
    return `${SCROLL_STORAGE_PREFIX}${window.location.pathname}${window.location.search}`
}

function detectReloadForCurrentUrl() {
    if (typeof window === 'undefined' || typeof performance === 'undefined') return false
    try {
        const entries =
            typeof performance.getEntriesByType === 'function'
                ? performance.getEntriesByType('navigation')
                : null
        const navEntry = Array.isArray(entries) && entries.length > 0 ? entries[0] : null
        if (navEntry) {
            if (navEntry.type !== 'reload') return false
            if (typeof navEntry.name === 'string' && navEntry.name) {
                try {
                    const entryUrl = new URL(navEntry.name)
                    return (
                        `${entryUrl.pathname}${entryUrl.search}` ===
                        `${window.location.pathname}${window.location.search}`
                    )
                } catch (e) {
                    return true
                }
            }
            return true
        }
        if (performance.navigation && performance.navigation.type === 1) {
            return true
        }
    } catch (e) {
        return false
    }
    return false
}

const isInitialReloadSession = ref(false)
if (typeof window !== 'undefined' && !hasConsumedInitialReload) {
    isInitialReloadSession.value = detectReloadForCurrentUrl()
    hasConsumedInitialReload = true
}

let isRestoringScroll = false
let pendingRestoreScrollY = null
let scrollSaveTimer = null
let restoreSettleTimer = null
let restoreFinalSettleTimer = null
let restoreRaf1 = null
let restoreRaf2 = null
let hasUserInterruptListeners = false
let hasWindowLoadRestoreListener = false
let previousScrollRestoration = null

function restoreHistoryScrollMode() {
    if (
        previousScrollRestoration === null ||
        typeof window === 'undefined' ||
        !window.history ||
        !('scrollRestoration' in window.history)
    ) {
        return
    }
    try {
        window.history.scrollRestoration = previousScrollRestoration
    } catch (e) {
        // Ignore history.scrollRestoration restriction errors
    }
    previousScrollRestoration = null
}

function handleWindowLoadRestore() {
    hasWindowLoadRestoreListener = false
    if (!isRestoringScroll || pendingRestoreScrollY === null || typeof window === 'undefined') {
        return
    }
    const targetY = pendingRestoreScrollY
    const currentY = window.scrollY || window.pageYOffset || 0
    if (Math.abs(currentY - targetY) > 2) {
        applyScrollY(targetY)
    }
}

function removeWindowLoadRestoreListener() {
    if (!hasWindowLoadRestoreListener || typeof window === 'undefined') return
    window.removeEventListener('load', handleWindowLoadRestore)
    hasWindowLoadRestoreListener = false
}

function saveScrollPositionNow() {
    if (
        isRestoringScroll ||
        typeof window === 'undefined' ||
        typeof window.sessionStorage === 'undefined'
    ) {
        return
    }
    const key = getScrollStorageKey()
    if (!key) return
    const y = Math.max(0, Math.round(window.scrollY || window.pageYOffset || 0))
    try {
        window.sessionStorage.setItem(key, JSON.stringify({ y }))
    } catch (e) {
        // Ignore sessionStorage quota or privacy restriction errors
    }
}

function readSavedScrollY() {
    if (typeof window === 'undefined' || typeof window.sessionStorage === 'undefined') return null
    const key = getScrollStorageKey()
    if (!key) return null
    try {
        const raw = window.sessionStorage.getItem(key)
        if (!raw) return null
        const parsed = JSON.parse(raw)
        const y = Number(parsed?.y)
        return Number.isFinite(y) && y >= 0 ? y : null
    } catch (e) {
        return null
    }
}

function clearSavedScrollY() {
    if (typeof window === 'undefined' || typeof window.sessionStorage === 'undefined') return
    const key = getScrollStorageKey()
    if (!key) return
    try {
        window.sessionStorage.removeItem(key)
    } catch (e) {
        // Ignore sessionStorage errors
    }
}

function applyScrollY(targetY) {
    if (typeof window === 'undefined') return
    const safeY = Math.max(0, Math.round(targetY))
    try {
        window.scrollTo({ top: safeY, left: 0, behavior: 'instant' })
    } catch (e) {
        window.scrollTo(0, safeY)
    }
}

function removeUserInterruptListeners() {
    if (!hasUserInterruptListeners || typeof window === 'undefined') return
    window.removeEventListener('wheel', handleUserScrollInterrupt)
    window.removeEventListener('touchstart', handleUserScrollInterrupt)
    window.removeEventListener('pointerdown', handleUserScrollInterrupt)
    window.removeEventListener('keydown', handleUserKeyScrollInterrupt)
    hasUserInterruptListeners = false
}

function cancelScrollRestoration() {
    if (restoreRaf1 !== null && typeof window !== 'undefined' && typeof window.cancelAnimationFrame === 'function') {
        window.cancelAnimationFrame(restoreRaf1)
    }
    if (restoreRaf2 !== null && typeof window !== 'undefined' && typeof window.cancelAnimationFrame === 'function') {
        window.cancelAnimationFrame(restoreRaf2)
    }
    if (restoreSettleTimer !== null) {
        clearTimeout(restoreSettleTimer)
    }
    if (restoreFinalSettleTimer !== null) {
        clearTimeout(restoreFinalSettleTimer)
    }
    restoreRaf1 = null
    restoreRaf2 = null
    restoreSettleTimer = null
    restoreFinalSettleTimer = null
    isRestoringScroll = false
    pendingRestoreScrollY = null
    removeWindowLoadRestoreListener()
    removeUserInterruptListeners()
    restoreHistoryScrollMode()
}

function handleUserScrollInterrupt() {
    cancelScrollRestoration()
}

function handleUserKeyScrollInterrupt(e) {
    const scrollKeys = new Set(['ArrowUp', 'ArrowDown', 'PageUp', 'PageDown', 'Home', 'End', ' '])
    if (scrollKeys.has(e.key)) {
        cancelScrollRestoration()
    }
}

function restoreScrollPosition(targetY) {
    if (typeof window === 'undefined' || !Number.isFinite(targetY) || targetY <= 0) return

    cancelScrollRestoration()
    isRestoringScroll = true
    pendingRestoreScrollY = targetY

    if (window.history && 'scrollRestoration' in window.history) {
        try {
            previousScrollRestoration = window.history.scrollRestoration || 'auto'
            window.history.scrollRestoration = 'manual'
        } catch (e) {
            previousScrollRestoration = null
        }
    }

    window.addEventListener('wheel', handleUserScrollInterrupt, { passive: true, once: true })
    window.addEventListener('touchstart', handleUserScrollInterrupt, { passive: true, once: true })
    window.addEventListener('pointerdown', handleUserScrollInterrupt, { passive: true, once: true })
    window.addEventListener('keydown', handleUserKeyScrollInterrupt, { passive: true })
    hasUserInterruptListeners = true

    if (typeof document !== 'undefined' && document.readyState !== 'complete') {
        window.addEventListener('load', handleWindowLoadRestore, { once: true })
        hasWindowLoadRestoreListener = true
    }

    nextTick(() => {
        if (!isRestoringScroll || pendingRestoreScrollY !== targetY) return
        const runRestore = () => {
            if (!isRestoringScroll || pendingRestoreScrollY !== targetY) return
            applyScrollY(targetY)
            restoreSettleTimer = setTimeout(() => {
                if (!isRestoringScroll || pendingRestoreScrollY !== targetY) return
                const currentY = window.scrollY || window.pageYOffset || 0
                if (Math.abs(currentY - targetY) > 2) {
                    applyScrollY(targetY)
                }
            }, 180)
            restoreFinalSettleTimer = setTimeout(() => {
                if (!isRestoringScroll || pendingRestoreScrollY !== targetY) return
                const currentY = window.scrollY || window.pageYOffset || 0
                if (Math.abs(currentY - targetY) > 2) {
                    applyScrollY(targetY)
                }
                cancelScrollRestoration()
            }, 450)
        }

        if (typeof window.requestAnimationFrame === 'function') {
            restoreRaf1 = window.requestAnimationFrame(() => {
                restoreRaf2 = window.requestAnimationFrame(runRestore)
            })
        } else {
            runRestore()
        }
    })
}

function handleWindowScroll() {
    if (isRestoringScroll || scrollSaveTimer !== null) return
    scrollSaveTimer = setTimeout(() => {
        scrollSaveTimer = null
        saveScrollPositionNow()
    }, SCROLL_SAVE_THROTTLE_MS)
}

function handlePageUnload() {
    if (scrollSaveTimer !== null) {
        clearTimeout(scrollSaveTimer)
        scrollSaveTimer = null
    }
    saveScrollPositionNow()
}

function handleAccordionChange(nextState) {
    if (
        !nextState ||
        typeof nextState !== 'object' ||
        !Array.isArray(nextState.expandedRootIds) ||
        !Array.isArray(nextState.expandedL1Ids)
    ) {
        return
    }
    const prev = sharedAccordionState.value
    const nextRoots = nextState.expandedRootIds.map(String)
    const nextL1s = nextState.expandedL1Ids.map(String)
    if (
        prev &&
        prev.expandedRootIds.length === nextRoots.length &&
        prev.expandedL1Ids.length === nextL1s.length &&
        prev.expandedRootIds.every((id, i) => id === nextRoots[i]) &&
        prev.expandedL1Ids.every((id, i) => id === nextL1s[i])
    ) {
        return
    }
    sharedAccordionState.value = {
        expandedRootIds: nextRoots,
        expandedL1Ids: nextL1s,
    }
}

const trimmedSearch = computed(() => String(searchKeyword.value || '').trim())

const sortOptions = computed(() => [
    { value: 'popular', label: translate('Nổi bật nhất') },
    { value: 'newest', label: translate('Mới nhất') },
    { value: 'name_asc', label: translate('Tên A-Z') },
    { value: 'name_desc', label: translate('Tên Z-A') },
])

const currentSortLabel = computed(() => {
    const found = sortOptions.value.find((opt) => opt.value === sortBy.value)
    return found ? found.label : translate('Nổi bật nhất')
})

const sortButtonLabel = computed(() => {
    return sortBy.value === 'popular' ? translate('Sắp xếp theo') : currentSortLabel.value
})

function extractQueryString(urlStr) {
    if (typeof urlStr === 'string' && urlStr.includes('?')) {
        return urlStr.split('?')[1].split('#')[0]
    }
    return ''
}

const COLLAPSED_WRAPPER_SLUGS = new Set([
    'nhom-xich-bai-do-xe',
    'xich-bang-tai-hanh-ly-logistics',
    'quat-tran-cong-nghiep-bldc',
    'car-parking-lift-chain-group',
    'baggage-logistics-conveyor-chains',
    'bldc-hvls-fans',
])

function isCollapsedWrapper(node, root) {
    if (!node || !root || node.level !== 1) return false
    const nodeSlug = String(node.slug || '').toLowerCase()
    const rootSlug = String(root.slug || '').toLowerCase()
    return (nodeSlug !== '' && nodeSlug === rootSlug) || COLLAPSED_WRAPPER_SLUGS.has(nodeSlug)
}

function initFiltersFromUrl(explicitUrl = null) {
    const pageUrl =
        explicitUrl ??
        (typeof page.url === 'string' ? page.url : page.url?.value) ??
        ''
    let queryStr = extractQueryString(pageUrl)

    if (!queryStr && typeof window !== 'undefined' && window.location?.search) {
        queryStr = window.location.search.replace(/^\?/, '')
    }

    const params = new URLSearchParams(queryStr)
    const searchParam = params.get('search') || params.get('keyword') || params.get('q') || ''
    const categoriesParam = params.get('categories') || ''
    const categoryParam = params.get('category') || ''
    const subcategoryParam = params.get('subcategory') || ''
    const sortParam = params.get('sort') || ''
    const pageParam = parseInt(params.get('page') || '1', 10)

    searchKeyword.value = searchParam.trim()
    unmatchedCategorySlug.value = ''
    unmatchedSubcategorySlug.value = ''

    const nextIds = new Set()

    if (categoriesParam.trim()) {
        categoriesParam
            .split(',')
            .map((s) => s.trim())
            .filter(Boolean)
            .forEach((token) => {
                const node = findCategoryNode(token)
                if (node) {
                    node.leafIds.forEach((id) => nextIds.add(id))
                }
            })
    } else if (subcategoryParam.trim()) {
        const rootNode = categoryParam.trim() ? findCategoryNode(categoryParam.trim()) : null
        const subNode = findCategoryNode(subcategoryParam.trim(), rootNode)
        if (subNode) {
            subNode.leafIds.forEach((id) => nextIds.add(id))
        } else {
            unmatchedCategorySlug.value = categoryParam.trim()
            unmatchedSubcategorySlug.value = subcategoryParam.trim()
        }
    } else if (categoryParam.trim() && categoryParam.trim().toLowerCase() !== 'all') {
        const tokens = categoryParam
            .split(',')
            .map((s) => s.trim())
            .filter(Boolean)
        let matchedAny = false
        tokens.forEach((token) => {
            const node = findCategoryNode(token)
            if (node) {
                matchedAny = true
                node.leafIds.forEach((id) => nextIds.add(id))
            }
        })
        if (!matchedAny) {
            unmatchedCategorySlug.value = categoryParam.trim()
        }
    } else if (props.activeCategory && (props.activeCategory.id || props.activeCategory.slug)) {
        const preferredRoot = props.activeParentCategory
            ? findCategoryNode(props.activeParentCategory.id || props.activeParentCategory.slug)
            : null
        const activeNode =
            findCategoryNode(props.activeCategory.id, preferredRoot) ||
            findCategoryNode(props.activeCategory.slug, preferredRoot)
        if (activeNode) {
            activeNode.leafIds.forEach((id) => nextIds.add(id))
        }
    }

    selectedCategoryIds.value = Array.from(nextIds)

    const validSortValues = new Set(['popular', 'newest', 'name_asc', 'name_desc'])
    const resolvedSort = validSortValues.has(sortParam)
        ? sortParam
        : validSortValues.has(props.initialSort)
        ? props.initialSort
        : 'popular'
    sortBy.value = resolvedSort

    const serverPage = Number(props.pagination?.current_page || props.initialPage || 0)
    currentPage.value =
        Number.isFinite(pageParam) && pageParam > 0
            ? pageParam
            : Number.isFinite(serverPage) && serverPage > 0
            ? serverPage
            : 1
}

initFiltersFromUrl()

const isServerPaginated = computed(() =>
    Boolean(props.pagination && typeof props.pagination.total === 'number')
)

function buildCatalogNavigationUrl() {
    const basePath = (productsIndexHref.value.split('?')[0] || (isEn.value ? '/en/products' : '/san-pham')).replace(/\/+$/, '')
    let targetPath = basePath
    const params = new URLSearchParams()

    if (trimmedSearch.value) {
        params.set('search', trimmedSearch.value)
    }

    const selSet = new Set(selectedCategoryIds.value.map(String))
    if (selSet.size > 0) {
        let matchedSingle = false
        for (const root of categoryIndex.value.roots) {
            if (
                root.leafIds.length === selSet.size &&
                root.leafIds.every((id) => selSet.has(String(id)))
            ) {
                targetPath = `${basePath}/${encodeURIComponent(root.slug)}`
                matchedSingle = true
                break
            }
            for (const l1 of root.children) {
                if (
                    l1.leafIds.length === selSet.size &&
                    l1.leafIds.every((id) => selSet.has(String(id)))
                ) {
                    targetPath = isCollapsedWrapper(l1, root)
                        ? `${basePath}/${encodeURIComponent(root.slug)}`
                        : `${basePath}/${encodeURIComponent(root.slug)}/${encodeURIComponent(l1.slug)}`
                    matchedSingle = true
                    break
                }
                for (const l2 of l1.children) {
                    if (selSet.size === 1 && selSet.has(String(l2.id))) {
                        targetPath = `${basePath}/${encodeURIComponent(root.slug)}/${encodeURIComponent(l2.slug)}`
                        matchedSingle = true
                        break
                    }
                }
                if (matchedSingle) break
            }
            if (matchedSingle) break
        }
        if (!matchedSingle) {
            params.set('categories', selectedCategoryIds.value.join(','))
        }
    } else if (unmatchedCategorySlug.value || unmatchedSubcategorySlug.value) {
        if (unmatchedCategorySlug.value) params.set('category', unmatchedCategorySlug.value)
        if (unmatchedSubcategorySlug.value) params.set('subcategory', unmatchedSubcategorySlug.value)
    }

    if (sortBy.value !== 'popular') {
        params.set('sort', sortBy.value)
    }
    if (currentPage.value > 1) {
        params.set('page', String(currentPage.value))
    }

    const queryStr = params.toString()
    return {
        targetPath,
        nextUrl: queryStr ? `${targetPath}?${queryStr}` : targetPath,
    }
}

function syncBrowserUrl() {
    if (typeof window === 'undefined') return

    const { targetPath, nextUrl } = buildCatalogNavigationUrl()

    if (isServerPaginated.value && typeof Inertia?.get === 'function') {
        Inertia.get(
            nextUrl,
            {},
            {
                preserveState: true,
                preserveScroll: true,
                replace: false,
            }
        )
        return
    }

    try {
        window.history.replaceState(window.history.state, '', nextUrl)
        const canonicalEl = document.querySelector('link[rel="canonical"]')
        if (canonicalEl) {
            canonicalEl.setAttribute('href', `${window.location.origin}${targetPath}`)
        }
    } catch (e) {
        // Ignore history API restriction errors
    }

    saveScrollPositionNow()
}

// ---------------------------------------------------------------------------
// Active Filter Chips (Grouped cleanly by L1 when all L2 children are checked)
// ---------------------------------------------------------------------------
const activeCategoryChips = computed(() => {
    const chips = []
    const selSet = new Set(selectedCategoryIds.value.map(String))

    if (selSet.size > 0) {
        const consumedIds = new Set()

        for (const root of categoryIndex.value.roots) {
            if (root.children.length === 0) {
                if (selSet.has(String(root.id))) {
                    chips.push({
                        key: `cat-${root.id}`,
                        label: root.title,
                        removeIds: [root.id],
                    })
                    consumedIds.add(String(root.id))
                }
                continue
            }

            for (const l1 of root.children) {
                if (l1.children.length > 0) {
                    const l2Ids = l1.children.map((c) => c.id)
                    const allSelected = l2Ids.every((id) => selSet.has(String(id)))
                    if (allSelected) {
                        chips.push({
                            key: `l1-${l1.id}`,
                            label: l1.title,
                            removeIds: l2Ids,
                        })
                        l2Ids.forEach((id) => consumedIds.add(String(id)))
                    } else {
                        l1.children.forEach((l2) => {
                            if (selSet.has(String(l2.id))) {
                                chips.push({
                                    key: `l2-${l2.id}`,
                                    label: l2.title,
                                    removeIds: [l2.id],
                                })
                                consumedIds.add(String(l2.id))
                            }
                        })
                    }
                } else if (selSet.has(String(l1.id))) {
                    chips.push({
                        key: `l1-${l1.id}`,
                        label: l1.title,
                        removeIds: [l1.id],
                    })
                    consumedIds.add(String(l1.id))
                }
            }
        }

        // Fallback for any selected ID outside normalized tree
        selectedCategoryIds.value.forEach((id) => {
            if (!consumedIds.has(String(id))) {
                const node = categoryIndex.value.nodeById.get(String(id))
                chips.push({
                    key: `cat-${id}`,
                    label: node ? node.title : String(id),
                    removeIds: [id],
                })
            }
        })
    } else if (unmatchedSubcategorySlug.value) {
        chips.push({
            key: `unmatched-sub-${unmatchedSubcategorySlug.value}`,
            label: unmatchedSubcategorySlug.value,
            isUnmatched: true,
        })
    } else if (unmatchedCategorySlug.value) {
        chips.push({
            key: `unmatched-cat-${unmatchedCategorySlug.value}`,
            label: unmatchedCategorySlug.value,
            isUnmatched: true,
        })
    }

    return chips
})

const allProducts = computed(() => (Array.isArray(props.products) ? props.products : []))

function hasBannerMediaUrl(raw) {
    const candidate = typeof raw === 'string' ? raw : raw?.url
    return typeof candidate === 'string' && candidate.trim() !== ''
}

const hasHeroBannerContent = computed(() => {
    const hb = props.heroBanner
    if (!hb || typeof hb !== 'object') return false
    const hasTitle = typeof hb.title === 'string' && hb.title.trim() !== ''
    const hasDesc = typeof hb.description === 'string' && hb.description.trim() !== ''
    const hasDesktopImg =
        hasBannerMediaUrl(hb.image) ||
        (typeof hb.image_url === 'string' && hb.image_url.trim() !== '')
    const hasMobileImg = hasBannerMediaUrl(hb.image_mobile)
    return Boolean(hasTitle || hasDesc || hasDesktopImg || hasMobileImg)
})

const hasCategories = computed(() => categoryIndex.value.roots.length > 0)

const hasActiveFilters = computed(() => {
    return (
        trimmedSearch.value !== '' ||
        selectedCategoryIds.value.length > 0 ||
        unmatchedCategorySlug.value !== '' ||
        unmatchedSubcategorySlug.value !== ''
    )
})

const isEmptyCatalog = computed(() => allProducts.value.length === 0 && !hasActiveFilters.value)

watch(hasCategories, (has) => {
    if (!has) {
        isMobileFilterOpen.value = false
    }
})

// ---------------------------------------------------------------------------
// Filtering & Sorting Pipeline (100% Real Props Data, L0 -> L1 -> L2 Traversal)
// ---------------------------------------------------------------------------
function categoryMatchesAllowed(catObj, allowedIdSet, allowedSlugSet, ancestorAllowedIdSet) {
    if (!catObj || typeof catObj !== 'object') return false
    if (catObj.id !== undefined && allowedIdSet.has(String(catObj.id))) return true
    if (catObj.slug && allowedSlugSet.has(String(catObj.slug).toLowerCase())) return true
    if (catObj.parent_id && ancestorAllowedIdSet.has(String(catObj.parent_id))) return true

    let parentCursor = catObj.default_parent
    while (parentCursor && typeof parentCursor === 'object') {
        if (parentCursor.id !== undefined && ancestorAllowedIdSet.has(String(parentCursor.id))) {
            return true
        }
        if (parentCursor.slug && allowedSlugSet.has(String(parentCursor.slug).toLowerCase())) {
            return true
        }
        parentCursor = parentCursor.default_parent
    }
    return false
}

function normalizeSearchText(raw) {
    if (typeof raw !== 'string' || !raw.trim()) return ''
    let str = raw
        .replace(/<[^>]+>/g, ' ')
        .replace(/\u00A0/g, ' ')
        .toLowerCase()
        .replace(/đ/g, 'd')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/đ/g, 'd')
        .replace(/[øφ⌀]\s*(?=\d)/g, ' ')
        .replace(/[øφ⌀]/g, ' ')
        .replace(/(?<=\d),(?=\d)/g, '.')
        .replace(/(?<=\d)(mm|cm|kn|kg|kw|hz|rpm)(?=$|[^a-z0-9])/g, ' $1')
        .replace(/(?<!\d)\.(?!\d)|(?<!\d)\.(?=\d)|(?<=\d)\.(?!\d)|[^a-z0-9.]+/g, ' ')
        .replace(/\b(\d+\.\d+)\b/g, (_, num) => num.replace(/\.?0+$/, '') || '0')
        .replace(/\s+/g, ' ')
        .trim()
    return str
}

function collectCategorySearchText(categories) {
    if (!Array.isArray(categories) || categories.length === 0) return ''
    const parts = []
    const visited = new Set()
    const visit = (cat) => {
        if (!cat || typeof cat !== 'object') return
        const key = cat.id !== undefined ? String(cat.id) : `${cat.slug || ''}:${cat.title || ''}`
        if (visited.has(key)) return
        visited.add(key)
        if (cat.title) parts.push(cat.title)
        if (cat.name) parts.push(cat.name)
        if (cat.slug) parts.push(String(cat.slug).replace(/-/g, ' '))
        if (cat.description) parts.push(cat.description)
        if (cat.default_parent && typeof cat.default_parent === 'object') {
            visit(cat.default_parent)
        }
    }
    categories.forEach(visit)
    return parts.join(' ')
}

function matchesNormalizedFallback(item, rawQuery) {
    const normQuery = normalizeSearchText(rawQuery)
    if (!normQuery) return true

    const skuRaw = String(item.sku || '')
    const skuNorm = normalizeSearchText(skuRaw)
    const skuCompact = skuNorm.replace(/[^a-z0-9]+/g, '')
    const skuSplit = skuNorm.replace(/(?<=[a-z])(?=\d)|(?<=\d)(?=[a-z])/g, ' ')
    const queryCompact = normQuery.replace(/[^a-z0-9]+/g, '')

    if (queryCompact && skuCompact && skuCompact === queryCompact) {
        return true
    }

    const catText = collectCategorySearchText(
        Array.isArray(item.categories) && item.categories.length > 0
            ? item.categories
            : item.category
            ? [item.category]
            : []
    )

    const haystackNorm = normalizeSearchText(
        [
            item.title,
            item.name,
            skuRaw,
            skuCompact,
            skuSplit,
            String(item.slug || '').replace(/-/g, ' '),
            item.material,
            item.print_technology,
            item.sample_size,
            item.description,
            item.application_industry,
            catText,
        ]
            .filter(Boolean)
            .join(' ')
    )

    const docTokens = haystackNorm ? haystackNorm.split(' ') : []
    const docTokenSet = new Set(docTokens)
    const queryTokens = Array.from(new Set(normQuery.split(' ').filter(Boolean)))

    return queryTokens.every((tok) => {
        if (/^\d+(?:\.\d+)?$/.test(tok)) {
            return docTokenSet.has(tok)
        }
        if (docTokenSet.has(tok)) return true
        if (tok.length >= 2 && docTokens.some((dt) => dt.startsWith(tok))) return true
        if (tok.length >= 2 && skuCompact && skuCompact.startsWith(tok.replace(/\./g, ''))) return true
        return false
    })
}

const filteredProducts = computed(() => {
    const source = allProducts.value
    let result = source.map((item, idx) => ({ item, idx, searchRank: null }))
    let useServerSearchRank = false

    // 1. Search filter (prefers unified server-side ProductSearchService matched IDs for 100% parity)
    if (trimmedSearch.value) {
        const serverSearchNormalized = String(props.initialSearch || '').trim()
        if (
            Array.isArray(props.searchMatchedIds) &&
            trimmedSearch.value === serverSearchNormalized
        ) {
            const rankById = new Map()
            props.searchMatchedIds.forEach((id, rank) => {
                rankById.set(String(id), rank)
            })
            useServerSearchRank = true
            result = result
                .filter(({ item }) => rankById.has(String(item.id)))
                .map((entry) => ({
                    ...entry,
                    searchRank: rankById.get(String(entry.item.id)),
                }))
        } else {
            result = result.filter(({ item }) =>
                matchesNormalizedFallback(item, trimmedSearch.value)
            )
        }
    }

    // 2. 3-Tier Category Filter (L0 -> L1 -> L2 traversal)
    if (selectedCategoryIds.value.length > 0) {
        const selSet = new Set(selectedCategoryIds.value.map(String))
        const allowedIdSet = new Set(selSet)
        const allowedSlugSet = new Set()
        const ancestorAllowedIdSet = new Set()

        selectedCategoryIds.value.forEach((id) => {
            const node = categoryIndex.value.nodeById.get(String(id))
            if (node) {
                node.descendantIds.forEach((dId) => allowedIdSet.add(String(dId)))
                node.descendantSlugs.forEach((dSlug) => allowedSlugSet.add(dSlug))
            }
        })

        // Include L1 / L0 parent IDs ONLY when ALL of their children are selected
        for (const root of categoryIndex.value.roots) {
            let rootAllSelected = root.children.length > 0
            for (const l1 of root.children) {
                if (l1.children.length > 0) {
                    const l1All = l1.children.every((l2) => selSet.has(String(l2.id)))
                    if (l1All) {
                        allowedIdSet.add(String(l1.id))
                        allowedSlugSet.add(l1.slug.toLowerCase())
                        ancestorAllowedIdSet.add(String(l1.id))
                    } else {
                        rootAllSelected = false
                    }
                } else if (!selSet.has(String(l1.id))) {
                    rootAllSelected = false
                }
            }
            if (rootAllSelected) {
                allowedIdSet.add(String(root.id))
                allowedSlugSet.add(root.slug.toLowerCase())
                ancestorAllowedIdSet.add(String(root.id))
            }
        }

        result = result.filter(({ item }) => {
            if (Array.isArray(item.categories) && item.categories.length > 0) {
                return item.categories.some((c) =>
                    categoryMatchesAllowed(c, allowedIdSet, allowedSlugSet, ancestorAllowedIdSet)
                )
            }
            if (item.category && typeof item.category === 'object') {
                return categoryMatchesAllowed(
                    item.category,
                    allowedIdSet,
                    allowedSlugSet,
                    ancestorAllowedIdSet
                )
            }
            return false
        })
    } else if (unmatchedSubcategorySlug.value || unmatchedCategorySlug.value) {
        const targetSlug = (unmatchedSubcategorySlug.value || unmatchedCategorySlug.value).toLowerCase()
        result = result.filter(({ item }) => {
            if (!Array.isArray(item.categories)) return false
            return item.categories.some(
                (c) =>
                    String(c?.slug || '').toLowerCase() === targetSlug ||
                    String(c?.default_parent?.slug || '').toLowerCase() === targetSlug ||
                    String(c?.default_parent?.default_parent?.slug || '').toLowerCase() === targetSlug
            )
        })
    }

    // 3. Sorting
    if (sortBy.value === 'newest') {
        result.sort((a, b) => Number(b.item.id || 0) - Number(a.item.id || 0))
    } else if (sortBy.value === 'name_asc') {
        result.sort((a, b) =>
            String(a.item.title || a.item.name || '').localeCompare(
                String(b.item.title || b.item.name || ''),
                currentLocale.value
            )
        )
    } else if (sortBy.value === 'name_desc') {
        result.sort((a, b) =>
            String(b.item.title || b.item.name || '').localeCompare(
                String(a.item.title || a.item.name || ''),
                currentLocale.value
            )
        )
    } else if (useServerSearchRank) {
        // When searching under default sort, preserve ProductSearchService relevance ranking
        result.sort((a, b) => (a.searchRank ?? 0) - (b.searchRank ?? 0) || a.idx - b.idx)
    } else {
        // popular: featured first while preserving CMS position order
        result.sort(
            (a, b) =>
                (b.item.is_featured ? 1 : 0) - (a.item.is_featured ? 1 : 0) || a.idx - b.idx
        )
    }

    return result.map((entry) => entry.item)
})

const totalFilteredCount = computed(() => {
    if (isServerPaginated.value) {
        return Math.max(0, Number(props.pagination?.total ?? allProducts.value.length))
    }
    return filteredProducts.value.length
})

const totalPages = computed(() => {
    if (isServerPaginated.value) {
        return Math.max(1, Number(props.pagination?.last_page ?? 1))
    }
    return Math.max(1, Math.ceil(filteredProducts.value.length / PAGE_SIZE))
})

const paginatedProducts = computed(() => {
    if (isServerPaginated.value) {
        return allProducts.value
    }
    const safePage = Math.min(Math.max(1, currentPage.value), totalPages.value)
    const start = (safePage - 1) * PAGE_SIZE
    return filteredProducts.value.slice(start, start + PAGE_SIZE)
})

const displayRangeStart = computed(() => {
    if (totalFilteredCount.value === 0) return 0
    if (isServerPaginated.value && typeof props.pagination?.from === 'number') {
        return props.pagination.from
    }
    const safePage = Math.min(Math.max(1, currentPage.value), totalPages.value)
    return (safePage - 1) * PAGE_SIZE + 1
})

const displayRangeEnd = computed(() => {
    if (totalFilteredCount.value === 0) return 0
    if (isServerPaginated.value && typeof props.pagination?.to === 'number') {
        return props.pagination.to
    }
    return Math.min(displayRangeStart.value + paginatedProducts.value.length - 1, totalFilteredCount.value)
})

// ---------------------------------------------------------------------------
// Interaction Handlers
// ---------------------------------------------------------------------------
function handleSelectedIdsUpdate(nextIds) {
    unmatchedCategorySlug.value = ''
    unmatchedSubcategorySlug.value = ''
    selectedCategoryIds.value = Array.isArray(nextIds) ? nextIds : []
    currentPage.value = 1
    syncBrowserUrl()
}

function removeChip(chip) {
    if (chip.isUnmatched) {
        unmatchedCategorySlug.value = ''
        unmatchedSubcategorySlug.value = ''
    } else if (Array.isArray(chip.removeIds)) {
        const removeSet = new Set(chip.removeIds.map(String))
        selectedCategoryIds.value = selectedCategoryIds.value.filter(
            (id) => !removeSet.has(String(id))
        )
    }
    currentPage.value = 1
    syncBrowserUrl()
}

function clearSearch() {
    searchKeyword.value = ''
    currentPage.value = 1
    syncBrowserUrl()
}

function resetAllFilters() {
    searchKeyword.value = ''
    selectedCategoryIds.value = []
    unmatchedCategorySlug.value = ''
    unmatchedSubcategorySlug.value = ''
    sortBy.value = 'popular'
    currentPage.value = 1
    syncBrowserUrl()
}

function selectSort(value) {
    sortBy.value = value
    isSortOpen.value = false
    currentPage.value = 1
    syncBrowserUrl()
}

function handlePageChange(nextPage) {
    if (nextPage < 1 || nextPage > totalPages.value || nextPage === currentPage.value) return
    cancelScrollRestoration()
    currentPage.value = nextPage
    syncBrowserUrl()

    if (typeof window !== 'undefined') {
        const el = productCatalogTop.value || document.getElementById('product-catalog-section')
        if (el) {
            const rect = el.getBoundingClientRect()
            const targetTop = Math.max(0, window.pageYOffset + rect.top - 104)
            window.scrollTo({ top: targetTop, behavior: 'smooth' })
        }
    }
}

function handleEmptyStateClick(e) {
    const anchor = e.target?.closest?.('a')
    if (!anchor) return
    const href = anchor.getAttribute('href') || ''
    const baseProducts = productsIndexHref.value.split('?')[0]
    if (href === productsIndexHref.value || href === baseProducts) {
        e.preventDefault()
        e.stopPropagation()
        resetAllFilters()
    }
}

function handleDocumentClick(e) {
    if (sortDropdownRef.value && !sortDropdownRef.value.contains(e.target)) {
        isSortOpen.value = false
    }
}

function handleKeydown(e) {
    if (e.key === 'Escape') {
        if (isSortOpen.value) isSortOpen.value = false
        if (isMobileFilterOpen.value) isMobileFilterOpen.value = false
    }
}

watch(isMobileFilterOpen, (open) => {
    if (typeof document !== 'undefined') {
        document.body.classList.toggle('overflow-hidden', open)
    }
})

watch(totalPages, (nextTotal) => {
    if (currentPage.value > nextTotal) {
        currentPage.value = nextTotal
    }
})

watch(
    [() => page.url?.value ?? page.url, () => props.activeCategory?.id, () => props.activeCategory?.slug],
    ([newUrl]) => {
        initFiltersFromUrl(typeof newUrl === 'string' ? newUrl : null)
    }
)

let removeInertiaListener = null

onMounted(() => {
    if (typeof document !== 'undefined') {
        document.addEventListener('click', handleDocumentClick)
        document.addEventListener('keydown', handleKeydown)
    }
    if (typeof window !== 'undefined') {
        if (isInitialReloadSession.value) {
            const savedY = readSavedScrollY()
            if (savedY !== null && savedY > 0) {
                restoreScrollPosition(savedY)
            }
        } else {
            clearSavedScrollY()
        }

        window.addEventListener('scroll', handleWindowScroll, { passive: true })
        window.addEventListener('beforeunload', handlePageUnload)
        window.addEventListener('pagehide', handlePageUnload)
    }
    if (typeof Inertia?.on === 'function') {
        removeInertiaListener = Inertia.on('navigate', (event) => {
            const nextUrl = event?.detail?.page?.url
            if (typeof nextUrl === 'string') {
                initFiltersFromUrl(nextUrl)
            }
            if (isRestoringScroll && pendingRestoreScrollY !== null && typeof window !== 'undefined') {
                const normalizedNext =
                    typeof nextUrl === 'string'
                        ? nextUrl.replace(/^https?:\/\/[^/]+/, '').split('#')[0]
                        : ''
                const currentKey = `${window.location.pathname}${window.location.search}`
                if (normalizedNext && normalizedNext !== currentKey) {
                    cancelScrollRestoration()
                } else {
                    const targetY = pendingRestoreScrollY
                    if (typeof window.requestAnimationFrame === 'function') {
                        window.requestAnimationFrame(() => {
                            if (isRestoringScroll && pendingRestoreScrollY === targetY) {
                                applyScrollY(targetY)
                            }
                        })
                    } else {
                        applyScrollY(targetY)
                    }
                }
            }
        })
    }
})

onBeforeUnmount(() => {
    cancelScrollRestoration()
    if (scrollSaveTimer !== null) {
        clearTimeout(scrollSaveTimer)
        scrollSaveTimer = null
    }
    if (typeof window !== 'undefined') {
        window.removeEventListener('scroll', handleWindowScroll)
        window.removeEventListener('beforeunload', handlePageUnload)
        window.removeEventListener('pagehide', handlePageUnload)
    }
    if (typeof document !== 'undefined') {
        document.removeEventListener('click', handleDocumentClick)
        document.removeEventListener('keydown', handleKeydown)
        document.body.classList.remove('overflow-hidden')
    }
    if (typeof removeInertiaListener === 'function') {
        removeInertiaListener()
    }
})
</script>
