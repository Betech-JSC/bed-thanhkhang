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
                srcset="/assets/images/homepage/contact-chain-deco-400w.webp 400w, /assets/images/homepage/contact-chain-deco-800w.webp 800w, /assets/images/homepage/contact-chain-deco.webp 1584w"
                sizes="(max-width: 1023px) 680px, 880px"
                alt=""
                width="1584"
                height="672"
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
                srcset="/assets/images/homepage/contact-chain-deco-400w.webp 400w, /assets/images/homepage/contact-chain-deco-800w.webp 800w, /assets/images/homepage/contact-chain-deco.webp 1584w"
                sizes="880px"
                alt=""
                width="1584"
                height="672"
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
                srcset="/assets/images/homepage/contact-chain-deco-400w.webp 400w, /assets/images/homepage/contact-chain-deco-800w.webp 800w, /assets/images/homepage/contact-chain-deco.webp 1584w"
                sizes="800px"
                alt=""
                width="1584"
                height="672"
                class="w-full h-auto block -scale-x-[1.00] -scale-y-100"
                loading="lazy"
                decoding="async"
            />
        </div>

        <!-- Main Content Grid (1152px narrow container: Left 462px + 63px gap + Form 627px = 1152px) -->
        <div class="app-container-narrow relative z-10">
            <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-6 lg:gap-[63px]">
                <!-- Left Column: Title, Subtitle (CMS-driven), Quick Direct Contact Actions & 4 Assurances -->
                <div
                    class="w-full lg:w-[462px] shrink-0 flex flex-col justify-start lg:pt-4 gap-6 lg:gap-7"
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
                            class="font-normal lg:font-medium text-body-sm lg:text-body-md leading-[1.6] text-surface-200 break-words"
                        >
                            {{ description }}
                        </p>
                    </div>

                    <!-- Quick Direct Contact Actions (Hotline & Chat Zalo — positioned ABOVE the 4 commitment rows with unified icon color & typography) -->
                    <div
                        v-if="phoneHref || zaloHref"
                        data-testid="home-contact-quick-actions"
                        class="flex flex-col gap-3.5 lg:gap-4 pb-5 lg:pb-6 border-b border-white/15"
                    >
                        <a
                            v-if="phoneHref"
                            :href="phoneHref"
                            data-testid="home-contact-hotline-link"
                            class="group inline-flex items-center gap-3 lg:gap-4 w-fit rounded-btn focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary focus-visible:ring-offset-2 focus-visible:ring-offset-dark"
                        >
                            <span
                                class="w-9 h-9 lg:w-10 lg:h-10 rounded-btn bg-surface-100 group-hover:bg-secondary flex items-center justify-center shrink-0 transition-colors"
                                aria-hidden="true"
                            >
                                <svg
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    xmlns="http://www.w3.org/2000/svg"
                                    width="20"
                                    height="20"
                                    class="w-5 h-5 text-primary group-hover:text-primary-active transition-colors"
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
                            <span class="font-bold text-body-sm lg:text-body-md leading-[1.6] text-surface group-hover:text-secondary transition-colors">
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
                                class="w-9 h-9 lg:w-10 lg:h-10 rounded-btn bg-surface-100 group-hover:bg-secondary flex items-center justify-center shrink-0 transition-colors"
                                aria-hidden="true"
                            >
                                <svg
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    xmlns="http://www.w3.org/2000/svg"
                                    width="20"
                                    height="20"
                                    class="w-5 h-5 text-primary group-hover:text-primary-active transition-colors"
                                >
                                    <path
                                        d="M12.49 10.272v-.45h1.347v6.322h-.77a.576.576 0 0 1-.577-.573v.001a3.273 3.273 0 0 1-1.938.632a3.284 3.284 0 0 1-3.284-3.282a3.284 3.284 0 0 1 3.284-3.282a3.273 3.273 0 0 1 1.937.632h.001zM6.919 7.79v.205c0 .382-.051.694-.3 1.06l-.03.034a7.714 7.714 0 0 0-.242.285L2.024 14.8h4.895v.768a.576.576 0 0 1-.577.576H0v-.362c0-.443.11-.641.25-.847L4.857 9.23H.192V7.79H6.92zm8.551 8.354a.48.48 0 0 1-.48-.48V7.79h1.441v8.354h-.961zM20.693 9.6a3.306 3.306 0 1 1 .002 6.612a3.306 3.306 0 0 1-.002-6.612zm-10.14 5.253a1.932 1.932 0 1 0 0-3.863a1.932 1.932 0 0 0 0 3.863zm10.14-.003a1.945 1.945 0 1 0 0-3.89a1.945 1.945 0 0 0 0 3.89z"
                                        fill="currentColor"
                                    />
                                </svg>
                            </span>
                            <span class="font-bold text-body-sm lg:text-body-md leading-[1.6] text-surface group-hover:text-secondary transition-colors">
                                {{ t('Chat Zalo') }}
                            </span>
                        </a>
                    </div>

                    <!-- 4 Assurances (CMS dynamic override or shared fallback aligned with QuotePopupModal & Contact) -->
                    <ul
                        v-if="dynamicBadges.length > 0"
                        data-testid="home-contact-commitments"
                        class="flex flex-col gap-3.5 lg:gap-4"
                    >
                        <li
                            v-for="(badge, idx) in dynamicBadges"
                            :key="badge.id || idx"
                            class="flex items-center gap-3 lg:gap-4"
                        >
                            <span
                                class="w-9 h-9 lg:w-10 lg:h-10 rounded-btn bg-surface-100 flex items-center justify-center shrink-0"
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
                                <svg
                                    v-else
                                    viewBox="0 0 20 20"
                                    fill="none"
                                    xmlns="http://www.w3.org/2000/svg"
                                    width="20"
                                    height="20"
                                    class="w-5 h-5 text-primary"
                                >
                                    <path
                                        :d="defaultAssurances[idx % defaultAssurances.length].svgPath"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                </svg>
                            </span>
                            <span class="font-bold text-body-sm lg:text-body-md leading-[1.6] text-surface break-words">
                                {{ badge.title || badge.text }}
                            </span>
                        </li>
                    </ul>

                    <ul
                        v-else
                        data-testid="home-contact-commitments"
                        class="flex flex-col gap-3.5 lg:gap-4"
                    >
                        <li
                            v-for="item in defaultAssurances"
                            :key="item.key"
                            class="flex items-center gap-3 lg:gap-4"
                        >
                            <span
                                class="w-9 h-9 lg:w-10 lg:h-10 rounded-btn bg-surface-100 flex items-center justify-center shrink-0"
                                aria-hidden="true"
                            >
                                <svg
                                    viewBox="0 0 20 20"
                                    fill="none"
                                    xmlns="http://www.w3.org/2000/svg"
                                    width="20"
                                    height="20"
                                    class="w-5 h-5 text-primary"
                                >
                                    <path
                                        :d="item.svgPath"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                </svg>
                            </span>
                            <span class="font-bold text-body-sm lg:text-body-md leading-[1.6] text-surface break-words">
                                {{ t(item.label) }}
                            </span>
                        </li>
                    </ul>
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
const { translate: t, currentLocale } = useTranslate()

const pageProps = computed(() => page.props?.value ?? page.props ?? {})

const siteConfig = computed(() => ({
    ...(pageProps.value?.global || {}),
    ...(pageProps.value?.configs || {}),
}))

function getLocalizedConfig(key) {
    const cfg = siteConfig.value
    if (currentLocale.value === 'en') {
        const enVal = cfg[`${key}_en`]
        if (typeof enVal === 'string' && enVal.trim().length > 0) return enVal.trim()
        if (Array.isArray(enVal) && enVal.length > 0) return enVal
    }
    const val = cfg[key]
    if (typeof val === 'string') return val.trim() || ''
    return val ?? ''
}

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
        svgPath:
            'M6.25 10L8.75 12.5L13.75 7.5M18.3333 10C18.3333 14.6024 14.6024 18.3333 10 18.3333C5.39763 18.3333 1.66667 14.6024 1.66667 10C1.66667 5.39763 5.39763 1.66667 10 1.66667C14.6024 1.66667 18.3333 5.39763 18.3333 10Z',
        label: 'Tư vấn chọn đúng mã & quy cách vật tư',
    },
    {
        key: 'truck',
        svgPath:
            'M13.3333 13.3333V5.16667C13.3333 4.23325 13.3333 3.76654 13.1517 3.41002C12.9919 3.09641 12.7369 2.84144 12.4233 2.68166C12.0668 2.5 11.6001 2.5 10.6667 2.5H4.33333C3.39991 2.5 2.9332 2.5 2.57668 2.68166C2.26308 2.84144 2.00811 3.09641 1.84832 3.41002C1.66667 3.76654 1.66667 4.23325 1.66667 5.16667V10.6667C1.66667 11.6001 1.66667 12.0668 1.84832 12.4233C2.00811 12.7369 2.26308 12.9919 2.57668 13.1517C2.9332 13.3333 3.39991 13.3333 4.33333 13.3333H13.3333ZM13.3333 13.3333H17C17.4667 13.3333 17.7001 13.3333 17.8783 13.2425C18.0351 13.1626 18.1626 13.0351 18.2425 12.8783C18.3333 12.7001 18.3333 12.4667 18.3333 12V9.71895C18.3333 9.51513 18.3333 9.41321 18.3103 9.31731C18.2899 9.23228 18.2562 9.15099 18.2105 9.07643C18.159 8.99233 18.0869 8.92027 17.9428 8.77614L16.2239 7.05719C16.0797 6.91306 16.0077 6.841 15.9236 6.78947C15.849 6.74378 15.7677 6.71011 15.6827 6.68969C15.5868 6.66667 15.4849 6.66667 15.281 6.66667H13.3333M7.5 15.4167C7.5 16.5673 6.56726 17.5 5.41667 17.5C4.26607 17.5 3.33333 16.5673 3.33333 15.4167C3.33333 14.2661 4.26607 13.3333 5.41667 13.3333C6.56726 13.3333 7.5 14.2661 7.5 15.4167ZM16.6667 15.4167C16.6667 16.5673 15.7339 17.5 14.5833 17.5C13.4327 17.5 12.5 16.5673 12.5 15.4167C12.5 14.2661 13.4327 13.3333 14.5833 13.3333C15.7339 13.3333 16.6667 14.2661 16.6667 15.4167Z',
        label: 'Giao hàng tận chân công trình',
    },
    {
        key: 'file-check',
        svgPath:
            'M16.6667 10.4167V5.66667C16.6667 4.26654 16.6667 3.56647 16.3942 3.03169C16.1545 2.56129 15.772 2.17883 15.3016 1.93915C14.7669 1.66667 14.0668 1.66667 12.6667 1.66667H7.33333C5.9332 1.66667 5.23314 1.66667 4.69836 1.93915C4.22795 2.17883 3.8455 2.56129 3.60582 3.03169C3.33333 3.56647 3.33333 4.26654 3.33333 5.66667V14.3333C3.33333 15.7335 3.33333 16.4335 3.60582 16.9683C3.8455 17.4387 4.22795 17.8212 4.69836 18.0608C5.23314 18.3333 5.9332 18.3333 7.33333 18.3333H10M11.6667 9.16667H6.66667M8.33333 12.5H6.66667M13.3333 5.83333H6.66667M12.0833 15.8333L13.75 17.5L17.5 13.75',
        label: 'Đầy đủ CO/CQ, hóa đơn VAT',
    },
    {
        key: 'warranty',
        svgPath:
            'M11.2746 6.95988C10.7976 7.29996 10.2138 7.5 9.58333 7.5C7.9725 7.5 6.66667 6.19416 6.66667 4.58333C6.66667 2.9725 7.9725 1.66667 9.58333 1.66667C10.6275 1.66667 11.5435 2.21535 12.0588 3.04012M5 16.7393H7.17524C7.45886 16.7393 7.74074 16.773 8.01568 16.8405L10.3141 17.3991C10.8128 17.5206 11.3323 17.5324 11.8362 17.4345L14.3775 16.9401C15.0488 16.8093 15.6663 16.4879 16.1503 16.0171L17.9482 14.2681C18.4617 13.7695 18.4617 12.9604 17.9482 12.4609C17.486 12.0112 16.7539 11.9606 16.2309 12.3419L14.1355 13.8707C13.8354 14.0901 13.4703 14.2082 13.0947 14.2082H11.0712L12.3592 14.2081C13.0852 14.2081 13.6732 13.6361 13.6732 12.9299V12.6743C13.6732 12.0879 13.263 11.5766 12.6784 11.4349L10.6905 10.9515C10.367 10.873 10.0357 10.8333 9.70262 10.8333C8.89861 10.8333 7.44324 11.499 7.44324 11.499L5 12.5207M16.6667 5.41667C16.6667 7.0275 15.3608 8.33333 13.75 8.33333C12.1392 8.33333 10.8333 7.0275 10.8333 5.41667C10.8333 3.80584 12.1392 2.5 13.75 2.5C15.3608 2.5 16.6667 3.80584 16.6667 5.41667ZM1.66667 12.1667L1.66667 17C1.66667 17.4667 1.66667 17.7001 1.75749 17.8783C1.83739 18.0351 1.96487 18.1626 2.12167 18.2425C2.29993 18.3333 2.53329 18.3333 3 18.3333H3.66667C4.13338 18.3333 4.36673 18.3333 4.54499 18.2425C4.70179 18.1626 4.82928 18.0351 4.90917 17.8783C5 17.7001 5 17.4667 5 17V12.1667C5 11.7 5 11.4666 4.90917 11.2883C4.82928 11.1315 4.70179 11.0041 4.54499 10.9242C4.36673 10.8333 4.13338 10.8333 3.66667 10.8333L3 10.8333C2.53329 10.8333 2.29993 10.8333 2.12167 10.9242C1.96487 11.0041 1.83739 11.1315 1.75749 11.2883C1.66667 11.4666 1.66667 11.7 1.66667 12.1667Z',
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
            'Điền biểu mẫu để nhận báo giá. Gọi hotline hoặc chat Zalo nếu quý khách cần báo giá nhanh.'
        )
)

function normalizeBadgeList(rawList) {
    if (!Array.isArray(rawList) || rawList.length === 0) return []
    return rawList
        .map((item, idx) => {
            if (typeof item === 'string') {
                const title = item.trim()
                return title ? { id: `badge-${idx}`, title, icon: '' } : null
            }
            if (item && typeof item === 'object') {
                const title = String(item.title || item.text || item.label || '').trim()
                if (!title) return null
                return {
                    id: item.id ?? `badge-${idx}`,
                    title,
                    icon: typeof item.icon === 'string' ? item.icon.trim() : '',
                }
            }
            return null
        })
        .filter(Boolean)
}

const dynamicBadges = computed(() => {
    const fromProp = normalizeBadgeList(props.contactSection?.badges)
    if (fromProp.length > 0) return fromProp

    const rawGlobalAssurances = getLocalizedConfig('quote_popup_assurances')
    const parsedGlobalAssurances =
        typeof rawGlobalAssurances === 'string' && rawGlobalAssurances
            ? (() => {
                  try {
                      return JSON.parse(rawGlobalAssurances)
                  } catch (e) {
                      return null
                  }
              })()
            : rawGlobalAssurances
    const fromGlobalAssurances = normalizeBadgeList(parsedGlobalAssurances)
    if (fromGlobalAssurances.length > 0) return fromGlobalAssurances

    const commitmentFields = [1, 2, 3, 4]
        .map((n) => getLocalizedConfig(`home_contact_commitment_${n}`))
        .filter((val) => typeof val === 'string' && val.length > 0)
    return normalizeBadgeList(commitmentFields)
})
</script>
