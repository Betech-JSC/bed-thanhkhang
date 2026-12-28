<template>
    <footer id="footer-section" class="w-full bg-[#FAFAFA] text-[#4B5565] antialiased">
        <!-- Footer Top Content (Figma 1264:48231 — 1440px max-w, 80px desktop side gutters = 1280px inner, pt 40px, pb 60px) -->
        <div class="max-w-[1440px] mx-auto px-4 md:px-8 xl:px-[80px] py-10 md:py-12 lg:pt-[40px] lg:pb-[60px]">
            <div class="flex flex-col lg:flex-row lg:items-start gap-8 lg:gap-12 xl:gap-[120px]">
                <!-- Left Brand Column (w-[360px] on 1440px matching Figma 1264:48231, Logo 203x68) -->
                <div class="w-full lg:w-[320px] xl:w-[360px] shrink-0 flex flex-col gap-3 lg:gap-[20px]">
                    <Link
                        v-if="resolvedLogoUrl"
                        :href="safeRoute('home', undefined, currentLocale === 'en' ? '/en' : '/')"
                        class="inline-block w-[138px] h-[46px] lg:w-[203px] lg:h-[68px] rounded-cta focus:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                        :aria-label="companyName || tt('Trang chủ')"
                    >
                        <img
                            :src="resolvedLogoUrl"
                            :srcset="resolvedLogoSrcset || undefined"
                            sizes="(max-width: 1023px) 138px, 203px"
                            :alt="companyName || ''"
                            width="203"
                            height="68"
                            loading="lazy"
                            decoding="async"
                            class="w-full h-full object-contain object-left"
                            @error="onLogoError"
                        />
                    </Link>

                    <div v-if="companyName || companyDescription" class="flex flex-col gap-1.5 lg:gap-[4px]">
                        <h3
                            v-if="companyName"
                            class="uppercase text-[14px] leading-[1.6] lg:text-[20px] lg:leading-[1.6] font-bold text-[#00284B]"
                        >
                            {{ companyName }}
                        </h3>
                        <p
                            v-if="companyDescription"
                            class="text-[13px] leading-[1.6] font-normal lg:text-[14px] lg:leading-[1.6] lg:font-medium text-[#4B5565]"
                        >
                            {{ companyDescription }}
                        </p>
                    </div>
                </div>

                <!-- Right 3 Equal Columns (Mobile 1-col; Desktop 800px on 1440px: 3 equal 266.67px columns at x:0, 266.67, 533.33 matching Figma 1264:48231) -->
                <div class="w-full lg:flex-1 min-w-0 grid grid-cols-1 lg:grid-cols-3 gap-[20px] lg:gap-y-8 lg:gap-x-0">
                    <!-- Column 1: Danh mục sản phẩm (Inter 700 16px/1.4 heading, mb 24px; Inter 500 14px/20px links, gap 16px) -->
                    <div
                        v-if="footerCategoryLinks && footerCategoryLinks.length"
                        class="col-span-1 min-w-0 font-inter"
                    >
                        <h4 class="font-inter font-bold text-[14px] lg:text-[16px] leading-[1.4] text-[#00284B] mb-3 lg:mb-[24px]">
                            {{ col1Title }}
                        </h4>
                        <ul class="font-inter flex flex-col gap-2.5 lg:gap-[16px] text-[13px] lg:text-[14px] leading-[20px] font-normal lg:font-medium text-[#4B5565]">
                            <li
                                v-for="(item, index) in footerCategoryLinks"
                                :key="index"
                            >
                                <Link
                                    :href="item.href"
                                    class="text-[#4B5565] hover:text-[#005EA4] transition-colors focus:outline-none focus-visible:underline block"
                                >
                                    {{ item.title }}
                                </Link>
                            </li>
                        </ul>
                    </div>

                    <!-- Column 2: Chính sách (Inter 700 16px/1.4 heading, mb 24px; Inter 500 14px/20px links, gap 16px) -->
                    <div v-if="policyLinks.length > 0" class="col-span-1 min-w-0 font-inter">
                        <h4 class="font-inter font-bold text-[14px] lg:text-[16px] leading-[1.4] text-[#00284B] mb-3 lg:mb-[24px]">
                            {{ col2Title }}
                        </h4>
                        <ul class="font-inter flex flex-col gap-2.5 lg:gap-[16px] text-[13px] lg:text-[14px] leading-[20px] font-normal lg:font-medium text-[#4B5565]">
                            <li v-for="(item, index) in policyLinks" :key="index">
                                <Link
                                    :href="item.url"
                                    class="text-[#4B5565] hover:text-[#005EA4] transition-colors focus:outline-none focus-visible:underline block"
                                >
                                    {{ item.title }}
                                </Link>
                            </li>
                        </ul>
                    </div>

                    <!-- Column 3: Thông tin liên hệ (Inter 700 16px/1.4 heading, mb 24px; Open Sans 500 14px/1.6 items, gap 12px) -->
                    <div class="col-span-1 min-w-0">
                        <h4 class="font-inter font-bold text-[14px] lg:text-[16px] leading-[1.4] text-[#00284B] mb-3 lg:mb-[24px]">
                            {{ col3Title }}
                        </h4>
                        <div class="font-sans flex flex-col gap-[12px] text-[13px] leading-[1.6] text-[#364152] lg:text-[14px] lg:leading-[1.6] lg:font-medium lg:text-[#4B5565]">
                            <a
                                v-if="displayHotline"
                                :href="'tel:' + cleanHotline"
                                class="flex items-center gap-2.5 lg:gap-[8px] hover:text-[#005EA4] transition-colors focus:outline-none focus-visible:underline"
                            >
                                <img
                                    src="/assets/svg/icons/footer-phone.svg"
                                    alt=""
                                    aria-hidden="true"
                                    width="24"
                                    height="24"
                                    class="w-[18px] h-[18px] lg:w-[24px] lg:h-[24px] shrink-0"
                                />
                                <span class="break-words min-w-0">{{ tt('Hotline') }}: {{ displayHotline }}</span>
                            </a>

                            <a
                                v-if="displayEmail"
                                :href="'mailto:' + displayEmail"
                                class="flex items-center gap-2.5 lg:gap-[8px] hover:text-[#005EA4] transition-colors focus:outline-none focus-visible:underline"
                            >
                                <img
                                    src="/assets/svg/icons/footer-mail.svg"
                                    alt=""
                                    aria-hidden="true"
                                    width="24"
                                    height="24"
                                    class="w-[18px] h-[18px] lg:w-[24px] lg:h-[24px] shrink-0"
                                />
                                <span class="break-all sm:break-words min-w-0">{{ tt('Email') }}: {{ displayEmail }}</span>
                            </a>

                            <div v-if="taxCode" class="flex items-center gap-2.5 lg:gap-[8px]">
                                <img
                                    src="/assets/svg/icons/footer-building.svg"
                                    alt=""
                                    aria-hidden="true"
                                    width="24"
                                    height="24"
                                    class="w-[18px] h-[18px] lg:w-[24px] lg:h-[24px] shrink-0"
                                />
                                <p class="break-words min-w-0">{{ tt('Mã số thuế') }}: {{ taxCode }}</p>
                            </div>

                            <div v-for="row in addressRows" :key="row.key" class="flex items-start gap-2.5 lg:gap-[8px]">
                                <img
                                    src="/assets/svg/icons/footer-pin.svg"
                                    alt=""
                                    aria-hidden="true"
                                    width="24"
                                    height="24"
                                    class="w-[18px] h-[18px] lg:w-[24px] lg:h-[24px] shrink-0 mt-0.5 lg:mt-0"
                                />
                                <p class="break-words min-w-0">{{ row.label }}: {{ row.value }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bottom Bar (Figma 1264:48231 Bot — 51px #00284B, aligned flush with top container) -->
        <div class="w-full bg-[#00284B]">
            <div class="max-w-[1440px] mx-auto px-4 md:px-8 xl:px-[80px] py-[12px] flex flex-row items-center justify-between gap-3">
                <p
                    v-if="copyrightDisplayText"
                    class="py-[4px] text-[12px] font-normal leading-[1.6] text-[#C9E0FF] min-w-0 truncate"
                >
                    {{ copyrightDisplayText }}
                </p>
                <span v-else />

                <div
                    v-if="facebookHref || linkedinHref || zaloHref || tiktokHref"
                    class="flex items-center gap-1 lg:gap-[24px] shrink-0"
                >
                    <a
                        v-if="facebookHref"
                        :href="facebookHref"
                        :target="isExternalUrl(facebookHref) ? '_blank' : undefined"
                        :rel="isExternalUrl(facebookHref) ? 'noopener noreferrer' : undefined"
                        class="min-w-[44px] min-h-[44px] -my-3 lg:min-w-0 lg:min-h-0 lg:my-0 lg:w-[20px] lg:h-[20px] inline-flex items-center justify-center rounded-cta hover:opacity-80 transition-opacity focus:outline-none focus-visible:ring-2 focus-visible:ring-[#C9E0FF] focus-visible:ring-offset-2 focus-visible:ring-offset-[#00284B]"
                        aria-label="Facebook"
                    >
                        <img
                            src="/assets/svg/icons/footer-facebook.svg"
                            alt=""
                            aria-hidden="true"
                            width="20"
                            height="20"
                            class="w-[20px] h-[20px] object-contain"
                        />
                    </a>

                    <a
                        v-if="linkedinHref"
                        :href="linkedinHref"
                        :target="isExternalUrl(linkedinHref) ? '_blank' : undefined"
                        :rel="isExternalUrl(linkedinHref) ? 'noopener noreferrer' : undefined"
                        class="min-w-[44px] min-h-[44px] -my-3 lg:min-w-0 lg:min-h-0 lg:my-0 lg:w-[20px] lg:h-[20px] inline-flex items-center justify-center rounded-cta hover:opacity-80 transition-opacity focus:outline-none focus-visible:ring-2 focus-visible:ring-[#C9E0FF] focus-visible:ring-offset-2 focus-visible:ring-offset-[#00284B]"
                        aria-label="LinkedIn"
                    >
                        <img
                            src="/assets/svg/icons/footer-linkedin.svg"
                            alt=""
                            aria-hidden="true"
                            width="20"
                            height="20"
                            class="w-[20px] h-[20px] object-contain"
                        />
                    </a>

                    <a
                        v-if="zaloHref"
                        :href="zaloHref"
                        :target="isExternalUrl(zaloHref) ? '_blank' : undefined"
                        :rel="isExternalUrl(zaloHref) ? 'noopener noreferrer' : undefined"
                        class="min-w-[44px] min-h-[44px] -my-3 lg:min-w-0 lg:min-h-0 lg:my-0 lg:w-[20px] lg:h-[20px] inline-flex items-center justify-center rounded-cta text-secondary hover:opacity-80 transition-opacity focus:outline-none focus-visible:ring-2 focus-visible:ring-[#C9E0FF] focus-visible:ring-offset-2 focus-visible:ring-offset-[#00284B]"
                        aria-label="Zalo"
                    >
                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            xmlns="http://www.w3.org/2000/svg"
                            width="20"
                            height="20"
                            class="w-[20px] h-[20px]"
                            aria-hidden="true"
                        >
                            <path
                                d="M12.49 10.272v-.45h1.347v6.322h-.77a.576.576 0 0 1-.577-.573v.001a3.273 3.273 0 0 1-1.938.632a3.284 3.284 0 0 1-3.284-3.282a3.284 3.284 0 0 1 3.284-3.282a3.273 3.273 0 0 1 1.937.632h.001zM6.919 7.79v.205c0 .382-.051.694-.3 1.06l-.03.034a7.714 7.714 0 0 0-.242.285L2.024 14.8h4.895v.768a.576.576 0 0 1-.577.576H0v-.362c0-.443.11-.641.25-.847L4.857 9.23H.192V7.79H6.92zm8.551 8.354a.48.48 0 0 1-.48-.48V7.79h1.441v8.354h-.961zM20.693 9.6a3.306 3.306 0 1 1 .002 6.612a3.306 3.306 0 0 1-.002-6.612zm-10.14 5.253a1.932 1.932 0 1 0 0-3.863a1.932 1.932 0 0 0 0 3.863zm10.14-.003a1.945 1.945 0 1 0 0-3.89a1.945 1.945 0 0 0 0 3.89z"
                                fill="currentColor"
                            />
                        </svg>
                    </a>

                    <a
                        v-if="tiktokHref"
                        :href="tiktokHref"
                        :target="isExternalUrl(tiktokHref) ? '_blank' : undefined"
                        :rel="isExternalUrl(tiktokHref) ? 'noopener noreferrer' : undefined"
                        class="min-w-[44px] min-h-[44px] -my-3 lg:min-w-0 lg:min-h-0 lg:my-0 lg:w-[20px] lg:h-[20px] inline-flex items-center justify-center rounded-cta text-secondary hover:opacity-80 transition-opacity focus:outline-none focus-visible:ring-2 focus-visible:ring-[#C9E0FF] focus-visible:ring-offset-2 focus-visible:ring-offset-[#00284B]"
                        aria-label="TikTok"
                    >
                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            xmlns="http://www.w3.org/2000/svg"
                            width="20"
                            height="20"
                            class="w-[20px] h-[20px]"
                            aria-hidden="true"
                        >
                            <path
                                d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-5.2 1.74a2.89 2.89 0 0 1 2.31-4.64a2.93 2.93 0 0 1 .88.13V9.4a6.84 6.84 0 0 0-1-.05A6.33 6.33 0 0 0 5 20.1a6.34 6.34 0 0 0 10.86-4.43v-7a8.16 8.16 0 0 0 4.77 1.52v-3.4a4.85 4.85 0 0 1-1-.1z"
                                fill="currentColor"
                            />
                        </svg>
                    </a>
                </div>
            </div>
        </div>
    </footer>
</template>

<script>
import { Link } from '@inertiajs/inertia-vue3'

export default {
    name: 'Footer',
    components: {
        Link,
    },
    props: {
        address: {
            type: String,
            default: '',
        },
        hotline: {
            type: String,
            default: '',
        },
        email: {
            type: String,
            default: '',
        },
    },
    data() {
        return {
            currentYear: new Date().getFullYear(),
            logoFallbackStage: 0,
        }
    },
    computed: {
        currentLocale() {
            const pageUrl = String(this.$page?.url || '').split('?')[0].split('#')[0]
            const urlLocale = pageUrl === '/en' || pageUrl.startsWith('/en/') ? 'en' : ''
            const raw =
                this.$page?.props?.locale?.current ||
                urlLocale ||
                this.$inertia?.page?.props?.locale?.current ||
                'vi'
            return String(raw).toLowerCase()
        },
        isEnglish() {
            return this.currentLocale === 'en'
        },
        siteConfig() {
            return {
                ...(this.$page?.props?.global || {}),
                ...(this.$page?.props?.configs || {}),
            }
        },
        cmsLogoUrl() {
            const raw = this.siteConfig.general_logo || this.siteConfig.logo || ''
            return typeof raw === 'string' ? raw.trim() : ''
        },
        resolvedLogoUrl() {
            if (this.logoFallbackStage > 0) return ''
            return this.cmsLogoUrl
        },
        resolvedLogoSrcset() {
            const url = this.resolvedLogoUrl
            if (url && /\/assets\/images\/logo\/logo-thanhkhang\.webp(?:$|\?)/i.test(url)) {
                return '/assets/images/logo/logo-thanhkhang-240w.webp 240w, /assets/images/logo/logo-thanhkhang.webp 480w'
            }
            return ''
        },
        companyName() {
            return (
                this.siteConfig.general_business_name ||
                this.siteConfig.company_name ||
                this.siteConfig.general_site_name ||
                ''
            )
        },
        copyrightBrandName() {
            return (
                this.getLocalizedConfig('copyright_name') ||
                (typeof this.siteConfig.general_site_name === 'string' && this.siteConfig.general_site_name.trim()) ||
                (typeof this.companyName === 'string' && this.companyName.trim()) ||
                ''
            )
        },
        copyrightDisplayText() {
            const custom = this.getLocalizedConfig('footer_copyright_text')
            if (custom) return custom
            if (this.copyrightBrandName) {
                return `© Copyright ${this.currentYear} ${this.copyrightBrandName}`
            }
            return ''
        },
        companyDescription() {
            return (
                this.getLocalizedConfig('footer_description') ||
                this.siteConfig.general_description ||
                this.siteConfig.description ||
                this.siteConfig.company_description ||
                this.siteConfig.general_site_name ||
                this.siteConfig.site_name ||
                ''
            )
        },
        col1Title() {
            return this.getLocalizedConfig('footer_col1_title') || this.tt('Danh mục sản phẩm')
        },
        col2Title() {
            return this.getLocalizedConfig('footer_col2_title') || this.tt('Chính sách')
        },
        col3Title() {
            return this.getLocalizedConfig('footer_col3_title') || this.tt('Thông tin liên hệ')
        },
        taxCode() {
            return this.siteConfig.tax_code || this.siteConfig.general_tax_code || this.siteConfig.mst || ''
        },
        footerCategoryLinks() {
            const raw =
                this.$page?.props?.product_categories ||
                (Array.isArray(this.siteConfig?.product_categories) ? this.siteConfig.product_categories : null) ||
                this.$page?.props?.data?.product_categories ||
                []
            if (!Array.isArray(raw) || raw.length === 0) return []
            const base = this.safeRoute(
                'products.index',
                undefined,
                this.currentLocale === 'en' ? '/en/products' : '/san-pham'
            )
                .split('?')[0]
                .replace(/\/+$/, '')
            return raw
                .filter((cat) => cat && (cat.title || cat.name) && !(Number(cat.parent_id) > 0))
                .slice(0, 6)
                .map((cat) => {
                    let href = ''
                    if (typeof cat.url === 'string' && cat.url.trim() && !cat.url.includes('?category=')) {
                        const stripped = cat.url.trim().replace(/^https?:\/\/[^/]+/i, '')
                        href = stripped ? (stripped.startsWith('/') ? stripped : `/${stripped}`) : ''
                    }
                    if (!href) {
                        href = cat.slug ? `${base}/${encodeURIComponent(cat.slug)}` : base
                    }
                    return {
                        title: cat.title || cat.name,
                        href,
                    }
                })
        },
        displayHotline() {
            return (
                this.hotline ||
                this.siteConfig.general_phone ||
                this.siteConfig.hotline ||
                this.siteConfig.phone ||
                ''
            )
        },
        contactHref() {
            const isEn = this.currentLocale === 'en'
            return this.safeRoute('contact', undefined, isEn ? '/en/contact' : '/lien-he')
        },
        cleanHotline() {
            return String(this.displayHotline || '').replace(/[^\d+]/g, '')
        },
        displayEmail() {
            return this.email || this.siteConfig.general_email || this.siteConfig.email || ''
        },
        displayAddress() {
            return this.address || this.siteConfig.general_address || this.siteConfig.address || ''
        },
        displayShowroomAddress() {
            const showroom = this.siteConfig.showroom_address || ''
            if (!showroom || showroom === this.displayAddress) return ''
            return showroom
        },
        addressRows() {
            return [
                {
                    key: 'address',
                    label: this.getLocalizedConfig('footer_address_label') || this.tt('Trụ sở'),
                    value: this.displayAddress,
                },
                {
                    key: 'showroom',
                    label: this.getLocalizedConfig('footer_showroom_label') || this.tt('VPGD & Showroom'),
                    value: this.displayShowroomAddress,
                },
            ].filter((row) => row.value)
        },
        facebookHref() {
            return this.normalizeSocialUrl(
                this.siteConfig.general_facebook ||
                    this.siteConfig.facebook ||
                    this.siteConfig.social_facebook ||
                    ''
            )
        },
        linkedinHref() {
            return this.normalizeSocialUrl(
                this.siteConfig.general_linkedin ||
                    this.siteConfig.linkedin ||
                    this.siteConfig.social_linkedin ||
                    ''
            )
        },
        zaloHref() {
            return this.normalizeZaloUrl(
                this.siteConfig.general_zalo ||
                    this.siteConfig.zalo ||
                    this.siteConfig.social_zalo ||
                    ''
            )
        },
        tiktokHref() {
            return this.normalizeSocialUrl(
                this.siteConfig.general_tiktok ||
                    this.siteConfig.tiktok ||
                    this.siteConfig.social_tiktok ||
                    ''
            )
        },
        policyLinks() {
            const cmsPolicies =
                this.$page?.props?.policies ||
                this.$page?.props?.configs?.policies ||
                this.$page?.props?.data?.policies ||
                []

            if (!Array.isArray(cmsPolicies) || cmsPolicies.length === 0) {
                return []
            }

            return cmsPolicies
                .filter((item) => item && (item.title || item.name))
                .map((item) => ({
                    title: item.title || item.name,
                    url:
                        (typeof item.url === 'string' && item.url.trim()) ||
                        this.getPolicyUrl(item.seo_slug || item.slug),
                }))
        },
    },
    watch: {
        cmsLogoUrl() {
            this.logoFallbackStage = 0
        },
    },
    methods: {
        getLocalizedConfig(key) {
            const cfg = this.siteConfig || {}
            if (this.isEnglish) {
                const enVal = cfg[`${key}_en`]
                if (typeof enVal === 'string' && enVal.trim().length > 0) {
                    return enVal.trim()
                }
            }
            const val = cfg[key]
            return typeof val === 'string' && val.trim().length > 0 ? val.trim() : ''
        },
        normalizeSocialUrl(raw) {
            if (typeof raw !== 'string') return ''
            const trimmed = raw.trim()
            if (!trimmed || trimmed === '#') return ''
            return trimmed
        },
        normalizeZaloUrl(raw) {
            if (typeof raw !== 'string') return ''
            const trimmed = raw.trim()
            if (!trimmed || trimmed === '#') return ''
            if (/^https?:\/\//i.test(trimmed)) return trimmed
            if (/^zalo\.me\//i.test(trimmed)) return `https://${trimmed}`
            const digits = trimmed.replace(/[^\d]/g, '')
            if (digits) return `https://zalo.me/${digits}`
            return ''
        },
        safeRoute(name, params, fallback = '/') {
            if (typeof this.route === 'function' && typeof this.routes === 'function') {
                const allRoutes = this.routes() || {}
                const localizedName =
                    typeof this.routeLocaleName === 'function' ? this.routeLocaleName(name) : name
                if (allRoutes[localizedName] || allRoutes[name]) {
                    try {
                        const url = this.route(name, params)
                        if (url && url !== '#') return url
                    } catch (e) {
                        // Fall through to fallback
                    }
                }
            }
            return fallback
        },
        getPolicyUrl(slug) {
            if (slug) {
                return this.safeRoute(
                    'policies.show',
                    slug,
                    this.currentLocale === 'en' ? `/en/policies/${slug}` : `/chinh-sach/${slug}`
                )
            }
            return this.safeRoute('policies.index', undefined, '/chinh-sach')
        },
        isExternalUrl(url) {
            return typeof url === 'string' && /^https?:\/\//i.test(url)
        },
        onLogoError() {
            this.logoFallbackStage = 1
        },
    },
}
</script>
