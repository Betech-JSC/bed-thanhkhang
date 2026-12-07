<template>
    <section
        id="contact-section"
        class="relative w-full bg-dark overflow-hidden py-10 md:py-16 lg:py-24"
    >
        <!-- Decorative Chain Accent 1: Bottom-Left -->
        <div
            class="hidden md:block pointer-events-none select-none absolute md:-left-[200px] md:-bottom-[150px] md:w-[680px] lg:-left-[260px] lg:-bottom-[220px] lg:w-[880px] rotate-[12deg] z-0 opacity-95"
            aria-hidden="true"
        >
            <img
                src="/assets/images/homepage/contact-chain-deco.webp"
                alt=""
                class="w-full h-auto block -scale-x-100"
                loading="lazy"
                decoding="async"
            />
        </div>

        <!-- Decorative Chain Accent 2: Top-Right -->
        <div
            class="hidden lg:block pointer-events-none select-none absolute -right-[55px] -top-[34px] w-[880px] rotate-[15deg] z-0 opacity-95"
            aria-hidden="true"
        >
            <img
                src="/assets/images/homepage/contact-chain-deco.webp"
                alt=""
                class="w-full h-auto block origin-left scale-x-[1.035] -scale-y-100 [clip-path:polygon(0%_0%,85%_0%,85%_35%,100%_35%,100%_100%,0%_100%)]"
                loading="lazy"
                decoding="async"
            />
        </div>

        <!-- Decorative Chain Accent 3: Bottom-Right (behind form card so CTA is never obstructed) -->
        <div
            class="hidden lg:block pointer-events-none select-none absolute -right-[365px] -bottom-[90px] w-[800px] -rotate-[10deg] z-0 opacity-95"
            aria-hidden="true"
        >
            <img
                src="/assets/images/homepage/contact-chain-deco.webp"
                alt=""
                class="w-full h-auto block -scale-x-[1.00] -scale-y-100"
                loading="lazy"
                decoding="async"
            />
        </div>

        <!-- Main Content Grid (1152px narrow container: Left 462px + 63px gap + Form 627px = 1152px) -->
        <div class="app-container-narrow relative z-10">
            <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-6 lg:gap-[63px]">
                <!-- Left Column: Title, Subtitle (CMS-driven) & 4 Assurances -->
                <div
                    class="w-full lg:w-[462px] shrink-0 flex flex-col justify-start lg:pt-4 gap-6 lg:gap-8"
                >
                    <div v-if="heading || description" class="flex flex-col gap-3">
                        <h2
                            v-if="heading"
                            class="font-bold text-h2-mobile sm:text-h3 lg:text-pc-h5 leading-[1.4] text-surface uppercase break-words"
                        >
                            {{ heading }}
                        </h2>
                        <p
                            v-if="description"
                            class="font-normal lg:font-medium text-body-sm lg:text-body-md leading-[1.6] text-ink-muted break-words"
                        >
                            {{ description }}
                        </p>
                    </div>

                    <!-- 4 Assurances (CMS dynamic override or shared fallback aligned with QuotePopupModal & Contact) -->
                    <ul
                        v-if="dynamicBadges.length > 0"
                        class="flex flex-col gap-3.5 lg:gap-5"
                    >
                        <li
                            v-for="(badge, idx) in dynamicBadges"
                            :key="badge.id || idx"
                            class="flex items-center gap-3 lg:gap-4"
                        >
                            <span
                                class="w-9 h-9 lg:w-10 lg:h-10 rounded-btn bg-surface lg:bg-surface-100 flex items-center justify-center shrink-0"
                                aria-hidden="true"
                            >
                                <img
                                    v-if="badge.icon"
                                    :src="badge.icon"
                                    alt=""
                                    width="20"
                                    height="20"
                                    class="w-5 h-5 object-contain"
                                />
                            </span>
                            <span class="font-bold text-body-sm lg:text-body-md leading-[1.6] text-surface lg:text-surface-100 break-words">
                                {{ badge.title || badge.text }}
                            </span>
                        </li>
                    </ul>

                    <ul v-else class="flex flex-col gap-3.5 lg:gap-5">
                        <li
                            v-for="item in defaultAssurances"
                            :key="item.key"
                            class="flex items-center gap-3 lg:gap-4"
                        >
                            <span
                                class="w-9 h-9 lg:w-10 lg:h-10 rounded-btn bg-surface lg:bg-surface-100 flex items-center justify-center shrink-0"
                                aria-hidden="true"
                            >
                                <img
                                    :src="item.icon"
                                    alt=""
                                    width="20"
                                    height="20"
                                    class="w-5 h-5 object-contain"
                                />
                            </span>
                            <span class="font-bold text-body-sm lg:text-body-md leading-[1.6] text-surface lg:text-surface-100 break-words">
                                {{ t(item.label) }}
                            </span>
                        </li>
                    </ul>

                    <!-- Quick Direct Contact Actions (Hotline & Chat Zalo — aligned with left column) -->
                    <div
                        v-if="phoneHref || zaloHref"
                        data-testid="home-contact-quick-actions"
                        class="flex flex-col gap-3.5 pt-5 lg:pt-6 border-t border-white/15"
                    >
                        <a
                            v-if="phoneHref"
                            :href="phoneHref"
                            data-testid="home-contact-hotline-link"
                            class="group inline-flex items-center gap-3 lg:gap-4 w-fit rounded-btn focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary focus-visible:ring-offset-2 focus-visible:ring-offset-dark"
                        >
                            <span
                                class="w-9 h-9 lg:w-10 lg:h-10 rounded-btn bg-surface lg:bg-surface-100 group-hover:bg-secondary flex items-center justify-center shrink-0 transition-colors"
                                aria-hidden="true"
                            >
                                <svg
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    xmlns="http://www.w3.org/2000/svg"
                                    width="20"
                                    height="20"
                                    class="w-5 h-5 text-[#0068B5]"
                                >
                                    <path
                                        d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92Z"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                </svg>
                            </span>
                            <span class="font-bold text-body-md lg:text-[18px] leading-[1.4] text-surface group-hover:text-secondary transition-colors">
                                {{ rawPhone }}
                            </span>
                        </a>

                        <a
                            v-if="zaloHref"
                            :href="zaloHref"
                            target="_blank"
                            rel="noopener noreferrer"
                            data-testid="home-contact-zalo-link"
                            class="group inline-flex items-center gap-3 lg:gap-4 w-fit rounded-btn focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary focus-visible:ring-offset-2 focus-visible:ring-offset-dark"
                        >
                            <span
                                class="w-9 h-9 lg:w-10 lg:h-10 rounded-btn bg-surface lg:bg-surface-100 group-hover:bg-secondary flex items-center justify-center shrink-0 transition-colors"
                                aria-hidden="true"
                            >
                                <svg
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    xmlns="http://www.w3.org/2000/svg"
                                    width="22"
                                    height="22"
                                    class="w-[22px] h-[22px] text-[#0068FF]"
                                >
                                    <path
                                        d="M12.49 10.272v-.45h1.347v6.322h-.77a.576.576 0 0 1-.577-.573v.001a3.273 3.273 0 0 1-1.938.632a3.284 3.284 0 0 1-3.284-3.282a3.284 3.284 0 0 1 3.284-3.282a3.273 3.273 0 0 1 1.937.632h.001zM6.919 7.79v.205c0 .382-.051.694-.3 1.06l-.03.034a7.714 7.714 0 0 0-.242.285L2.024 14.8h4.895v.768a.576.576 0 0 1-.577.576H0v-.362c0-.443.11-.641.25-.847L4.857 9.23H.192V7.79H6.92zm8.551 8.354a.48.48 0 0 1-.48-.48V7.79h1.441v8.354h-.961zM20.693 9.6a3.306 3.306 0 1 1 .002 6.612a3.306 3.306 0 0 1-.002-6.612zm-10.14 5.253a1.932 1.932 0 1 0 0-3.863a1.932 1.932 0 0 0 0 3.863zm10.14-.003a1.945 1.945 0 1 0 0-3.89a1.945 1.945 0 0 0 0 3.89z"
                                        fill="currentColor"
                                    />
                                </svg>
                            </span>
                            <span class="font-bold text-body-md lg:text-[18px] leading-[1.4] text-surface group-hover:text-secondary transition-colors">
                                {{ t('Chat Zalo') }}
                            </span>
                        </a>
                    </div>
                </div>

                <!-- Right Column: Shared 2-Tab Quote & Consultation Form -->
                <div
                    class="w-full lg:w-[627px] lg:min-h-[862px] min-w-0 bg-surface-200 rounded-btn px-4 py-5 sm:p-6 lg:p-8 flex flex-col"
                >
                    <QuoteConsultationForm
                        variant="page"
                        form-id="home-contact-form"
                        default-form-source="home_contact_section"
                    />
                </div>
            </div>
        </div>
    </section>
</template>

<script setup>
import { computed } from 'vue'
import { usePage } from '@inertiajs/inertia-vue3'
import { useTranslate } from '@/composables/useTranslate.js'
import QuoteConsultationForm from '@/Components/QuoteConsultationForm.vue'

const DEFAULT_ZALO_OA_URL = 'https://zalo.me/42371340851284318'

const props = defineProps({
    contactSection: {
        type: Object,
        default: () => null,
    },
})

const page = usePage()
const { translate: t } = useTranslate()

const pageProps = computed(() => page.props?.value ?? page.props ?? {})

const siteConfig = computed(() => ({
    ...(pageProps.value?.global || {}),
    ...(pageProps.value?.configs || {}),
}))

function firstNonEmptyString(...values) {
    for (const val of values) {
        if (typeof val === 'string' && val.trim().length > 0) {
            return val.trim()
        }
    }
    return ''
}

function normalizeZaloUrl(raw) {
    if (typeof raw !== 'string') return ''
    const trimmed = raw.trim()
    if (!trimmed || trimmed === '#') return ''
    if (/^https?:\/\//i.test(trimmed)) return trimmed
    if (/^zalo\.me\//i.test(trimmed)) return `https://${trimmed}`
    const digits = trimmed.replace(/[^\d]/g, '')
    if (digits) return `https://zalo.me/${digits}`
    return ''
}

const rawPhone = computed(() =>
    firstNonEmptyString(
        siteConfig.value.hotline,
        siteConfig.value.general_phone,
        siteConfig.value.phone
    )
)

const cleanPhone = computed(() => rawPhone.value.replace(/[^\d+]/g, ''))

const phoneHref = computed(() => (cleanPhone.value ? `tel:${cleanPhone.value}` : ''))

const zaloHref = computed(() => {
    const configured = normalizeZaloUrl(
        firstNonEmptyString(
            siteConfig.value.general_zalo,
            siteConfig.value.zalo,
            siteConfig.value.social_zalo
        )
    )
    return configured || DEFAULT_ZALO_OA_URL
})

const defaultAssurances = [
    {
        key: 'check',
        icon: '/assets/figma/quote-popup/icon-check-circle.svg',
        label: 'Tư vấn chọn đúng mã & quy cách vật tư',
    },
    {
        key: 'truck',
        icon: '/assets/figma/quote-popup/icon-truck.svg',
        label: 'Giao hàng tận chân công trình',
    },
    {
        key: 'file-check',
        icon: '/assets/figma/quote-popup/icon-file-check.svg',
        label: 'Đầy đủ CO/CQ, hóa đơn VAT',
    },
    {
        key: 'warranty',
        icon: '/assets/figma/quote-popup/icon-coins-hand.svg',
        label: 'Cam kết bảo hành chính hãng',
    },
]

const heading = computed(
    () => (props.contactSection?.title || '').trim() || t('Báo giá & tư vấn chọn vật tư')
)

const description = computed(
    () =>
        (props.contactSection?.description || '').trim() ||
        t(
            'Điền biểu mẫu để nhận báo giá sau 30 phút. Gọi hotline hoặc chat Zalo nếu quý khách cần báo giá nhanh.'
        )
)

const dynamicBadges = computed(() => {
    const list = props.contactSection?.badges
    if (!Array.isArray(list)) return []
    return list.filter((item) => item && typeof item === 'object' && (item.title || item.text))
})
</script>
