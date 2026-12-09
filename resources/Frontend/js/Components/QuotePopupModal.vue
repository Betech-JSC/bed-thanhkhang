<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition-opacity duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
            @after-leave="onModalAfterLeave"
        >
            <div
                v-if="isOpen"
                class="quote-modal-backdrop fixed inset-0 z-[9999] flex items-center justify-center bg-black/65 px-4 md:px-8 py-4 lg:py-6 overflow-hidden overscroll-none"
                role="dialog"
                aria-modal="true"
                aria-labelledby="quote-popup-title"
                @click.self="handleClose"
            >
                <div
                    class="w-full max-w-full lg:max-w-quote-popup my-auto flex flex-col items-center gap-4 lg:gap-5"
                    @click.self="handleClose"
                >
                    <div
                        class="max-h-[calc(100dvh-32px)] lg:max-h-[calc(100dvh-112px)] flex flex-col overflow-hidden relative w-full bg-dark rounded-cta shadow-2xl"
                    >
                        <!-- Mobile Close Row (Dedicated non-scrolling top bar above scrollable body, Figma 1329:52835) -->
                        <div class="lg:hidden shrink-0 flex items-center justify-end px-3 pt-2.5 pb-1 bg-dark z-20">
                            <button
                                type="button"
                                class="w-11 h-11 rounded-btn text-white/90 hover:text-white hover:bg-white/10 inline-flex items-center justify-center focus:outline-none focus:ring-2 focus:ring-white/80 transition-colors cursor-pointer"
                                :aria-label="translate('Đóng')"
                                @click="handleClose"
                            >
                                <svg
                                    class="w-5 h-5"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.75"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    aria-hidden="true"
                                >
                                    <line x1="18" y1="6" x2="6" y2="18" />
                                    <line x1="6" y1="6" x2="18" y2="18" />
                                </svg>
                            </button>
                        </div>

                        <!-- Decorative Chain Mask: Top-Right (Exact Figma 1264:49743) -->
                        <div
                            class="quote-chain-wrap quote-chain-wrap--top-right pointer-events-none select-none"
                            aria-hidden="true"
                        >
                            <div class="quote-chain-rot quote-chain-rot--top-right">
                                <div class="quote-chain-img quote-chain-img--top-right">
                                    <img
                                        src="/assets/figma/quote-popup/chain-texture.webp"
                                        alt=""
                                        class="w-full h-full object-cover max-w-none"
                                        decoding="async"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Decorative Chain Mask: Bottom-Left (Exact Figma 1264:49746) -->
                        <div
                            class="quote-chain-wrap quote-chain-wrap--bottom-left pointer-events-none select-none"
                            aria-hidden="true"
                        >
                            <div class="quote-chain-rot quote-chain-rot--bottom-left">
                                <div class="quote-chain-img quote-chain-img--bottom-left">
                                    <img
                                        src="/assets/figma/quote-popup/chain-texture.webp"
                                        alt=""
                                        class="w-full h-full object-cover max-w-none"
                                        decoding="async"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Scrollable Body Container (Mobile & Low-Height Viewports) / Flex Row (Desktop) -->
                        <div
                            class="relative z-10 flex-1 min-h-0 overflow-y-auto overscroll-contain pt-1 px-5 pb-5 sm:pt-1 sm:px-6 sm:pb-6 lg:px-8 lg:py-6 flex flex-col lg:flex-row gap-4 md:gap-6 items-stretch lg:items-start"
                        >
                            <!-- Left Column: Brand Value Proposition & 4 Assurances -->
                            <div
                                class="relative z-10 min-w-0 flex flex-col lg:justify-start lg:pt-4 gap-5 md:gap-6 lg:gap-7 lg:w-[372px] lg:h-auto shrink-0"
                            >
                                <div class="flex flex-col gap-3">
                                    <h2
                                        id="quote-popup-title"
                                        class="text-h2-mobile md:text-pc-h5 font-bold leading-[1.4] text-surface uppercase break-words"
                                    >
                                        {{ displayTitle }}
                                    </h2>
                                    <p class="text-body-sm font-medium leading-[1.6] text-surface-200">
                                        {{ displaySubtitle }}
                                    </p>
                                </div>

                                <ul class="flex flex-col gap-3 md:gap-4">
                                    <li
                                        v-for="(item, index) in assuranceItems"
                                        :key="index"
                                        class="flex items-center gap-3 min-w-0"
                                    >
                                        <span
                                            class="w-8 h-8 rounded-btn bg-surface-100 flex items-center justify-center shrink-0"
                                        >
                                            <img
                                                :src="item.icon"
                                                alt=""
                                                class="w-5 h-5 object-contain"
                                                aria-hidden="true"
                                                loading="lazy"
                                                decoding="async"
                                            />
                                        </span>
                                        <span class="text-body-sm font-bold leading-[1.6] text-surface-100">
                                            {{ item.isCms ? item.label : translate(item.label) }}
                                        </span>
                                    </li>
                                </ul>
                            </div>

                            <!-- Right Column: Shared 2-Tab Quote & Consultation Form -->
                            <div
                                class="relative z-10 min-w-0 max-w-full flex-1 bg-surface-200 rounded-btn p-5 sm:p-6 lg:px-7 lg:py-5 lg:min-h-[726px] flex flex-col"
                            >
                                <QuoteConsultationForm
                                    variant="modal"
                                    form-id="quote-popup-form"
                                    :initial-context="initialContext"
                                    :sync-key="openCount"
                                    default-form-source="quote_popup_modal"
                                    :hide-mobile-submit="true"
                                    :show-close-action="true"
                                    @state-change="handleFormStateChange"
                                    @close="handleClose"
                                />
                            </div>
                        </div>

                        <!-- Sticky Mobile Footer CTA Bar -->
                        <div
                            v-if="!formState.isSubmitted"
                            class="lg:hidden relative z-20 shrink-0 bg-surface-200 px-5 sm:px-6 py-3.5 shadow-[0_-4px_12px_rgba(0,0,0,0.12)]"
                        >
                            <button
                                type="submit"
                                form="quote-popup-form"
                                :disabled="formState.isLoading"
                                data-testid="quote-popup-submit-mobile"
                                class="w-full min-h-[46px] bg-primary hover:bg-primary-hover active:bg-primary-active disabled:opacity-60 disabled:cursor-not-allowed text-surface font-sans font-semibold text-body-sm leading-[1.25] px-6 py-2.5 rounded-cta transition-colors flex items-center justify-center gap-2 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                            >
                                <span
                                    v-if="formState.isLoading"
                                    class="inline-block w-4 h-4 border-2 border-surface/30 border-t-surface rounded-full animate-spin"
                                    aria-hidden="true"
                                ></span>
                                <span>{{ formState.submitButtonLabel || translate('Gửi yêu cầu báo giá') }}</span>
                            </button>
                        </div>
                    </div>

                    <!-- Close Button (Centered Below Modal - Desktop Only) -->
                    <button
                        type="button"
                        class="hidden lg:flex w-11 h-11 rounded-full border border-white/90 bg-dark/90 hover:bg-dark active:bg-primary shadow-lg text-white items-center justify-center focus:outline-none focus:ring-2 focus:ring-white/80 transition-colors shrink-0 cursor-pointer"
                        :aria-label="translate('Đóng')"
                        @click="handleClose"
                    >
                        <svg
                            class="w-5 h-5"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.75"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <line x1="18" y1="6" x2="6" y2="18" />
                            <line x1="6" y1="6" x2="18" y2="18" />
                        </svg>
                    </button>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<script setup>
import { computed, onBeforeUnmount, reactive, watch } from 'vue'
import { useQuoteModal } from '@/composables/useQuoteModal'
import { useTranslate } from '@/composables/useTranslate.js'
import QuoteConsultationForm from '@/Components/QuoteConsultationForm.vue'

const props = defineProps({
    quoteContent: {
        type: Object,
        default: null,
    },
})

const { translate, currentLocale, pageProps } = useTranslate()

const siteConfig = computed(() => ({
    ...(pageProps.value?.global || {}),
    ...(pageProps.value?.configs || {}),
}))

const getLocalizedConfig = (key) => {
    const cfg = siteConfig.value
    if (currentLocale.value === 'en') {
        const enVal = cfg[`${key}_en`]
        if (typeof enVal === 'string' && enVal.trim().length > 0) return enVal.trim()
        if (Array.isArray(enVal) && enVal.length > 0) return enVal
    }
    const val = cfg[key]
    if (typeof val === 'string') return val.trim() || null
    return val ?? null
}

const DEFAULT_ASSURANCE_ITEMS = [
    {
        icon: '/assets/figma/quote-popup/icon-check-circle.svg',
        label: 'Tư vấn chọn đúng mã & quy cách vật tư',
        isCms: false,
    },
    {
        icon: '/assets/figma/quote-popup/icon-truck.svg',
        label: 'Giao hàng tận chân công trình',
        isCms: false,
    },
    {
        icon: '/assets/figma/quote-popup/icon-file-check.svg',
        label: 'Đầy đủ CO/CQ, hóa đơn VAT',
        isCms: false,
    },
    {
        icon: '/assets/figma/quote-popup/icon-coins-hand.svg',
        label: 'Cam kết bảo hành chính hãng',
        isCms: false,
    },
]

const displayTitle = computed(() => {
    const fromProp = typeof props.quoteContent?.title === 'string' ? props.quoteContent.title.trim() : ''
    return (
        fromProp ||
        getLocalizedConfig('quote_popup_title') ||
        translate('Báo giá & tư vấn chọn vật tư')
    )
})

const displaySubtitle = computed(() => {
    const fromProp =
        typeof props.quoteContent?.subtitle === 'string' ? props.quoteContent.subtitle.trim() : ''
    return (
        fromProp ||
        getLocalizedConfig('quote_popup_subtitle') ||
        translate(
            'Để lại thông tin để nhận báo giá và tư vấn lựa chọn tay vịn Semperit, xích thang cuốn, xích công nghiệp, quạt công nghiệp chính hãng.'
        )
    )
})

const normalizeAssurances = (rawList) => {
    if (!Array.isArray(rawList) || rawList.length === 0) return null
    const normalized = rawList
        .map((item, idx) => {
            const fallback = DEFAULT_ASSURANCE_ITEMS[idx % DEFAULT_ASSURANCE_ITEMS.length]
            if (typeof item === 'string') {
                const label = item.trim()
                return label ? { icon: fallback.icon, label, isCms: true } : null
            }
            if (item && typeof item === 'object') {
                const label = String(item.label || item.title || item.text || '').trim()
                if (!label) return null
                return {
                    icon: item.icon || fallback.icon,
                    label,
                    isCms: true,
                }
            }
            return null
        })
        .filter(Boolean)
    return normalized.length > 0 ? normalized : null
}

const assuranceItems = computed(() => {
    const fromProp = normalizeAssurances(props.quoteContent?.assurances)
    if (fromProp) return fromProp

    const rawConfigAssurances = getLocalizedConfig('quote_popup_assurances')
    const parsedConfigAssurances =
        typeof rawConfigAssurances === 'string'
            ? (() => {
                  try {
                      return JSON.parse(rawConfigAssurances)
                  } catch (e) {
                      return null
                  }
              })()
            : rawConfigAssurances
    const fromConfig = normalizeAssurances(parsedConfigAssurances)
    if (fromConfig) return fromConfig

    const commitmentFields = [1, 2, 3, 4]
        .map((n) => getLocalizedConfig(`home_contact_commitment_${n}`))
        .filter((val) => typeof val === 'string' && val.length > 0)
    const fromCommitments = normalizeAssurances(commitmentFields)
    if (fromCommitments) return fromCommitments

    return DEFAULT_ASSURANCE_ITEMS
})

const { isOpen, initialContext, openCount, closeQuoteModal } = useQuoteModal()

const formState = reactive({
    isLoading: false,
    isSubmitted: false,
    activeTab: 'quote',
    submitButtonLabel: '',
})

const handleFormStateChange = (nextState) => {
    if (!nextState || typeof nextState !== 'object') return
    formState.isLoading = Boolean(nextState.isLoading)
    formState.isSubmitted = Boolean(nextState.isSubmitted)
    formState.activeTab = nextState.activeTab === 'consultation' ? 'consultation' : 'quote'
    formState.submitButtonLabel = String(nextState.submitButtonLabel || '')
}

const handleClose = () => {
    closeQuoteModal()
}

const handleKeydown = (event) => {
    if (event.key === 'Escape' && isOpen.value) {
        handleClose()
    }
}

let previousBodyPaddingRight = ''
let isScrollLocked = false

const syncBodyScrollLock = (locked) => {
    if (typeof document === 'undefined' || typeof window === 'undefined') return
    const shouldLock = Boolean(locked)
    if (shouldLock === isScrollLocked) return

    if (shouldLock) {
        const scrollbarWidth = Math.max(0, window.innerWidth - document.documentElement.clientWidth)
        previousBodyPaddingRight = document.body.style.paddingRight
        if (scrollbarWidth > 0) {
            document.body.style.paddingRight = `${scrollbarWidth}px`
        }
        document.documentElement.classList.add('overflow-hidden')
        document.body.classList.add('overflow-hidden')
        isScrollLocked = true
    } else {
        document.documentElement.classList.remove('overflow-hidden')
        document.body.classList.remove('overflow-hidden')
        document.body.style.paddingRight = previousBodyPaddingRight
        previousBodyPaddingRight = ''
        isScrollLocked = false
    }
}

const onModalAfterLeave = () => {
    if (!isOpen.value) {
        syncBodyScrollLock(false)
    }
}

watch([isOpen, openCount], ([open]) => {
    if (open) {
        syncBodyScrollLock(true)
        if (typeof window !== 'undefined') {
            window.addEventListener('keydown', handleKeydown)
        }
    } else if (typeof window !== 'undefined') {
        window.removeEventListener('keydown', handleKeydown)
    }
})

onBeforeUnmount(() => {
    syncBodyScrollLock(false)
    if (typeof window !== 'undefined') {
        window.removeEventListener('keydown', handleKeydown)
    }
})
</script>

<style scoped>
.quote-modal-backdrop {
    will-change: opacity;
    contain: layout style;
}

.quote-chain-wrap {
    position: absolute;
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 0;
    opacity: 1;
    contain: layout paint;
    transform: translateZ(0);
}

.quote-chain-rot {
    flex: none;
}

.quote-chain-img {
    position: relative;
    mask-image: url('/assets/figma/quote-popup/chain-mask.svg');
    -webkit-mask-image: url('/assets/figma/quote-popup/chain-mask.svg');
    mask-repeat: no-repeat;
    -webkit-mask-repeat: no-repeat;
}

/* Desktop (>=1024px): Exact Figma 1264:49742 geometry & full opacity (hidden on <1024px per Figma 1329:52835) */
@media (min-width: 1024px) {
    .quote-chain-wrap {
        display: flex;
        opacity: 1;
    }

    .quote-chain-wrap--top-right {
        width: 676.876px;
        height: 403.822px;
        right: -373.876px;
        left: auto;
        top: -168px;
    }
    .quote-chain-rot--top-right {
        transform: rotate(161.81deg);
    }
    .quote-chain-img--top-right {
        width: 642.146px;
        height: 214.049px;
        mask-position: -284.999px 121px;
        -webkit-mask-position: -284.999px 121px;
        mask-size: 1062px 253px;
        -webkit-mask-size: 1062px 253px;
    }

    .quote-chain-wrap--bottom-left {
        width: 841.165px;
        height: 503.795px;
        left: 24px;
        top: auto;
        bottom: -150px;
    }
    .quote-chain-rot--bottom-left {
        transform: rotate(161.64deg);
    }
    .quote-chain-img--bottom-left {
        width: 798px;
        height: 266px;
        mask-position: -259.644px 81.216px;
        -webkit-mask-position: -259.644px 81.216px;
        mask-size: 1083.714px 370.818px;
        -webkit-mask-size: 1083.714px 370.818px;
    }
}
</style>
