<template>
    <Transition name="search-modal-fade">
        <div
            v-if="isOpen"
            class="fixed inset-0 bg-[#00284B]/60 backdrop-blur-sm z-[1050] flex items-start justify-center pt-16 sm:pt-24 px-4 overflow-y-auto"
            @click.self="close"
            role="dialog"
            aria-modal="true"
            :aria-label="tt('Tìm kiếm sản phẩm')"
        >
            <!-- Modal Dialog Container -->
            <div
                class="w-full max-w-2xl bg-[#FFFFFF] border border-[#E3E8EF] rounded-[12px] shadow-2xl overflow-hidden flex flex-col my-auto sm:my-0 transition-all transform duration-200"
                @click.stop
            >
                <!-- Top Input Bar -->
                <div class="relative flex items-center px-4 sm:px-5 border-b border-[#E3E8EF] bg-[#F8FAFC]">
                    <!-- Clickable Search Icon Button (44px touch-safe hitbox) -->
                    <button
                        type="button"
                        @click="submitSearch"
                        class="w-11 h-11 -ml-2 mr-1 rounded-full inline-flex items-center justify-center text-[#005EA4] hover:text-[#004D86] hover:bg-[#EEF2F6] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#005EA4] transition-colors cursor-pointer shrink-0"
                        :title="tt('Tìm kiếm')"
                        :aria-label="tt('Tìm kiếm')"
                    >
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </button>

                    <!-- Search Input -->
                    <input
                        ref="searchInput"
                        v-model="keyword"
                        type="text"
                        class="w-full bg-transparent text-[#00284B] placeholder-[#808080] text-base sm:text-lg focus:outline-none py-4 sm:py-4.5 pr-2 font-normal"
                        :placeholder="tt('Tìm kiếm xích tải, phụ tùng thang cuốn, quạt BLDC...')"
                        @keydown.esc="close"
                        @keydown.enter.prevent="handleEnterKey"
                    />

                    <!-- Actions in Input: Clear button -->
                    <div v-if="keyword" class="flex items-center shrink-0 ml-2">
                        <!-- Clear input button -->
                        <button
                            type="button"
                            @click="clearKeyword"
                            class="group w-11 h-11 -mr-2 rounded-full inline-flex items-center justify-center text-[#697586] hover:text-[#00284B] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#005EA4] transition-colors cursor-pointer"
                            :title="tt('Xóa từ khóa')"
                            :aria-label="tt('Xóa từ khóa')"
                        >
                            <span class="w-7 h-7 rounded-full flex items-center justify-center group-hover:bg-[#E3E8EF] transition-colors">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </span>
                        </button>
                    </div>
                </div>

                <!-- Modal Content Body -->
                <div class="p-4 sm:p-5 pb-5 sm:pb-6 max-h-[60vh] sm:max-h-[480px] overflow-y-auto custom-scrollbar space-y-4">
                    <!-- 1. Trạng thái Đang tải (Skeleton Loading) -->
                    <div v-if="isLoading" class="space-y-3 py-1">
                        <div
                            v-for="n in 3"
                            :key="n"
                            class="animate-pulse flex items-center gap-3.5 p-3 rounded-xl bg-[#F8FAFC] border border-[#E3E8EF]"
                        >
                            <div class="w-12 h-12 rounded-lg bg-[#E3E8EF] shrink-0"></div>
                            <div class="flex-1 space-y-2">
                                <div class="h-4 bg-[#E3E8EF] rounded w-3/5"></div>
                                <div class="h-3 bg-[#EEF2F6] rounded w-2/5"></div>
                            </div>
                            <div class="w-16 h-4 bg-[#E3E8EF] rounded shrink-0"></div>
                        </div>
                    </div>

                    <!-- 2. Trạng thái Chưa gõ từ khóa: Gợi ý từ khóa & Sản phẩm nổi bật -->
                    <div v-else-if="!keyword.trim()" class="space-y-5">
                        <!-- Gợi ý từ khóa phổ biến (100% CMS-driven via $page.props.popular_keywords) -->
                        <div v-if="popularTags.length > 0">
                            <div class="flex items-center gap-2 mb-2.5">
                                <svg class="w-4 h-4 text-[#005EA4]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                </svg>
                                <span class="text-xs font-semibold text-[#005EA4] uppercase tracking-wider">
                                    {{ tt('Gợi ý tìm kiếm phổ biến') }}
                                </span>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <button
                                    v-for="(tag, index) in popularTags"
                                    :key="index"
                                    type="button"
                                    @click="selectTag(tag.keyword)"
                                    class="px-3 py-1.5 rounded-lg text-xs font-medium text-[#364152] bg-[#EEF2F6] border border-[#E3E8EF] hover:border-[#005EA4] hover:text-[#005EA4] hover:bg-[#C9E0FF]/40 transition-all duration-200 cursor-pointer"
                                >
                                    {{ tag.label }}
                                </button>
                            </div>
                        </div>

                        <!-- Sản phẩm đề xuất ban đầu -->
                        <div v-if="results.length > 0">
                            <div class="flex items-center justify-between mb-2.5">
                                <span class="text-xs font-semibold text-[#005EA4] uppercase tracking-wider">
                                    {{ tt('Sản phẩm nổi bật') }}
                                </span>
                                <span class="text-xs text-[#697586]">
                                    {{ results.length }} {{ tt('sản phẩm') }}
                                </span>
                            </div>

                            <div class="space-y-2">
                                <Link
                                    v-for="product in results"
                                    :key="product.id"
                                    :href="getProductUrl(product)"
                                    @click="close"
                                    class="group flex items-center justify-between p-3 rounded-xl bg-[#FFFFFF] hover:bg-[#F8FAFC] border border-[#E3E8EF] hover:border-[#005EA4] transition-all duration-200 cursor-pointer shadow-xs hover:shadow-[0_4px_14px_rgba(0,94,164,0.10)]"
                                >
                                    <div class="flex items-center gap-3.5 min-w-0">
                                        <!-- Thumbnail -->
                                        <div class="w-12 h-12 rounded-lg bg-[#F8FAFC] border border-[#E3E8EF] overflow-hidden shrink-0 flex items-center justify-center">
                                            <img
                                                v-if="product.image && (product.image.url || product.image)"
                                                :src="product.image.url || product.image"
                                                :alt="product.name || product.title"
                                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                                loading="lazy"
                                            />
                                            <svg v-else class="w-6 h-6 text-[#9AA4B2]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                            </svg>
                                        </div>

                                        <!-- Meta Info -->
                                        <div class="min-w-0">
                                            <h4 class="text-sm font-medium text-[#00284B] group-hover:text-[#005EA4] transition-colors truncate">
                                                {{ product.name || product.title }}
                                            </h4>
                                            <div class="flex items-center gap-2 mt-0.5 text-xs text-[#005EA4]">
                                                <span v-if="product.category_name || (product.category && (product.category.name || product.category.title))" class="truncate max-w-[140px]">
                                                    {{ tt(product.category_name || (product.category && (product.category.name || product.category.title))) }}
                                                </span>
                                                <span v-if="(product.category_name || product.category) && (product.material || product.print_technology)" class="text-[#CDD5DF]">•</span>
                                                <span v-if="product.material || product.print_technology" class="text-[#697586] truncate max-w-[130px]">
                                                    {{ tt(product.material) || tt(product.print_technology) }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- CTA -->
                                    <div class="text-right shrink-0 pl-3">
                                        <div class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#005EA4] group-hover:text-[#004D86] group-hover:translate-x-0.5 transition-all">
                                            <span>{{ tt('Xem chi tiết') }}</span>
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                            </svg>
                                        </div>
                                    </div>
                                </Link>
                            </div>
                        </div>
                    </div>

                    <!-- 3. Trạng thái Có kết quả tìm kiếm -->
                    <div v-else-if="results.length > 0" class="space-y-3">
                        <div class="flex items-center justify-between px-1 gap-2">
                            <span class="text-xs font-semibold text-[#005EA4] uppercase tracking-wider">
                                {{ tt('Kết quả sản phẩm') }} ({{ displayTotal }})
                            </span>
                            <span class="text-xs text-[#697586] truncate">
                                {{ tt('Tìm thấy cho') }} "<span class="text-[#00284B] font-semibold">{{ keyword.trim() }}</span>"
                            </span>
                        </div>

                        <div class="space-y-2">
                            <Link
                                v-for="product in results"
                                :key="product.id"
                                :href="getProductUrl(product)"
                                @click="close"
                                class="group flex items-center justify-between p-3 rounded-xl bg-[#FFFFFF] hover:bg-[#F8FAFC] border border-[#E3E8EF] hover:border-[#005EA4] transition-all duration-200 cursor-pointer shadow-xs hover:shadow-[0_4px_14px_rgba(0,94,164,0.10)]"
                            >
                                <div class="flex items-center gap-3.5 min-w-0">
                                    <!-- Thumbnail -->
                                    <div class="w-12 h-12 rounded-lg bg-[#F8FAFC] border border-[#E3E8EF] overflow-hidden shrink-0 flex items-center justify-center">
                                        <img
                                            v-if="product.image && (product.image.url || product.image)"
                                            :src="product.image.url || product.image"
                                            :alt="product.name || product.title"
                                            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                            loading="lazy"
                                        />
                                        <svg v-else class="w-6 h-6 text-[#9AA4B2]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                        </svg>
                                    </div>

                                    <!-- Meta Info -->
                                    <div class="min-w-0">
                                        <h4 class="text-sm font-medium text-[#00284B] group-hover:text-[#005EA4] transition-colors truncate">
                                            {{ product.name || product.title }}
                                        </h4>
                                        <div class="flex items-center gap-2 mt-0.5 text-xs text-[#005EA4]">
                                            <span v-if="product.category_name || (product.category && (product.category.name || product.category.title))" class="truncate max-w-[140px]">
                                                {{ tt(product.category_name || (product.category && (product.category.name || product.category.title))) }}
                                            </span>
                                            <span v-if="(product.category_name || product.category) && (product.material || product.print_technology)" class="text-[#CDD5DF]">•</span>
                                            <span v-if="product.material || product.print_technology" class="text-[#697586] truncate max-w-[130px]">
                                                {{ tt(product.material) || tt(product.print_technology) }}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <!-- CTA -->
                                <div class="text-right shrink-0 pl-3">
                                    <div class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#005EA4] group-hover:text-[#004D86] group-hover:translate-x-0.5 transition-all">
                                        <span>{{ tt('Xem chi tiết') }}</span>
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                        </svg>
                                    </div>
                                </div>
                            </Link>
                        </div>

                        <!-- Footer CTA: View All Results -->
                        <div class="pt-3 border-t border-[#E3E8EF]">
                            <button
                                type="button"
                                @click="viewAllResults"
                                class="w-full min-h-[44px] px-4 py-2.5 rounded-[8px] bg-[#EEF2F6] hover:bg-[#C9E0FF]/40 border border-[#E3E8EF] hover:border-[#005EA4] text-[#005EA4] hover:text-[#004D86] text-xs sm:text-sm font-semibold inline-flex items-center justify-center gap-2 transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#005EA4]"
                            >
                                <span class="truncate">
                                    {{ tt('Xem tất cả') }} {{ displayTotal }} {{ tt('kết quả cho') }} "{{ keyword.trim() }}"
                                </span>
                                <span aria-hidden="true" class="shrink-0">&rarr;</span>
                            </button>
                        </div>
                    </div>

                    <!-- 4. Trạng thái Không tìm thấy kết quả -->
                    <div v-else class="py-10 text-center space-y-3">
                        <div class="w-14 h-14 mx-auto rounded-full bg-[#EEF2F6] border border-[#E3E8EF] flex items-center justify-center text-[#005EA4]">
                            <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <h4 class="text-base font-medium text-[#00284B]">
                            {{ tt('Không tìm thấy sản phẩm phù hợp') }}
                        </h4>
                        <p class="text-xs sm:text-sm text-[#4B5565] max-w-sm mx-auto">
                            {{ tt('Không tìm thấy sản phẩm nào khớp với từ khóa') }} "<span class="text-[#005EA4] font-semibold">{{ keyword }}</span>". {{ tt('Vui lòng thử từ khóa khác hoặc duyệt bộ sưu tập.') }}
                        </p>
                        <div class="pt-2">
                            <Link
                                :href="productsIndexUrl"
                                @click="close"
                                class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg text-xs sm:text-sm font-semibold text-[#FAFAFA] bg-[#005EA4] hover:bg-[#004D86] transition-colors"
                            >
                                <span>{{ tt('Xem tất cả sản phẩm') }}</span>
                                <span aria-hidden="true">&rarr;</span>
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </Transition>
</template>

<script>
import axios from 'axios'
import { Link } from '@inertiajs/inertia-vue3'

export default {
    name: 'SearchModal',
    components: {
        Link,
    },
    props: {
        isOpen: {
            type: Boolean,
            default: false,
        },
    },
    emits: ['close'],
    data() {
        return {
            keyword: '',
            isLoading: false,
            results: [],
            totalResults: 0,
            fetchRequestId: 0,
            debounceTimer: null,
            lastLoadedLocale: '',
        }
    },
    computed: {
        displayTotal() {
            return this.totalResults > 0 ? this.totalResults : this.results.length
        },
        currentLocale() {
            return this.$page?.props?.locale?.current || 'vi'
        },
        productsIndexUrl() {
            const fallback = this.currentLocale === 'en' ? '/en/products' : '/san-pham'
            if (typeof this.route === 'function') {
                try {
                    const url = this.route('products.index')
                    if (url && url !== '#') return url
                } catch (e) {
                    // Fall through to localized fallback
                }
            }
            return fallback
        },
        popularTags() {
            const raw = this.$page?.props?.popular_keywords || []
            if (!Array.isArray(raw)) return []
            return raw
                .map((item) => {
                    if (typeof item === 'string') {
                        const kw = item.trim()
                        return kw ? { label: kw, keyword: kw } : null
                    }
                    if (item && typeof item === 'object') {
                        const kw = String(item.keyword || item.title || item.label || '').trim()
                        return kw ? { label: String(item.label || item.title || kw).trim(), keyword: kw } : null
                    }
                    return null
                })
                .filter(Boolean)
        },
    },
    watch: {
        currentLocale(newLocale, oldLocale) {
            if (newLocale !== oldLocale) {
                this.results = []
                if (this.isOpen) {
                    this.fetchResults(this.keyword || '')
                }
            }
        },
        isOpen(val) {
            if (val) {
                this.$nextTick(() => {
                    this.$refs.searchInput?.focus()
                })
                if (typeof document !== 'undefined') {
                    document.body.classList.add('overflow-hidden')
                }
                // Nếu chưa có kết quả nào hoặc locale thay đổi, nạp sản phẩm gợi ý ban đầu
                if (this.results.length === 0 || this.lastLoadedLocale !== this.currentLocale) {
                    this.fetchResults(this.keyword || '')
                }
            } else {
                if (typeof document !== 'undefined') {
                    document.body.classList.remove('overflow-hidden')
                }
            }
        },
        keyword(newVal) {
            clearTimeout(this.debounceTimer)
            this.debounceTimer = setTimeout(() => {
                this.fetchResults(newVal)
            }, 250)
        },
    },
    beforeUnmount() {
        if (typeof document !== 'undefined') {
            document.body.classList.remove('overflow-hidden')
        }
    },
    methods: {
        close() {
            this.$emit('close')
        },
        clearKeyword() {
            this.keyword = ''
            this.$nextTick(() => {
                this.$refs.searchInput?.focus()
            })
            this.fetchResults('')
        },
        selectTag(tagKeyword) {
            this.keyword = tagKeyword
            this.$nextTick(() => {
                this.$refs.searchInput?.focus()
            })
            this.fetchResults(tagKeyword)
        },
        async fetchResults(searchTerm) {
            const requestId = ++this.fetchRequestId
            this.isLoading = true
            const activeLocale = this.currentLocale || 'vi'
            this.lastLoadedLocale = activeLocale
            try {
                let apiUrl = '/search-v2'
                try {
                    apiUrl = this.route('api.search')
                } catch (e) {
                    apiUrl = '/search-v2'
                }

                const response = await axios.get(apiUrl, {
                    params: {
                        keyword: searchTerm ? searchTerm.trim() : '',
                        limit: 8,
                        locale: activeLocale,
                        use_locale: activeLocale,
                    },
                })

                if (requestId !== this.fetchRequestId) return

                if (response.data && response.data.success) {
                    this.results = response.data.products || []
                    this.totalResults =
                        typeof response.data.total === 'number'
                            ? response.data.total
                            : this.results.length
                } else if (Array.isArray(response.data?.products)) {
                    this.results = response.data.products
                    this.totalResults =
                        typeof response.data.total === 'number'
                            ? response.data.total
                            : this.results.length
                } else {
                    this.results = []
                    this.totalResults = 0
                }
            } catch (err) {
                if (requestId !== this.fetchRequestId) return
                console.error('SearchModal fetch error:', err)
                this.results = []
                this.totalResults = 0
            } finally {
                if (requestId === this.fetchRequestId) {
                    this.isLoading = false
                }
            }
        },
        formatPrice(val) {
            if (!val || isNaN(val) || Number(val) <= 0) return ''
            return new Intl.NumberFormat('vi-VN').format(val) + ' ' + this.tt('đ')
        },
        getProductUrl(product) {
            const prefix = this.productsIndexUrl
            if (!product) return prefix
            const isEn = (this.currentLocale || this.$page?.props?.locale?.current || '').toLowerCase() === 'en'

            if (product.slug) {
                if (typeof this.route === 'function') {
                    try {
                        const url = this.route('products.show', { slug: product.slug })
                        if (url && url !== '#') return url
                    } catch (e) {
                        // Fall through to prefix + slug
                    }
                }
                return `${prefix}/${product.slug}`
            }
            if (typeof product.url === 'string' && product.url) {
                try {
                    const parsed = new URL(product.url, typeof window !== 'undefined' ? window.location.origin : 'http://localhost')
                    return parsed.pathname
                } catch (e) {
                    return product.url
                }
            }
            if (product.url && typeof product.url === 'object') {
                const locKey = isEn ? 'EN' : 'VI'
                const matched = product.url[locKey] || Object.values(product.url)[0]
                if (matched && typeof matched === 'string') {
                    try {
                        const parsed = new URL(matched, typeof window !== 'undefined' ? window.location.origin : 'http://localhost')
                        return parsed.pathname
                    } catch (e) {
                        return matched
                    }
                }
            }
            if (product.id) {
                return `${prefix}/${product.id}`
            }
            return prefix
        },
        goToProduct(product) {
            const url = this.getProductUrl(product)
            this.close()
            if (this.$inertia) {
                this.$inertia.visit(url)
            } else if (typeof window !== 'undefined') {
                window.location.href = url
            }
        },
        viewAllResults() {
            const kw = this.keyword.trim()
            this.close()
            const locale = this.currentLocale || 'vi'
            let targetUrl = locale === 'en' ? '/en/products' : '/san-pham'
            try {
                targetUrl = this.route('products.index', kw ? { search: kw } : {})
            } catch (e) {
                targetUrl = kw
                    ? `${targetUrl}?search=${encodeURIComponent(kw)}`
                    : targetUrl
            }

            if (this.$inertia) {
                this.$inertia.visit(targetUrl)
            } else if (typeof window !== 'undefined') {
                window.location.href = targetUrl
            }
        },
        submitSearch() {
            const kw = this.keyword.trim()
            if (!kw) {
                this.$nextTick(() => {
                    this.$refs.searchInput?.focus()
                })
                return
            }
            this.viewAllResults()
        },
        handleEnterKey(event) {
            if (event && event.isComposing) return
            this.submitSearch()
        },
    },
}
</script>

<style scoped>
/* Modal Fade Transitions */
.search-modal-fade-enter-active,
.search-modal-fade-leave-active {
    transition: opacity 0.2s ease, transform 0.2s ease;
}

.search-modal-fade-enter-from,
.search-modal-fade-leave-to {
    opacity: 0;
    transform: scale(0.97);
}

/* Custom Scrollbar for Search Modal */
.custom-scrollbar::-webkit-scrollbar {
    width: 6px;
}
.custom-scrollbar::-webkit-scrollbar-track {
    background: #F8FAFC;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    background: #CDD5DF;
    border-radius: 9999px;
}
.custom-scrollbar::-webkit-scrollbar-thumb:hover {
    background: #005EA4;
}
</style>
