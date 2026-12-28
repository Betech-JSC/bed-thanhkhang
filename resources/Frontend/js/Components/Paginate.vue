<template>
    <nav
        aria-label="Pagination"
        class="flex items-center mx-auto space-x-2 py-2 px-4 rounded-2xl border border-gray-warm-300 bg-gray-warm-100 w-fit"
    >
        <span
            v-if="currentPage <= 1"
            aria-disabled="true"
            class="label-2 font-sans text-gray-warm-400 px-[14px] py-2 border border-gray-warm-300 rounded-lg opacity-50 cursor-not-allowed"
        >
            Previous
        </span>
        <a
            v-else
            :href="buildPageHref(currentPage - 1)"
            rel="prev"
            @click.prevent="changePage(currentPage - 1)"
            class="label-2 font-sans text-gray-warm-700 px-[14px] py-2 border border-gray-warm-300 rounded-lg"
        >
            Previous
        </a>

        <template v-for="(page, index) in pagesToShow" :key="index">
            <span
                v-if="page === '...'"
                aria-disabled="true"
                class="w-10 h-10 flex items-center justify-center text-[14px] font-medium bg-transparent text-gray-warm-500 cursor-default"
            >
                {{ page }}
            </span>
            <a
                v-else
                :href="buildPageHref(page)"
                :aria-current="currentPage === page ? 'page' : undefined"
                @click.prevent="changePage(page)"
                :class="{
                    'bg-[#2F49D9] text-white rounded-[20px]': currentPage === page,
                    'bg-transparent text-gray-warm-500': currentPage !== page,
                }"
                class="w-10 h-10 flex items-center justify-center text-[14px] font-medium"
            >
                {{ page }}
            </a>
        </template>

        <span
            v-if="currentPage >= totalPages"
            aria-disabled="true"
            class="label-2 font-sans text-gray-warm-400 px-[14px] py-2 border border-gray-warm-300 rounded-lg opacity-50 cursor-not-allowed"
        >
            Next
        </span>
        <a
            v-else
            :href="buildPageHref(currentPage + 1)"
            rel="next"
            @click.prevent="changePage(currentPage + 1)"
            class="label-2 font-sans text-gray-warm-700 px-[14px] py-2 border border-gray-warm-300 rounded-lg"
        >
            Next
        </a>
    </nav>
</template>

<script>
export default {
    props: {
        total: Number,
        perPage: Number,
        currentPage: Number,
    },
    computed: {
        totalPages() {
            return Math.ceil(this.total / this.perPage)
        },
        pagesToShow() {
            const pages = []
            const total = this.totalPages
            const current = this.currentPage

            if (total <= 7) {
                for (let i = 1; i <= total; i++) {
                    pages.push(i)
                }
            } else {
                pages.push(1)

                if (current > 4) {
                    pages.push('...')
                }

                const startPage = Math.max(2, current - 1)
                const endPage = Math.min(total - 1, current + 1)

                for (let i = startPage; i <= endPage; i++) {
                    pages.push(i)
                }

                if (current < total - 3) {
                    pages.push('...')
                }

                pages.push(total)
            }

            return pages
        },
    },
    methods: {
        buildPageHref(page) {
            const rawUrl =
                (typeof window !== 'undefined' && window.location
                    ? `${window.location.pathname}${window.location.search}`
                    : '') ||
                (this.$page?.url || '/')
            const cleanRaw = String(rawUrl).replace(/^https?:\/\/[^/]+/i, '').split('#')[0]
            const [rawPath, rawQuery = ''] = cleanRaw.split('?')
            const pathname = rawPath ? (rawPath.startsWith('/') ? rawPath : `/${rawPath}`) : '/'
            const params = new URLSearchParams(rawQuery)
            if (Number(page) > 1) {
                params.set('page', String(page))
            } else {
                params.delete('page')
            }
            const qs = params.toString()
            return qs ? `${pathname}?${qs}` : pathname
        },
        changePage(page) {
            if (page !== this.currentPage && page >= 1 && page <= this.totalPages) {
                this.$emit('page-changed', page)
                if (typeof window !== 'undefined') {
                    window.scrollTo({
                        top: 0,
                        behavior: 'smooth',
                    })
                }
            }
        },
    },
}
</script>
