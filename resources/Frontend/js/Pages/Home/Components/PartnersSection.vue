<template>
    <section
        v-if="isEnabled && normalizedItems.length > 0"
        id="partners-section"
        data-testid="home-partners-section"
        class="w-full bg-surface"
    >
        <div class="app-container-narrow py-8 md:py-10 lg:py-0">
            <div
                v-if="sectionTitle"
                class="flex items-start gap-2 lg:gap-[10px] mb-5 md:mb-6 lg:mb-8"
            >
                <span
                    class="mt-[7px] lg:mt-[9px] w-[10px] h-[10px] lg:w-3 lg:h-3 rounded-[2px] bg-primary shrink-0"
                    aria-hidden="true"
                />
                <h2 class="font-bold text-[16px] lg:text-[18px] leading-[24px] lg:leading-[1.6] text-primary">
                    {{ sectionTitle }}
                </h2>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4 lg:gap-6">
                <template v-for="(item, idx) in normalizedItems" :key="item.id || idx">
                    <a
                        v-if="item.link"
                        :href="item.link"
                        :target="item.target"
                        :rel="item.target === '_blank' ? 'noopener noreferrer' : undefined"
                        :aria-label="item.title || item.imageAlt"
                        class="h-[64px] md:h-[80px] px-4 py-3 flex items-center justify-center rounded-card border border-surface-200 bg-surface-white hover:border-primary/40 shadow-xs transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                    >
                        <img
                            :src="item.imageUrl"
                            :alt="item.imageAlt"
                            width="160"
                            height="64"
                            class="max-h-full max-w-[160px] w-auto object-contain"
                            loading="lazy"
                            decoding="async"
                        />
                    </a>
                    <div
                        v-else
                        class="h-[64px] md:h-[80px] px-4 py-3 flex items-center justify-center rounded-card border border-surface-200 bg-surface-white shadow-xs"
                    >
                        <img
                            :src="item.imageUrl"
                            :alt="item.imageAlt"
                            width="160"
                            height="64"
                            class="max-h-full max-w-[160px] w-auto object-contain"
                            loading="lazy"
                            decoding="async"
                        />
                    </div>
                </template>
            </div>
        </div>
    </section>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
    section: {
        type: Object,
        default: () => ({ enabled: false, title: '', items: [] }),
    },
})

function normalizeImageUrl(url) {
    if (!url || typeof url !== 'string') return ''
    const trimmed = url.trim()
    if (!trimmed) return ''
    if (trimmed.includes('/static/assets/')) {
        return trimmed.replace(/^https?:\/\/[^/]+/, '').replace('/static/', '/')
    }
    return trimmed
}

function normalizeLink(raw) {
    if (typeof raw !== 'string') return ''
    const trimmed = raw.trim()
    if (!trimmed || trimmed === '#') return ''
    return trimmed
}

const isEnabled = computed(() => {
    const raw = props.section?.enabled
    if (typeof raw === 'boolean') return raw
    if (typeof raw === 'number') return raw === 1
    if (typeof raw === 'string') {
        const normalized = raw.trim().toLowerCase()
        return normalized === '1' || normalized === 'true' || normalized === 'yes'
    }
    return false
})

const sectionTitle = computed(() => {
    const raw = props.section?.title
    return typeof raw === 'string' ? raw.trim() : ''
})

const normalizedItems = computed(() => {
    const rawList = props.section?.items
    if (!Array.isArray(rawList)) return []

    return rawList
        .filter((item) => item && typeof item === 'object')
        .map((item, idx) => {
            const rawImg = item.image
            const imageUrl = normalizeImageUrl(
                typeof rawImg === 'string' ? rawImg : rawImg?.url || rawImg?.path || ''
            )
            if (!imageUrl) return null
            const title = typeof item.title === 'string' ? item.title.trim() : ''
            const altFromImg = typeof rawImg === 'object' && typeof rawImg?.alt === 'string' ? rawImg.alt.trim() : ''
            const link = normalizeLink(item.link)
            const target = typeof item.target === 'string' && item.target.trim() ? item.target.trim() : '_blank'

            return {
                id: item.id ?? idx,
                title,
                imageUrl,
                imageAlt: altFromImg || title,
                link,
                target,
            }
        })
        .filter(Boolean)
})
</script>
