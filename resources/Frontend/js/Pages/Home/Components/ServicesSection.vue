<template>
    <section
        v-if="hasContent"
        id="why-choose-us-section"
        class="bg-[#FAFAFA] pt-3 pb-0 md:pt-12 lg:pt-0 lg:pb-5"
    >
        <!-- Top Title Row (Figma 1171:41561 / 1314:52051 — 1152px narrow container) -->
        <div v-if="trust?.heading" class="app-container-narrow mb-4 md:mb-6 lg:mb-8">
            <div
                class="flex items-start gap-2 lg:gap-[10px]"
                :style="[bannerFlexJustifyStyle, bannerAlignStyle]"
            >
                <span class="mt-[7px] lg:mt-[9px] w-[10px] h-[10px] lg:w-3 lg:h-3 rounded-[2px] bg-[#005EA4] shrink-0" aria-hidden="true" />
                <h2
                    class="font-bold text-[16px] lg:text-[18px] leading-[24px] lg:leading-[1.6] text-[#005EA4]"
                    :style="bannerTitleStyle"
                >
                    {{ trust.heading }}
                </h2>
            </div>
        </div>

        <!-- Full-Bleed Trust Banner (Figma 1264:48080 — 578px default Desktop, expands cleanly for longer text; Figma 1314:52054 — min-h 611px Mobile) -->
        <div
            v-if="trustItems.length > 0"
            class="relative w-full overflow-hidden bg-[#00284B] min-h-[611px] lg:min-h-[578px] flex items-center"
        >
            <!-- Background Photo -->
            <picture v-if="bannerUrl" class="absolute inset-0 block w-full h-full pointer-events-none select-none">
                <source
                    v-if="bannerMobileUrl && bannerMobileUrl !== bannerUrl"
                    media="(max-width: 767px)"
                    :srcset="bannerMobileUrl"
                />
                <img
                    :src="bannerUrl"
                    :srcset="trust?.banner?.srcset || undefined"
                    sizes="100vw"
                    :alt="trust?.banner?.alt || trust?.heading || ''"
                    width="1440"
                    height="578"
                    class="w-full h-full object-cover object-center"
                    loading="lazy"
                    decoding="async"
                />
            </picture>

            <!-- Dark Contrast Overlay (Figma 595:15400) -->
            <div class="absolute inset-0 bg-[#011229]/50 pointer-events-none" aria-hidden="true" />

            <template v-if="useWaveLayout">
                <!-- Desktop Wave Diagram (lg+, supports 1..5 pillars centered cleanly inside 1152px canvas with generous vertical clearance for ~130-char descriptions) -->
                <div
                    class="hidden lg:flex items-center justify-center relative z-10 w-full pt-[168px] pb-[180px]"
                >
                <div
                    class="relative w-[1152px] h-[260px] shrink-0 lg:scale-[0.84] xl:scale-100 origin-center"
                    :data-item-count="trustItems.length"
                >
                    <!-- Concave Metaball Bridges (exactly N-1 bridges, zero orphan bridges) -->
                    <div
                        v-for="(bridge, bIdx) in activeDesktopBridges"
                        :key="`bridge-${bIdx}`"
                        class="absolute flex items-center justify-center w-[249.025px] h-[187.202px] pointer-events-none select-none"
                        :style="{ left: `${bridge.left}px`, top: `${bridge.top}px` }"
                        aria-hidden="true"
                    >
                        <div class="flex-none" :class="bridge.transformClass">
                            <div class="relative w-[227.226px] h-[101.909px]">
                                <img
                                    :src="bridge.src"
                                    alt=""
                                    width="227"
                                    height="102"
                                    class="block w-full h-full max-w-none"
                                    aria-hidden="true"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Circular Icon Nodes + Text Boxes (all items <= 5) -->
                    <template v-for="(item, idx) in trustItems" :key="item.id || idx">
                        <!-- Circular Icon Node (140x140) -->
                        <div
                            class="absolute w-[140px] h-[140px]"
                            :style="activeDesktopNodes[idx].circleStyle"
                        >
                            <img
                                :src="activeDesktopNodes[idx].ring"
                                alt=""
                                width="140"
                                height="140"
                                class="absolute inset-0 w-[140px] h-[140px] max-w-none pointer-events-none"
                                aria-hidden="true"
                            />
                            <div
                                class="absolute left-[10px] top-[10px] w-[120px] h-[120px] rounded-full bg-[#00284B] flex items-center justify-center overflow-hidden"
                            >
                                <img
                                    v-if="item.icon?.url"
                                    :src="item.icon.url"
                                    :alt="item.icon.alt || item.title || ''"
                                    width="60"
                                    height="60"
                                    class="w-[60px] h-[60px] object-contain"
                                    loading="lazy"
                                    decoding="async"
                                />
                            </div>
                        </div>

                        <!-- Node Text Box (position: absolute — apply ONLY textAlign, never marginLeft/marginRight) -->
                        <div
                            class="absolute flex flex-col gap-[4px] leading-[1.6] break-words"
                            :class="activeDesktopNodes[idx].textAlignClass"
                            :style="[activeDesktopNodes[idx].textStyle, getBannerAlignStyle(item)]"
                        >
                            <h3
                                class="font-bold text-[20px] xl:text-[22px] leading-[1.4] text-[#FAFAFA]"
                                :style="getBannerTextStyle(item, 'title')"
                            >
                                {{ item.title }}
                            </h3>
                            <p
                                v-if="item.description"
                                class="font-medium text-[14px] leading-[1.55] text-[#F8FAFC]"
                                :style="getBannerTextStyle(item, 'description')"
                            >
                                {{ item.description }}
                            </p>
                        </div>
                    </template>
                </div>
            </div>

                <!-- Mobile / Tablet Vertical 5-Node Metaball Wave Timeline (lg:hidden, when <= 5 pillars — Figma 1314:52054) -->
                <div
                    class="lg:hidden relative z-10 w-full py-9 md:py-10"
                >
                    <div class="app-container-narrow">
                        <div class="flex flex-col">
                            <article
                                v-for="(item, idx) in trustItems"
                                :key="item.id || idx"
                                class="flex items-stretch gap-4"
                            >
                                <!-- Left Timeline Spine: #C9E0FF Circle + Concave Metaball Bridge -->
                                <div class="w-[70px] shrink-0 flex flex-col items-center">
                                    <div
                                        class="relative z-10 w-[70px] h-[70px] rounded-full bg-[#C9E0FF] flex items-center justify-center shrink-0"
                                    >
                                        <div
                                            class="w-[56px] h-[56px] rounded-full bg-[#00284B] flex items-center justify-center overflow-hidden"
                                        >
                                            <img
                                                v-if="item.icon?.url"
                                                :src="item.icon.url"
                                                :alt="item.icon.alt || item.title || ''"
                                                width="28"
                                                height="28"
                                                class="w-7 h-7 object-contain"
                                                loading="lazy"
                                                decoding="async"
                                            />
                                        </div>
                                    </div>

                                    <!-- Concave Vertical Metaball Bridge (guarantees >= 28px gap + 18px circle overlap) -->
                                    <div
                                        v-if="idx < trustItems.length - 1"
                                        class="relative z-0 flex-1 w-[58px] min-h-[28px] pointer-events-none select-none"
                                        aria-hidden="true"
                                    >
                                        <svg
                                            viewBox="0 0 58 100"
                                            preserveAspectRatio="none"
                                            class="absolute inset-x-0 -top-[18px] w-full h-[calc(100%+36px)] block"
                                            fill="none"
                                            xmlns="http://www.w3.org/2000/svg"
                                        >
                                            <path
                                                d="M6 0L52 0C52 14 36 27 36 50C36 73 52 86 52 100L6 100C6 86 22 73 22 50C22 27 6 14 6 0Z"
                                                fill="#C9E0FF"
                                            />
                                        </svg>
                                    </div>
                                </div>

                                <!-- Right Borderless Content on Dark Banner -->
                                <div
                                    class="min-w-0 flex-1 pt-1"
                                    :class="idx < trustItems.length - 1 ? 'pb-8' : 'pb-1'"
                                    :style="getBannerAlignStyle(item)"
                                >
                                    <h3
                                        class="font-bold text-[16px] leading-[1.4] text-[#FAFAFA] break-words"
                                        :style="getBannerTextStyle(item, 'title')"
                                    >
                                        {{ item.title }}
                                    </h3>
                                    <p
                                        v-if="item.description"
                                        class="mt-1 font-normal text-[13px] leading-[20px] text-[#E3E8EF] break-words"
                                        :style="getBannerTextStyle(item, 'description')"
                                    >
                                        {{ item.description }}
                                    </p>
                                </div>
                            </article>
                        </div>
                    </div>
                </div>
            </template>

            <!-- Fallback Extended Grid (only when CMS items > 5) -->
            <div
                v-else
                class="relative z-10 w-full py-7 md:py-10"
            >
                <div class="app-container-narrow">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 md:gap-5">
                        <article
                            v-for="(item, idx) in trustItems"
                            :key="item.id || idx"
                            class="min-h-[92px] flex items-center gap-3.5 rounded-[10px] bg-[#00284B]/[0.68] backdrop-blur-[2px] border border-[#C9E0FF]/[0.28] px-[15px] py-[13px]"
                        >
                            <div
                                class="w-[60px] h-[60px] rounded-full bg-[#C9E0FF]/25 p-[5px] flex items-center justify-center shrink-0"
                            >
                                <div
                                    class="w-[50px] h-[50px] rounded-full bg-[#00284B] border-2 border-[#C9E0FF] flex items-center justify-center overflow-hidden"
                                >
                                    <img
                                        v-if="item.icon?.url"
                                        :src="item.icon.url"
                                        :alt="item.icon.alt || item.title || ''"
                                        width="24"
                                        height="24"
                                        class="w-6 h-6 object-contain"
                                        loading="lazy"
                                        decoding="async"
                                    />
                                </div>
                            </div>
                            <div
                                class="min-w-0 flex-1 flex flex-col gap-0.5"
                                :style="getBannerAlignStyle(item)"
                            >
                                <h3
                                    class="font-bold text-[16px] leading-[1.6] text-[#FAFAFA]"
                                    :style="getBannerTextStyle(item, 'title')"
                                >
                                    {{ item.title }}
                                </h3>
                                <p
                                    v-if="item.description"
                                    class="font-normal text-[13px] leading-[20px] text-[#E3E8EF]"
                                    :style="getBannerTextStyle(item, 'description')"
                                >
                                    {{ item.description }}
                                </p>
                            </div>
                        </article>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>

<script setup>
import { computed } from 'vue'
import {
    getBannerAlignStyle,
    getBannerTextStyle,
    useBannerTypography,
} from '@/composables/useBannerTypography.js'

const WAVE_CANVAS_WIDTH = 1152
const WAVE_NODE_DIAMETER = 140
const WAVE_NODE_STEP_X = 253
const WAVE_MAX_NODES = 5

// Base 5-node bridge geometry (relative to node 0 starting at left = 0).
// Shifted symmetrically by offsetX when rendering 2..4 nodes so metaball bridges align pixel-perfectly with circle rings.
const BASE_DESKTOP_BRIDGES = [
    {
        baseLeft: 71.28,
        top: 35.92,
        transformClass: 'rotate-[-24.58deg]',
        src: '/assets/svg/homepage/trust-bridge-1.svg',
    },
    {
        baseLeft: 327,
        top: 35.92,
        transformClass: '-scale-y-100 rotate-[-155.42deg]',
        src: '/assets/svg/homepage/trust-bridge-2.svg',
    },
    {
        baseLeft: 576,
        top: 36,
        transformClass: 'rotate-[-24.58deg]',
        src: '/assets/svg/homepage/trust-bridge-3.svg',
    },
    {
        baseLeft: 832,
        top: 35.92,
        transformClass: '-scale-y-100 rotate-[-155.42deg]',
        src: '/assets/svg/homepage/trust-bridge-2.svg',
    },
]

const NODE_RINGS = [
    '/assets/svg/homepage/trust-ring-outer.svg',
    '/assets/svg/homepage/trust-ring-alt.svg',
    '/assets/svg/homepage/trust-ring-outer.svg',
    '/assets/svg/homepage/trust-ring-outer.svg',
    '/assets/svg/homepage/trust-ring-outer.svg',
]

// Top-row nodes (even indices: 0, 2, 4) anchor upward via bottom: 156px above top: 120px circles so longer titles/descriptions expand upward cleanly.
// Bottom-row nodes (odd indices: 1, 3) anchor downward via top: 156px below top: 0 circles with generous bottom clearance.
const DESKTOP_NODE_POSITIONS_5 = [
    {
        circleStyle: { left: '0px', top: '120px' },
        ring: NODE_RINGS[0],
        textStyle: { left: '0px', bottom: '156px', width: '228px' },
        textAlignClass: 'text-left',
    },
    {
        circleStyle: { left: '253px', top: '0px' },
        ring: NODE_RINGS[1],
        textStyle: { left: '196px', top: '156px', width: '254px' },
        textAlignClass: 'text-center',
    },
    {
        circleStyle: { left: '506px', top: '120px' },
        ring: NODE_RINGS[2],
        textStyle: { left: '449px', bottom: '156px', width: '254px' },
        textAlignClass: 'text-center',
    },
    {
        circleStyle: { left: '759px', top: '0px' },
        ring: NODE_RINGS[3],
        textStyle: { left: '702px', top: '156px', width: '254px' },
        textAlignClass: 'text-center',
    },
    {
        circleStyle: { left: '1012px', top: '120px' },
        ring: NODE_RINGS[4],
        textStyle: { right: '0px', bottom: '156px', width: '228px' },
        textAlignClass: 'text-right',
    },
]

const props = defineProps({
    trust: {
        type: Object,
        default: () => null,
    },
})

const {
    titleStyle: bannerTitleStyle,
    alignStyle: bannerAlignStyle,
    flexJustifyStyle: bannerFlexJustifyStyle,
} = useBannerTypography(() => props.trust?.banner || props.trust)

const trustItems = computed(() => {
    const list = props.trust?.items
    if (!Array.isArray(list)) return []
    return list.filter((item) => item && typeof item === 'object' && (item.title || item.description))
})

const useWaveLayout = computed(() => trustItems.value.length <= WAVE_MAX_NODES)

const waveOffsetX = computed(() => {
    const count = trustItems.value.length
    if (count <= 0 || count >= WAVE_MAX_NODES) return 0
    const spanWidth = (count - 1) * WAVE_NODE_STEP_X + WAVE_NODE_DIAMETER
    return (WAVE_CANVAS_WIDTH - spanWidth) / 2
})

const activeDesktopBridges = computed(() => {
    const bridgeCount = Math.max(0, Math.min(trustItems.value.length - 1, BASE_DESKTOP_BRIDGES.length))
    const offset = waveOffsetX.value
    return BASE_DESKTOP_BRIDGES.slice(0, bridgeCount).map((bridge) => ({
        ...bridge,
        left: bridge.baseLeft + offset,
    }))
})

const activeDesktopNodes = computed(() => {
    const count = trustItems.value.length
    if (count === WAVE_MAX_NODES) {
        return DESKTOP_NODE_POSITIONS_5
    }
    const offset = waveOffsetX.value
    // Centered text boxes (270px wide) give 48px horizontal clearance from adjacent circles while wrapping ~130-char copy cleanly in 3 lines.
    const textWidth = 270
    return Array.from({ length: Math.min(count, WAVE_MAX_NODES) }, (_, idx) => {
        const isLowerCircle = idx % 2 === 0
        const circleLeft = offset + idx * WAVE_NODE_STEP_X
        const circleCenterX = circleLeft + WAVE_NODE_DIAMETER / 2
        const textLeft = Math.max(
            0,
            Math.min(WAVE_CANVAS_WIDTH - textWidth, circleCenterX - textWidth / 2)
        )
        return {
            circleStyle: {
                left: `${circleLeft}px`,
                top: isLowerCircle ? '120px' : '0px',
            },
            ring: NODE_RINGS[idx] || NODE_RINGS[0],
            textStyle: isLowerCircle
                ? { left: `${textLeft}px`, bottom: '156px', width: `${textWidth}px` }
                : { left: `${textLeft}px`, top: '156px', width: `${textWidth}px` },
            textAlignClass: 'text-center',
        }
    })
})

const bannerUrl = computed(() => {
    const url = props.trust?.banner?.url
    return typeof url === 'string' && url.trim().length > 0 ? url : ''
})

const bannerMobileUrl = computed(() => {
    const url = props.trust?.banner?.mobile_url
    return typeof url === 'string' && url.trim().length > 0 ? url : ''
})

const hasContent = computed(() => {
    return trustItems.value.length > 0
})
</script>
