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
        <!-- HERO BANNER — Liên hệ (Figma 939:2604, 1440×252)          -->
        <!-- ======================================================== -->
        <section class="relative w-full overflow-hidden bg-dark min-h-[220px] lg:min-h-[252px] flex items-center">
            <img
                src="/assets/images/contact/lien-he-hero.webp"
                alt=""
                aria-hidden="true"
                width="1920"
                height="336"
                class="absolute inset-0 w-full h-full object-cover object-center pointer-events-none select-none"
                loading="eager"
            />
            <div class="hero-scrim absolute inset-0 pointer-events-none" aria-hidden="true" />
            <div class="app-container-narrow relative z-10 py-10 lg:py-0">
                <div class="flex flex-col gap-5 max-w-[580px]">
                    <nav :aria-label="tt('Breadcrumb')" class="flex items-center gap-2 text-[14px]">
                        <Link :href="homeHref" class="text-gray-modern-300 hover:text-white transition-colors">
                            {{ tt('Trang chủ') }}
                        </Link>
                        <span class="text-gray-modern-300" aria-hidden="true">/</span>
                        <span class="font-medium text-surface" aria-current="page">{{ tt('Liên hệ') }}</span>
                    </nav>
                    <div class="flex flex-col gap-2">
                        <h1 class="text-h1-page-mobile lg:text-h1-page font-bold text-surface uppercase">
                            {{ tt('LIÊN HỆ VỚI CHÚNG TÔI') }}
                        </h1>
                        <p class="text-[14px] leading-[1.6] text-white max-w-[400px] drop-shadow-[0_1px_2px_rgba(0,0,0,0.4)]">
                            {{ tt('Đội ngũ tư vấn viên của Thành Khang luôn sẵn sàng hỗ trợ báo giá, tư vấn kỹ thuật và cung ứng vật tư chính hãng trên toàn quốc') }}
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
                <!-- Left: Support & Commitments (mapped to match QuotePopupModal) -->
                <div class="flex flex-col gap-7">
                    <div class="flex flex-col gap-3">
                        <h2 class="!text-h2-mobile lg:!text-pc-h5 font-bold text-dark">
                            {{ tt('Báo giá & tư vấn chọn vật tư') }}
                        </h2>
                        <p class="text-body-md text-ink-body">
                            {{ tt('Để lại thông tin để nhận báo giá và tư vấn lựa chọn tay vịn Semperit, xích thang cuốn, xích công nghiệp, quạt công nghiệp chính hãng.') }}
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
                                <p class="px-5 lg:px-6 pb-5 text-body-sm text-ink-body max-w-[800px] whitespace-pre-line">
                                    {{ faq.answer }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ======================================================== -->
        <!-- DIRECT SUPPORT CTA (Figma 940:2862)                       -->
        <!-- ======================================================== -->
        <section class="bg-surface pb-10 lg:pb-20">
            <div
                class="relative w-full overflow-hidden bg-dark py-12 md:py-16 lg:min-h-[362px] flex items-center justify-center"
            >
                <div class="cta-texture cta-texture--left pointer-events-none select-none" aria-hidden="true">
                    <div class="cta-texture__inner cta-texture__inner--left">
                        <img src="/assets/images/posts/cta-chain.webp" alt="" width="1584" height="672" loading="lazy" />
                    </div>
                </div>
                <div class="cta-texture cta-texture--right pointer-events-none select-none" aria-hidden="true">
                    <div class="cta-texture__inner cta-texture__inner--right">
                        <img src="/assets/images/posts/cta-chain.webp" alt="" width="1584" height="672" loading="lazy" />
                    </div>
                </div>

                <div
                    class="relative z-10 max-w-[600px] w-full mx-auto px-4 text-center flex flex-col items-center gap-6 lg:gap-8"
                >
                    <div class="flex flex-col items-center">
                        <h2
                            class="text-[22px] lg:text-[28px] font-bold leading-[1.6] text-surface uppercase lg:whitespace-nowrap"
                        >
                            {{ tt('CẦN HỖ TRỢ KỸ THUẬT KHẨN CẤP?') }}
                        </h2>
                        <p class="text-[14px] lg:text-[16px] font-medium leading-[1.6] text-gray-modern-400">
                            {{ tt('Hỗ trợ kỹ thuật 24/7, vật tư công nghiệp chính hãng tại Thành Khang') }}
                        </p>
                    </div>
                    <a
                        :href="'tel:' + cleanPhone"
                        class="bg-[#FAFAFA] hover:bg-[#005EA4] text-[#005EA4] hover:text-[#FAFAFA] text-[16px] lg:text-[18px] font-medium h-[49px] w-full max-w-[531px] px-6 py-2.5 rounded-[4px] inline-flex items-center justify-center transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary"
                    >
                        {{ tt('Gọi Hotline') }}: {{ displayPhone }}
                    </a>
                </div>
            </div>
        </section>
    </div>
</template>

<script setup>
import { ref, computed, getCurrentInstance } from 'vue'
import { Head, Link } from '@inertiajs/inertia-vue3'
import { useTranslate } from '@/composables/useTranslate.js'
import QuoteConsultationForm from '@/Components/QuoteConsultationForm.vue'

const props = defineProps({
    agencies: { type: Array, default: () => [] },
    faqs: { type: Array, default: () => [] },
    seo: { type: Object, default: () => null },
})

const instance = getCurrentInstance()
const { translate: trans, isEn, page } = useTranslate()

// Shared site settings (HandleInertiaFrontendRequests shares `global`)
const site = computed(() => page.props.value?.global || {})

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
        props.seo?.title ||
        (isEn.value
            ? 'Contact & Technical Consultation - Thành Khang'
            : trans('Liên hệ tư vấn kỹ thuật - Thành Khang | Thiết bị công nghiệp & Phụ tùng thang cuốn'))
)
const pageDescription = computed(
    () =>
        props.seo?.description ||
        (isEn.value
            ? 'Get in touch with Thành Khang for escalator spare parts, industrial conveyors and technical consultation.'
            : trans('Liên hệ ngay với Thành Khang để tư vấn linh kiện thang cuốn, thang nâng ô tô, xích công nghiệp và nhận báo giá nhanh.'))
)

// Safe fallbacks (Figma values) — used only when the CMS key is empty. Reported to Hub as missing keys.
const displayPhone = computed(() => site.value.hotline || '0967 732 665')
const cleanPhone = computed(() => String(displayPhone.value).replace(/[^\d+]/g, ''))
const displayEmail = computed(() => site.value.general_email || 'info@dvktthanhkhang.vn')
const displayHours = computed(() => site.value.general_working_hours || '08:00 – 17:30 (T2 – T6)')
const displayTaxCode = computed(() => site.value.general_tax_code || site.value.tax_code || '0107621881')

const contactCards = computed(() => [
    {
        key: 'phone',
        icon: '/assets/svg/icons/footer-phone.svg',
        label: trans('Hotline tư vấn & kỹ thuật'),
        value: displayPhone.value,
        href: 'tel:' + cleanPhone.value,
    },
    {
        key: 'email',
        icon: '/assets/svg/icons/footer-mail.svg',
        label: trans('Email tiếp nhận báo giá'),
        value: displayEmail.value,
        href: 'mailto:' + displayEmail.value,
    },
    {
        key: 'hours',
        icon: '/assets/svg/clock.svg',
        label: trans('Thời gian làm việc'),
        value: displayHours.value,
        href: '',
    },
    {
        key: 'tax',
        icon: '/assets/svg/icons/footer-building.svg',
        label: trans('Thông tin pháp nhân'),
        value: 'MST: ' + displayTaxCode.value,
        href: '',
    },
])

const assurances = computed(() => [
    {
        key: 'check',
        icon: '/assets/figma/quote-popup/icon-check-circle.svg',
        title: trans('Tư vấn chọn đúng mã & quy cách vật tư'),
    },
    {
        key: 'truck',
        icon: '/assets/figma/quote-popup/icon-truck.svg',
        title: trans('Giao hàng tận chân công trình'),
    },
    {
        key: 'file-check',
        icon: '/assets/figma/quote-popup/icon-file-check.svg',
        title: trans('Đầy đủ CO/CQ, hóa đơn VAT'),
    },
    {
        key: 'warranty',
        icon: '/assets/figma/quote-popup/icon-coins-hand.svg',
        title: trans('Cam kết bảo hành chính hãng'),
    },
])

// ---------- Offices (AgencyController `agencies` grouped by region) ----------
const offices = computed(() => {
    const groups = Array.isArray(props.agencies) ? props.agencies : []
    const list = groups.flatMap((group) => (Array.isArray(group?.agencies) ? group.agencies : []))
    const mapped = list
        .filter((a) => a && a.title)
        .map((a) => ({
            title: a.title,
            location: a.location || '',
            phone: a.phone ? String(a.phone).replace(/^\D*(0\d{3})\D*(\d{3})\D*(\d{3})\D*$/, '$1 $2 $3') : displayPhone.value,
            hours: displayHours.value,
            map: a.link_google_map || '',
        }))
    if (mapped.length) return mapped

    // Fallback when the Agency table is empty: CMS general settings (general_address + showroom_address)
    const fallback = []
    const address = site.value.general_address || ''
    const showroom = site.value.showroom_address || ''
    if (address) {
        fallback.push({ title: trans('Trụ sở chính – TNR Nguyễn Chí Thanh'), location: address, phone: displayPhone.value, hours: displayHours.value, map: '' })
    }
    if (showroom && showroom !== address) {
        fallback.push({ title: trans('VPGD & Showroom – Thống Nhất Complex'), location: showroom, phone: displayPhone.value, hours: displayHours.value, map: '' })
    }
    return fallback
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
const faqItems = computed(() => (Array.isArray(props.faqs) ? props.faqs : []).filter((item) => item?.question))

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

/* CTA chain texture (Figma 940:2866 / 940:2869) — ported 1:1 from the 1440 frame. Figma's rectangular
   "Rectangle 18" mask is intentionally NOT applied: clipping comes only from the banner's overflow-hidden. */
.cta-texture {
    display: none;
    position: absolute;
    align-items: center;
    justify-content: center;
    pointer-events: none;
}
.cta-texture--left {
    left: -268.4px;
    top: 85.11px;
    width: 816.817px;
    height: 415.251px;
}
.cta-texture--right {
    right: -290.7px;
    top: -129px;
    width: 835.703px;
    height: 424.852px;
}
.cta-texture__inner {
    position: relative;
    flex: none;
}
.cta-texture__inner img {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    max-width: none;
    object-fit: cover;
}
.cta-texture__inner--left {
    width: 779.966px;
    height: 259.989px;
    transform: rotate(-168.1deg) scaleY(-1);
}
.cta-texture__inner--right {
    width: 798px;
    height: 266px;
    transform: rotate(11.9deg) scaleY(-1);
}
/* Show each chain only from the width where its visible pixels no longer touch the CTA title, subtitle or
   buttons (Playwright pixel-diff sweep 768–1920, text rects padded 8px): left ≥ 1088px, right ≥ 1056px. */
@media (min-width: 1056px) {
    .cta-texture--right {
        display: flex;
    }
}
@media (min-width: 1088px) {
    .cta-texture--left {
        display: flex;
    }
}
</style>
