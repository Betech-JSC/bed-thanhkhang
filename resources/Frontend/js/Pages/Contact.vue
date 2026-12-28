<!--    
        Name: Contact.vue
        Author: Alex Vu
        Date: 25/11/26 
-->

<template>
    <Head>
        <title>{{ pageTitle }}</title>
        <meta name="description" :content="pageDescription" />
        <meta property="og:title" :content="pageTitle" />
        <meta property="og:description" :content="pageDescription" />
        <meta property="og:type" content="website" />
    </Head>

    <div class="bg-surface text-ink-body">
        <!-- ======================================================== -->
        <!-- HERO BANNER — Liên hệ (Figma 939:2604, 1440×252 / CMS BANNER_CONTACT_HERO) -->
        <!-- ======================================================== -->
        <section class="relative w-full overflow-hidden bg-dark min-h-[220px] lg:min-h-[252px] flex items-center">
            <picture class="absolute inset-0 block w-full h-full pointer-events-none select-none">
                <source
                    v-if="heroMobileImageUrl && heroMobileImageUrl !== heroDesktopImageUrl"
                    media="(max-width: 767px)"
                    :srcset="heroMobileImageUrl"
                />
                <img
                    :src="heroDesktopImageUrl"
                    :alt="heroImageAlt"
                    :aria-hidden="!heroImageAlt ? 'true' : undefined"
                    width="1920"
                    height="336"
                    class="w-full h-full object-cover object-center pointer-events-none select-none"
                    loading="eager"
                    @error="handleHeroImageError"
                />
            </picture>
            <div class="hero-scrim absolute inset-0 pointer-events-none" aria-hidden="true" />
            <div class="app-container-narrow relative z-10 py-10 lg:py-0">
                <div
                    class="flex flex-col gap-5 max-w-[580px]"
                    :style="heroBoxAlignStyle"
                >
                    <nav
                        :aria-label="tt('Breadcrumb')"
                        class="w-full flex items-center gap-2 text-[14px]"
                        :style="[heroSubtitleStyle, heroFlexJustifyStyle]"
                    >
                        <Link :href="homeHref" class="text-gray-modern-300 hover:text-white transition-colors">
                            {{ tt('Trang chủ') }}
                        </Link>
                        <span class="text-gray-modern-300" aria-hidden="true">/</span>
                        <span class="font-medium text-surface" aria-current="page">{{ heroBreadcrumbLabel }}</span>
                    </nav>
                    <div
                        class="w-full flex flex-col gap-2"
                        :style="heroHasTextAlign ? { alignItems: heroBoxAlignStyle.alignItems } : {}"
                    >
                        <h1
                            class="font-bold text-surface uppercase break-words"
                            :class="heroHasTitleSize ? '' : 'text-h1-page-mobile lg:text-h1-page'"
                            :style="heroTitleStyle"
                        >
                            {{ heroTitle }}
                        </h1>
                        <p
                            v-if="heroDescription"
                            class="text-[14px] leading-[1.6] text-white max-w-[400px] drop-shadow-[0_1px_2px_rgba(0,0,0,0.4)] break-words"
                            :style="heroDescriptionStyle"
                        >
                            {{ heroDescription }}
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ======================================================== -->
        <!-- QUICK CONTACT CHANNELS (Figma 939:2615)                   -->
        <!-- ======================================================== -->
        <section class="pt-10 pb-6 lg:pt-16 lg:pb-10">
            <div class="app-container-narrow flex flex-col gap-6">
                <div class="flex items-center gap-[10px]">
                    <span class="block w-3 h-3 rounded-[2px] bg-primary shrink-0" aria-hidden="true" />
                    <h2 class="!text-body-lg !leading-[1.6] font-bold text-primary">{{ tt('Thông tin liên hệ') }}</h2>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 lg:gap-6">
                    <component
                        :is="card.href ? 'a' : 'div'"
                        v-for="card in contactCards"
                        :key="card.key"
                        :href="card.href || undefined"
                        class="flex flex-row items-center sm:flex-col sm:items-start gap-4 bg-white border border-gray-modern-200 rounded-[12px] px-4 py-4 sm:px-5 sm:py-6 shadow-xs"
                        :class="card.href ? 'focus:outline-none focus-visible:ring-2 focus-visible:ring-primary' : ''"
                    >
                        <span class="w-12 h-12 rounded-[10px] bg-gray-modern-100 inline-flex items-center justify-center shrink-0">
                            <img :src="card.icon" alt="" aria-hidden="true" width="24" height="24" class="w-6 h-6 block" />
                        </span>
                        <span class="flex flex-col gap-1 min-w-0">
                            <span class="text-body-sm font-medium text-ink-subtle">{{ card.label }}</span>
                            <span class="text-body-md font-bold text-dark break-words">{{ card.value }}</span>
                        </span>
                    </component>
                </div>
            </div>
        </section>

        <!-- ======================================================== -->
        <!-- CONTACT FORM SECTION (Figma 939:2657)                     -->
        <!-- ======================================================== -->
        <section class="pt-6 pb-10 lg:pt-10 lg:pb-20">
            <div class="app-container-narrow grid grid-cols-1 lg:grid-cols-[448px_minmax(0,627px)] lg:justify-between gap-8 lg:gap-10">
                <!-- Left: Support & Commitments (CMS-bound with safe fallback matching QuotePopupModal) -->
                <div class="flex flex-col gap-7">
                    <div class="flex flex-col gap-3">
                        <h2 class="!text-h2-mobile lg:!text-pc-h5 font-bold text-dark">
                            {{ contactFormTitle }}
                        </h2>
                        <p class="text-body-md text-ink-body">
                            {{ contactFormDescription }}
                        </p>
                    </div>
                    <ul class="flex flex-col gap-4">
                        <li v-for="item in assurances" :key="item.key" class="flex items-center gap-3.5">
                            <span class="w-10 h-10 rounded-btn bg-surface-100 inline-flex items-center justify-center shrink-0">
                                <img :src="item.icon" alt="" aria-hidden="true" width="20" height="20" class="w-5 h-5 object-contain" />
                            </span>
                            <span class="text-body-md font-bold text-dark min-w-0">{{ item.title }}</span>
                        </li>
                    </ul>
                </div>

                <!-- Right: Shared 2-Tab Quote & Consultation Form -->
                <div
                    class="flex flex-col bg-surface-200 rounded-btn p-5 sm:p-8 lg:p-8 lg:min-h-[680px]"
                >
                    <QuoteConsultationForm
                        variant="page"
                        form-id="contact-page-form"
                        :initial-context="initialContactContext"
                        default-form-source="contact_page"
                    />
                </div>
            </div>
        </section>

        <!-- ======================================================== -->
        <!-- OFFICES & MAP (Figma 940:2702)                            -->
        <!-- ======================================================== -->
        <section v-if="offices.length" class="bg-white py-10 lg:py-20">
            <div class="app-container-narrow flex flex-col gap-6 lg:gap-8">
                <div class="flex items-center gap-[10px]">
                    <span class="block w-3 h-3 rounded-[2px] bg-primary shrink-0" aria-hidden="true" />
                    <h2 class="!text-body-lg !leading-[1.6] font-bold text-primary">{{ tt('Địa chỉ trụ sở & văn phòng giao dịch') }}</h2>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_440px] gap-5 lg:gap-8 items-start">
                    <!-- Interactive Google My Maps embed -->
                    <div class="flex flex-col gap-3">
                        <div class="relative w-full aspect-[680/516] md:aspect-[680/607] rounded-[16px] border border-gray-modern-200 bg-[#EEF3F8] overflow-hidden">
                            <iframe
                                :src="mapEmbedUrl"
                                :title="tt('Bản đồ trụ sở & văn phòng giao dịch Thành Khang')"
                                class="w-full h-full border-0 block"
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade"
                                allowfullscreen
                            />
                        </div>

                        <!-- Active location directions bar (stacked below the map so it never blocks map interaction) -->
                        <div v-if="activeOffice" class="flex items-center justify-between gap-3 sm:gap-4 bg-white border border-gray-modern-200 rounded-[12px] shadow-xs px-4 py-3 sm:py-[14px]">
                            <div class="flex flex-col gap-[2px] min-w-0">
                                <p class="text-body-sm font-bold text-dark">{{ activeOffice.title }}</p>
                                <p class="text-body-xs text-ink-subtle">{{ activeOffice.location }}</p>
                            </div>
                            <a :href="directionsHref" target="_blank" rel="noopener noreferrer" class="shrink-0 inline-flex items-center justify-center min-h-[44px] sm:min-h-0 rounded-cta bg-primary hover:bg-primary-hover text-surface text-body-sm font-medium px-4 sm:px-5 sm:py-2 transition-colors">
                                {{ tt('Chỉ đường') }}
                            </a>
                        </div>
                    </div>

                    <!-- Office cards (940:2710) -->
                    <ul class="flex flex-col gap-4 lg:gap-5">
                        <li v-for="(office, index) in offices" :key="index">
                            <button
                                type="button"
                                class="w-full text-left flex flex-col gap-[14px] p-5 lg:p-6 rounded-[12px] shadow-xs transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                                :class="activeOfficeIndex === index ? 'bg-[#F9FCFF] border-[1.5px] border-primary' : 'bg-white border border-gray-modern-200 hover:border-gray-modern-300'"
                                :aria-pressed="activeOfficeIndex === index"
                                @click="activeOfficeIndex = index"
                            >
                                <span class="text-body-lg font-bold text-dark">{{ office.title }}</span>
                                <span class="flex flex-col gap-[10px] text-body-sm text-ink-body">
                                    <span v-if="office.location" class="flex items-start gap-2">
                                        <img src="/assets/svg/icons/footer-pin.svg" alt="" aria-hidden="true" width="18" height="18" class="w-[18px] h-[18px] mt-[2px] shrink-0" />
                                        <span>{{ office.location }}</span>
                                    </span>
                                    <span v-if="office.phone" class="flex items-start gap-2">
                                        <img src="/assets/svg/icons/footer-phone.svg" alt="" aria-hidden="true" width="18" height="18" class="w-[18px] h-[18px] mt-[2px] shrink-0" />
                                        <span>{{ tt('Hotline') }}: {{ office.phone }}</span>
                                    </span>
                                    <span v-if="office.hours" class="flex items-start gap-2">
                                        <img src="/assets/svg/clock.svg" alt="" aria-hidden="true" width="18" height="18" class="w-[18px] h-[18px] mt-[2px] shrink-0" />
                                        <span>{{ office.hours }}</span>
                                    </span>
                                </span>
                            </button>
                        </li>
                    </ul>
                </div>
            </div>
        </section>

        <!-- ======================================================== -->
        <!-- FAQ (Figma 940:2829) — CMS faqs                          -->
        <!-- ======================================================== -->
        <section v-if="faqItems.length" class="py-10 lg:pt-[72px] lg:pb-20">
            <div class="app-container-narrow flex flex-col gap-6 lg:gap-8">
                <div class="flex flex-col gap-[10px]">
                    <div class="flex items-center gap-2">
                        <span class="block w-2 h-2 rounded-[1px] bg-primary shrink-0" aria-hidden="true" />
                        <p class="text-body-sm font-bold text-primary">{{ tt('Câu hỏi thường gặp') }}</p>
                    </div>
                    <h2 class="!text-h2-mobile lg:!text-pc-h5 font-bold text-dark">{{ tt('Giải đáp nhanh trước khi liên hệ') }}</h2>
                </div>

                <div class="flex flex-col gap-[14px]">
                    <div
                        v-for="(faq, index) in faqItems"
                        :key="index"
                        class="bg-white rounded-[10px] shadow-xs transition-colors"
                        :class="activeFaq === index ? 'border-[1.5px] border-primary' : 'border border-gray-modern-200 hover:border-gray-modern-300'"
                    >
                        <button
                            :id="'faq-q-' + index"
                            type="button"
                            class="w-full flex items-center justify-between gap-4 px-5 lg:px-6 py-5 text-left cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary rounded-[10px]"
                            :aria-expanded="activeFaq === index"
                            :aria-controls="'faq-a-' + index"
                            @click="toggleFaq(index)"
                        >
                            <span class="text-body-md font-bold" :class="activeFaq === index ? 'text-primary' : 'text-dark'">
                                {{ faq.question }}
                            </span>
                            <span class="w-8 h-8 rounded-[6px] inline-flex items-center justify-center shrink-0">
                                <svg
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    width="18"
                                    height="18"
                                    class="w-[18px] h-[18px]"
                                    :class="activeFaq === index ? 'text-primary' : 'text-ink-body'"
                                    aria-hidden="true"
                                >
                                    <path d="M5 12h14" />
                                    <path v-if="activeFaq !== index" d="M12 5v14" />
                                </svg>
                            </span>
                        </button>
                        <div
                            :id="'faq-a-' + index"
                            role="region"
                            :aria-labelledby="'faq-q-' + index"
                            class="faq-accordion-grid"
                            :class="{ 'is-expanded': activeFaq === index }"
                        >
                            <div class="overflow-hidden min-h-0">
                                <div class="px-5 lg:px-6 pb-5 text-body-sm leading-[1.7] text-ink-body max-w-[820px] whitespace-pre-line break-words space-y-2">
                                    <p v-for="(line, lineIdx) in splitFaqLines(faq.answer)" :key="lineIdx">
                                        {{ line }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ======================================================== -->
        <!-- DIRECT SUPPORT CTA (Shared BANNER_GLOBAL_CTA)             -->
        <!-- ======================================================== -->
        <ProductCtaBanner />
    </div>
</template>

<script setup>
import { ref, computed, watch, getCurrentInstance } from 'vue'
import { Head, Link } from '@inertiajs/inertia-vue3'
import { useTranslate } from '@/composables/useTranslate.js'
import { useBannerTypography } from '@/composables/useBannerTypography.js'
import QuoteConsultationForm from '@/Components/QuoteConsultationForm.vue'
import ProductCtaBanner from '@/Pages/Product/Components/ProductCtaBanner.vue'

const DEFAULT_CONTACT_HERO_IMAGE = '/assets/images/contact/lien-he-hero.webp'

const props = defineProps({
    agencies: { type: Array, default: () => [] },
    faqs: { type: Array, default: () => [] },
    heroBanner: { type: Object, default: null },
    seo: { type: Object, default: () => null },
})

const instance = getCurrentInstance()
const { translate: trans, isEn, page } = useTranslate()

const {
    titleStyle: heroTitleStyle,
    subtitleStyle: heroSubtitleStyle,
    descriptionStyle: heroDescriptionStyle,
    hasTitleSize: heroHasTitleSize,
    hasTextAlign: heroHasTextAlign,
    boxAlignStyle: heroBoxAlignStyle,
    flexJustifyStyle: heroFlexJustifyStyle,
} = useBannerTypography(() => props.heroBanner)

// Shared site settings (HandleInertiaFrontendRequests shares `global` & `configs`)
const site = computed(() => ({
    ...(page.props.value?.global || {}),
    ...(page.props.value?.configs || {}),
}))

const getLocalizedConfig = (key) => {
    const cfg = site.value
    if (isEn.value) {
        const enVal = cfg[`${key}_en`]
        if (typeof enVal === 'string' && enVal.trim().length > 0) return enVal.trim()
        if (Array.isArray(enVal) && enVal.length > 0) return enVal
    }
    const val = cfg[key]
    if (typeof val === 'string') return val.trim() || ''
    return val ?? ''
}

const normalizeHeroImageUrl = (url) => {
    if (!url || typeof url !== 'string') return ''
    const trimmed = url.trim()
    if (!trimmed) return ''
    if (trimmed.includes('/static/assets/')) {
        return trimmed.replace(/^https?:\/\/[^/]+/, '').replace('/static/', '/')
    }
    return trimmed
}

const cmsHeroDesktopUrl = computed(() => {
    const raw = props.heroBanner?.image
    return normalizeHeroImageUrl(typeof raw === 'string' ? raw : raw?.url || props.heroBanner?.image_url || '')
})
const cmsHeroMobileUrl = computed(() => {
    const raw = props.heroBanner?.image_mobile
    return normalizeHeroImageUrl(typeof raw === 'string' ? raw : raw?.url || '')
})
const heroImageFailed = ref(false)
watch([cmsHeroDesktopUrl, cmsHeroMobileUrl], () => {
    heroImageFailed.value = false
})
const heroDesktopImageUrl = computed(() =>
    !heroImageFailed.value && (cmsHeroDesktopUrl.value || cmsHeroMobileUrl.value)
        ? cmsHeroDesktopUrl.value || cmsHeroMobileUrl.value
        : DEFAULT_CONTACT_HERO_IMAGE
)
const heroMobileImageUrl = computed(() =>
    !heroImageFailed.value && (cmsHeroMobileUrl.value || cmsHeroDesktopUrl.value)
        ? cmsHeroMobileUrl.value || cmsHeroDesktopUrl.value
        : DEFAULT_CONTACT_HERO_IMAGE
)
const handleHeroImageError = () => {
    if (!heroImageFailed.value && (cmsHeroDesktopUrl.value || cmsHeroMobileUrl.value)) {
        heroImageFailed.value = true
    }
}
const heroBreadcrumbLabel = computed(() => {
    const val = typeof props.heroBanner?.subtitle === 'string' ? props.heroBanner.subtitle.trim() : ''
    return val || trans('Liên hệ')
})
const heroTitle = computed(() => {
    const val = typeof props.heroBanner?.title === 'string' ? props.heroBanner.title.trim() : ''
    return val || trans('LIÊN HỆ VỚI CHÚNG TÔI')
})
const heroDescription = computed(() => {
    const val = typeof props.heroBanner?.description === 'string' ? props.heroBanner.description.trim() : ''
    return (
        val ||
        trans(
            'Đội ngũ tư vấn viên của Thành Khang luôn sẵn sàng hỗ trợ báo giá, tư vấn kỹ thuật và cung ứng vật tư chính hãng trên toàn quốc'
        )
    )
})
const heroImageAlt = computed(() => {
    const alt = props.heroBanner?.image?.alt || props.heroBanner?.image_mobile?.alt || ''
    return typeof alt === 'string' ? alt.trim() : ''
})

const safeRoute = (name, params, fallback) => {
    const proxy = instance?.proxy
    try {
        if (proxy && typeof proxy.route === 'function' && typeof proxy.routes === 'function') {
            const all = proxy.routes() || {}
            const localized = typeof proxy.routeLocaleName === 'function' ? proxy.routeLocaleName(name) : name
            if (all[localized] || all[name]) {
                const url = proxy.route(name, params)
                if (url && url !== '#') return url
            }
        }
    } catch (e) {
        // fall through
    }
    return fallback
}

const homeHref = computed(() => safeRoute('home', undefined, isEn.value ? '/en' : '/'))
const productsHref = computed(() => safeRoute('products.index', undefined, isEn.value ? '/en/products' : '/san-pham'))

const pageTitle = computed(
    () =>
        props.seo?.seo_meta_title ||
        props.seo?.title ||
        (isEn.value
            ? 'Contact & Technical RFQ Quotation | Thanh Khang'
            : trans('Liên hệ & Yêu cầu Báo giá Kỹ thuật (RFQ) | Thành Khang'))
)
const pageDescription = computed(
    () =>
        props.seo?.seo_meta_description ||
        props.seo?.description ||
        (isEn.value
            ? 'Contact Thanh Khang engineers for escalator spare parts, industrial chains, and fast technical RFQ quotations.'
            : trans('Liên hệ đội ngũ kỹ sư Thành Khang để tư vấn linh kiện thang cuốn, thang nâng ô tô, xích công nghiệp và nhận báo giá kỹ thuật nhanh chóng.'))
)

// Single source of truth: CMS general settings (settings.general)
const displayPhone = computed(
    () => site.value.general_phone || site.value.phone || site.value.hotline || ''
)
const cleanPhone = computed(() => String(displayPhone.value).replace(/[^\d+]/g, ''))
const displayEmail = computed(() => site.value.general_email || site.value.email || '')
const displayHours = computed(
    () => site.value.general_working_hours || site.value.working_hours || ''
)
const displayTaxCode = computed(
    () => site.value.general_tax_code || site.value.tax_code || ''
)

const contactCards = computed(() =>
    [
        displayPhone.value
            ? {
                  key: 'phone',
                  icon: '/assets/svg/icons/footer-phone.svg',
                  label: trans('Hotline tư vấn & kỹ thuật'),
                  value: displayPhone.value,
                  href: 'tel:' + cleanPhone.value,
              }
            : null,
        displayEmail.value
            ? {
                  key: 'email',
                  icon: '/assets/svg/icons/footer-mail.svg',
                  label: trans('Email tiếp nhận báo giá'),
                  value: displayEmail.value,
                  href: 'mailto:' + displayEmail.value,
              }
            : null,
        displayHours.value
            ? {
                  key: 'hours',
                  icon: '/assets/svg/clock.svg',
                  label: trans('Thời gian làm việc'),
                  value: displayHours.value,
                  href: '',
              }
            : null,
        displayTaxCode.value
            ? {
                  key: 'tax',
                  icon: '/assets/svg/icons/footer-building.svg',
                  label: trans('Thông tin pháp nhân'),
                  value: 'MST: ' + displayTaxCode.value,
                  href: '',
              }
            : null,
    ].filter(Boolean)
)

const contactFormTitle = computed(
    () => getLocalizedConfig('contact_form_title') || trans('Báo giá & tư vấn chọn vật tư')
)

const contactFormDescription = computed(
    () =>
        getLocalizedConfig('contact_form_description') ||
        trans(
            'Để lại thông tin để nhận báo giá và tư vấn lựa chọn tay vịn Semperit, xích thang cuốn, xích công nghiệp, quạt công nghiệp chính hãng.'
        )
)

const DEFAULT_ASSURANCES = [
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

const normalizeAssuranceItems = (rawList) => {
    if (!Array.isArray(rawList) || rawList.length === 0) return null
    const items = rawList
        .map((item, idx) => {
            const fallback = DEFAULT_ASSURANCES[idx % DEFAULT_ASSURANCES.length]
            if (typeof item === 'string') {
                const title = item.trim()
                return title ? { key: `${fallback.key}-${idx}`, icon: fallback.icon, title } : null
            }
            if (item && typeof item === 'object') {
                const title = String(item.title || item.label || item.text || '').trim()
                if (!title) return null
                return {
                    key: item.key || `${fallback.key}-${idx}`,
                    icon: (typeof item.icon === 'string' && item.icon.trim()) || fallback.icon,
                    title,
                }
            }
            return null
        })
        .filter(Boolean)
    return items.length > 0 ? items : null
}

const assurances = computed(() => {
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
    const fromGlobal = normalizeAssuranceItems(parsedGlobalAssurances)
    if (fromGlobal) return fromGlobal

    const commitmentFields = [1, 2, 3, 4]
        .map((n) => getLocalizedConfig(`home_contact_commitment_${n}`))
        .filter((val) => typeof val === 'string' && val.length > 0)
    const fromCommitments = normalizeAssuranceItems(commitmentFields)
    if (fromCommitments) return fromCommitments

    return DEFAULT_ASSURANCES.map((item) => ({
        key: item.key,
        icon: item.icon,
        title: trans(item.label),
    }))
})

// ---------- Offices (Single Source of Truth: CMS settings.general first, supplemented by Agency branches) ----------
const offices = computed(() => {
    const primary = []
    const address = String(site.value.general_address || site.value.address || '').trim()
    const showroom = String(site.value.showroom_address || '').trim()
    const addressLabel = getLocalizedConfig('footer_address_label') || trans('Trụ sở chính')
    const showroomLabel = getLocalizedConfig('footer_showroom_label') || trans('VPGD & Showroom')

    if (address) {
        primary.push({
            title: addressLabel,
            location: address,
            phone: displayPhone.value,
            hours: displayHours.value,
            map: '',
        })
    }
    if (showroom && showroom !== address) {
        primary.push({
            title: showroomLabel,
            location: showroom,
            phone: displayPhone.value,
            hours: displayHours.value,
            map: '',
        })
    }

    const groups = Array.isArray(props.agencies) ? props.agencies : []
    const agencyList = groups
        .flatMap((group) => (Array.isArray(group?.agencies) ? group.agencies : []))
        .filter((a) => a && a.title)

    if (primary.length > 0) {
        const seenLocations = new Set(primary.map((o) => o.location.toLowerCase()))
        const extras = agencyList
            .filter((a) => {
                const loc = String(a.location || '').trim().toLowerCase()
                return loc !== '' && !seenLocations.has(loc)
            })
            .map((a) => ({
                title: a.title,
                location: a.location || '',
                phone: displayPhone.value || (a.phone ? String(a.phone).replace(/^\D*(0\d{3})\D*(\d{3})\D*(\d{3})\D*$/, '$1 $2 $3') : ''),
                hours: displayHours.value,
                map: a.link_google_map || '',
            }))
        return [...primary, ...extras]
    }

    return agencyList.map((a) => ({
        title: a.title,
        location: a.location || '',
        phone: displayPhone.value || (a.phone ? String(a.phone).replace(/^\D*(0\d{3})\D*(\d{3})\D*(\d{3})\D*$/, '$1 $2 $3') : ''),
        hours: displayHours.value,
        map: a.link_google_map || '',
    }))
})

const activeOfficeIndex = ref(0)
const activeOffice = computed(() => offices.value[activeOfficeIndex.value] || offices.value[0] || null)
const mapsUrl = (office) =>
    office?.map || `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(office?.location || office?.title || '')}`
const directionsHref = computed(() => mapsUrl(activeOffice.value))

const DEFAULT_MAP_EMBED_URL = 'https://www.google.com/maps/d/u/0/embed?mid=1KA_2q7TN5yiQr8yA78HMzIbAqrprmeI&ehbc=2E312F&noprof=1'
const mapEmbedUrl = computed(() => {
    const raw = String(site.value.map_iframe || site.value.general_map_iframe || '').trim()
    if (!raw) return DEFAULT_MAP_EMBED_URL
    const iframeSrcMatch = raw.match(/<iframe[^>]+src=["']([^"']+)["']/i)
    const candidate = iframeSrcMatch ? iframeSrcMatch[1].trim() : raw
    if (/^https?:\/\/(www\.)?google\.[^/]+\/maps\//i.test(candidate)) {
        return candidate
    }
    return DEFAULT_MAP_EMBED_URL
})

// ---------- FAQ (CMS) ----------
const activeFaq = ref(0)
const toggleFaq = (index) => {
    activeFaq.value = activeFaq.value === index ? null : index
}
const splitFaqLines = (answer) => {
    if (typeof answer !== 'string') return []
    return answer
        .split(/\r?\n+/)
        .map((line) => line.trim())
        .filter(Boolean)
}
const cleanFaqQuestion = (question) => {
    if (typeof question !== 'string') return ''
    return question.trim().replace(/^\d+\.\s+/, '').trim() || question.trim()
}
const faqItems = computed(() =>
    (Array.isArray(props.faqs) ? props.faqs : [])
        .filter((item) => item?.question)
        .map((item) => ({
            ...item,
            question: cleanFaqQuestion(item.question),
        }))
)

// ---------- Form Initial Context (from URL query params) ----------
const initialContactContext = computed(() => {
    let params = null
    if (typeof window !== 'undefined' && window.location?.search) {
        params = new URLSearchParams(window.location.search)
    } else {
        const pageQuery = page.props.value?.route?.query
        if (pageQuery && typeof pageQuery === 'object') {
            params = new URLSearchParams(pageQuery)
        }
    }

    if (!params) {
        return { tab: 'quote', source: 'contact_page' }
    }

    const tabParam = (params.get('tab') || '').trim().toLowerCase()
    const product = (params.get('product') || '').trim()
    const sku = (params.get('sku') || '').trim()
    const category = (params.get('category') || '').trim()
    const material = (params.get('material') || '').trim()
    const color = (params.get('color') || '').trim()

    const noteParts = []
    if (material) {
        noteParts.push(
            isEn.value ? `Material: ${material}` : `${trans('Vật liệu')}: ${material}`
        )
    }
    if (color) {
        noteParts.push(
            isEn.value ? `Color: ${color}` : `${trans('Màu sắc')}: ${color}`
        )
    }

    return {
        tab: tabParam === 'consultation' ? 'consultation' : 'quote',
        source: 'contact_page',
        product,
        sku,
        category,
        rootCategory: category,
        note: noteParts.join('\n'),
    }
})
</script>

<style scoped>

.hero-scrim {
    background: linear-gradient(
        180deg,
        rgba(1, 16, 30, 0.78) 0%,
        rgba(1, 16, 30, 0.72) 60%,
        rgba(1, 16, 30, 0.84) 100%
    );
}
@media (min-width: 768px) {
    .hero-scrim {
        background: linear-gradient(
            90deg,
            rgba(1, 16, 30, 0.94) 0%,
            rgba(1, 16, 30, 0.88) 22%,
            rgba(1, 16, 30, 0.74) 40%,
            rgba(1, 16, 30, 0.36) 54%,
            rgba(1, 16, 30, 0) 64%
        );
    }
}
.faq-accordion-grid {
    display: grid;
    grid-template-rows: 0fr;
    transition: grid-template-rows 300ms cubic-bezier(0.22, 1, 0.36, 1);
}
.faq-accordion-grid.is-expanded {
    grid-template-rows: 1fr;
}
</style>
