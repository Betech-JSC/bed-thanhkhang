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
                </div>

                <!-- Right Column: Shared 2-Tab Quote & Consultation Form -->
                <div
                    class="w-full lg:w-[627px] lg:min-h-[760px] min-w-0 bg-surface-200 rounded-btn px-4 py-5 sm:p-6 lg:p-8 flex flex-col"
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
import { useTranslate } from '@/composables/useTranslate.js'
import QuoteConsultationForm from '@/Components/QuoteConsultationForm.vue'

const props = defineProps({
    contactSection: {
        type: Object,
        default: () => null,
    },
})

const { translate: t } = useTranslate()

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
            'Để lại thông tin để nhận báo giá và tư vấn lựa chọn tay vịn Semperit, xích thang cuốn, xích công nghiệp, quạt công nghiệp chính hãng.'
        )
)

const dynamicBadges = computed(() => {
    const list = props.contactSection?.badges
    if (!Array.isArray(list)) return []
    return list.filter((item) => item && typeof item === 'object' && (item.title || item.text))
})
</script>
