<template>
    <nav
        v-if="totalPages > 1"
        :aria-label="translate('Phân trang sản phẩm')"
        class="w-full pt-2 flex items-center justify-center"
    >
        <div class="flex flex-wrap items-center justify-center gap-2">
            <!-- Previous Page Link / Disabled Span -->
            <span
                v-if="currentPage <= 1"
                aria-disabled="true"
                :aria-label="translate('Trang trước')"
                class="min-w-[44px] min-h-[44px] md:w-[40px] md:h-[40px] md:min-w-0 md:min-h-0 rounded-[4px] border border-[#E3E8EF] bg-white inline-flex items-center justify-center transition-colors select-none opacity-50 cursor-not-allowed text-[#9AA4B2]"
            >
                <svg
                    width="18"
                    height="18"
                    viewBox="0 0 36 36"
                    fill="none"
                    xmlns="http://www.w3.org/2000/svg"
                    class="w-[18px] h-[18px]"
                    aria-hidden="true"
                >
                    <path
                        d="M22.5 27L13.5 18L22.5 9"
                        stroke="currentColor"
                        stroke-width="4"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    />
                </svg>
            </span>
            <a
                v-else
                :href="buildPageHref(currentPage - 1)"
                rel="prev"
                :aria-label="translate('Trang trước')"
                class="min-w-[44px] min-h-[44px] md:w-[40px] md:h-[40px] md:min-w-0 md:min-h-0 rounded-[4px] border border-[#E3E8EF] bg-white inline-flex items-center justify-center transition-colors select-none focus:outline-none focus-visible:ring-2 focus-visible:ring-[#005EA4] text-[#364152] hover:border-[#005EA4] hover:text-[#005EA4] cursor-pointer"
                @click.prevent="changePage(currentPage - 1)"
            >
                <svg
                    width="18"
                    height="18"
                    viewBox="0 0 36 36"
                    fill="none"
                    xmlns="http://www.w3.org/2000/svg"
                    class="w-[18px] h-[18px]"
                    aria-hidden="true"
                >
                    <path
                        d="M22.5 27L13.5 18L22.5 9"
                        stroke="currentColor"
                        stroke-width="4"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    />
                </svg>
            </a>

            <template v-for="(item, index) in pagesToShow" :key="`${item}-${index}`">
                <span
                    v-if="item === '...'"
                    aria-disabled="true"
                    class="min-w-[44px] min-h-[44px] md:w-[40px] md:h-[40px] md:min-w-0 md:min-h-0 bg-white border border-[#E3E8EF] rounded-[4px] inline-flex items-center justify-center text-[16px] leading-[26px] font-medium text-[#364152] font-sans select-none cursor-default"
                    aria-hidden="true"
                >
                    ...
                </span>
                <a
                    v-else
                    :href="buildPageHref(item)"
                    @click.prevent="changePage(item)"
                    class="min-w-[44px] min-h-[44px] md:w-[40px] md:h-[40px] md:min-w-0 md:min-h-0 rounded-[4px] border inline-flex items-center justify-center text-[16px] leading-[26px] font-medium font-sans transition-colors select-none focus:outline-none focus-visible:ring-2 focus-visible:ring-[#005EA4]"
                    :class="
                        item === currentPage
                            ? 'bg-[#005EA4] border-[#005EA4] text-[#FAFAFA] cursor-default'
                            : 'bg-white border-[#E3E8EF] text-[#364152] hover:border-[#005EA4] hover:text-[#005EA4] cursor-pointer'
                    "
                    :aria-current="item === currentPage ? 'page' : undefined"
                    :aria-label="`${translate('Trang')} ${item}`"
                >
                    {{ item }}
                </a>
            </template>

            <!-- Next Page Link / Disabled Span -->
            <span
                v-if="currentPage >= totalPages"
                aria-disabled="true"
                :aria-label="translate('Trang tiếp theo')"
                class="min-w-[44px] min-h-[44px] md:w-[40px] md:h-[40px] md:min-w-0 md:min-h-0 rounded-[4px] border border-[#E3E8EF] bg-white inline-flex items-center justify-center transition-colors select-none opacity-50 cursor-not-allowed text-[#9AA4B2]"
            >
                <svg
                    width="18"
                    height="18"
                    viewBox="0 0 36 36"
                    fill="none"
                    xmlns="http://www.w3.org/2000/svg"
                    class="w-[18px] h-[18px]"
                    aria-hidden="true"
                >
                    <path
                        d="M13.5 27L22.5 18L13.5 9"
                        stroke="currentColor"
                        stroke-width="4"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    />
                </svg>
            </span>
            <a
                v-else
                :href="buildPageHref(currentPage + 1)"
                rel="next"
                :aria-label="translate('Trang tiếp theo')"
                class="min-w-[44px] min-h-[44px] md:w-[40px] md:h-[40px] md:min-w-0 md:min-h-0 rounded-[4px] border border-[#E3E8EF] bg-white inline-flex items-center justify-center transition-colors select-none focus:outline-none focus-visible:ring-2 focus-visible:ring-[#005EA4] text-[#364152] hover:border-[#005EA4] hover:text-[#005EA4] cursor-pointer"
                @click.prevent="changePage(currentPage + 1)"
            >
                <svg
                    width="18"
                    height="18"
                    viewBox="0 0 36 36"
                    fill="none"
                    xmlns="http://www.w3.org/2000/svg"
                    class="w-[18px] h-[18px]"
                    aria-hidden="true"
                >
                    <path
                        d="M13.5 27L22.5 18L13.5 9"
                        stroke="currentColor"
                        stroke-width="4"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    />
                </svg>
            </a>
        </div>
    </nav>
</template>

<script setup>
import { computed } from 'vue'
import { useTranslate } from '@/composables/useTranslate.js'

const props = defineProps({
    currentPage: {
        type: Number,
        required: true,
    },
    totalPages: {
        type: Number,
        required: true,
    },
})

const emit = defineEmits(['change-page'])
const { translate, page, isEn } = useTranslate()

const pagesToShow = computed(() => {
    const total = Math.max(1, Number(props.totalPages) || 1)
    const current = Math.min(Math.max(1, Number(props.currentPage) || 1), total)

    if (total <= 6) {
        return Array.from({ length: total }, (_, idx) => idx + 1)
    }

    if (current <= 3) {
        return [1, 2, 3, 4, '...', total]
    }

    if (current >= total - 2) {
        return [1, '...', total - 3, total - 2, total - 1, total]
    }

    return [1, '...', current - 1, current, current + 1, '...', total]
})

function buildPageHref(targetPage) {
    const rawUrl =
        (typeof window !== 'undefined' && window.location
            ? `${window.location.pathname}${window.location.search}`
            : '') ||
        (typeof page?.url === 'string' ? page.url : page?.url?.value) ||
        (isEn.value ? '/en/products' : '/san-pham')

    const cleanRaw = String(rawUrl).replace(/^https?:\/\/[^/]+/i, '').split('#')[0]
    const [rawPath, rawQuery = ''] = cleanRaw.split('?')
    const pathname = rawPath ? (rawPath.startsWith('/') ? rawPath : `/${rawPath}`) : (isEn.value ? '/en/products' : '/san-pham')
    const params = new URLSearchParams(rawQuery)

    if (Number(targetPage) > 1) {
        params.set('page', String(targetPage))
    } else {
        params.delete('page')
    }

    const qs = params.toString()
    return qs ? `${pathname}?${qs}` : pathname
}

function changePage(targetPage) {
    if (targetPage < 1 || targetPage > props.totalPages || targetPage === props.currentPage) {
        return
    }
    emit('change-page', targetPage)
}
</script>
