<template>
    <div
        v-if="zaloHref || phoneHref || showScrollTop"
        data-testid="floating-cta-widget"
        class="fixed right-4 lg:right-6 bottom-5 lg:bottom-[72px] z-[950] flex flex-col items-center gap-[16px] print:hidden"
    >
        <!-- Scroll-to-Top Floating Button -->
        <Transition
            enter-active-class="transition-all duration-200 ease-out"
            enter-from-class="opacity-0 translate-y-2 scale-95"
            enter-to-class="opacity-100 translate-y-0 scale-100"
            leave-active-class="transition-all duration-150 ease-in"
            leave-from-class="opacity-100 translate-y-0 scale-100"
            leave-to-class="opacity-0 translate-y-2 scale-95"
        >
            <button
                v-if="showScrollTop"
                type="button"
                data-testid="scroll-to-top-button"
                :aria-label="scrollTopLabel"
                :title="scrollTopLabel"
                class="w-[52px] h-[52px] lg:w-[60px] lg:h-[60px] rounded-full bg-[#00284B] hover:bg-[#005EA4] active:bg-[#003967] text-white shadow-lg inline-flex items-center justify-center transition-all duration-200 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#005EA4] focus-visible:ring-offset-2"
                @click="scrollToTop"
            >
                <svg
                    class="w-[22px] h-[22px] lg:w-[24px] lg:h-[24px]"
                    viewBox="0 0 24 24"
                    fill="none"
                    xmlns="http://www.w3.org/2000/svg"
                    aria-hidden="true"
                >
                    <path
                        d="M12 19V5M12 5L5 12M12 5L19 12"
                        stroke="currentColor"
                        stroke-width="2.2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    />
                </svg>
            </button>
        </Transition>

        <!-- Zalo Floating Button (Figma 1264:48278 top circle) -->
        <a
            v-if="zaloHref"
            :href="zaloHref"
            target="_blank"
            rel="noopener noreferrer"
            :aria-label="tt('Liên hệ Zalo')"
            :title="tt('Chat Zalo')"
            class="w-[52px] h-[52px] lg:w-[60px] lg:h-[60px] rounded-full bg-[#0068FF] hover:bg-[#0055D4] active:bg-[#0045B0] text-white shadow-lg inline-flex items-center justify-center transition-colors duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0068FF] focus-visible:ring-offset-2"
        >
            <svg
                class="w-[36px] h-[36px] lg:w-[42px] lg:h-[42px]"
                viewBox="0 0 24 24"
                fill="none"
                xmlns="http://www.w3.org/2000/svg"
                aria-hidden="true"
            >
                <!-- Official Zalo brand wordmark vector (Simple Icons) -->
                <path
                    d="M12.49 10.272v-.45h1.347v6.322h-.77a.576.576 0 0 1-.577-.573v.001a3.273 3.273 0 0 1-1.938.632a3.284 3.284 0 0 1-3.284-3.282a3.284 3.284 0 0 1 3.284-3.282a3.273 3.273 0 0 1 1.937.632h.001zM6.919 7.79v.205c0 .382-.051.694-.3 1.06l-.03.034a7.714 7.714 0 0 0-.242.285L2.024 14.8h4.895v.768a.576.576 0 0 1-.577.576H0v-.362c0-.443.11-.641.25-.847L4.857 9.23H.192V7.79H6.92zm8.551 8.354a.48.48 0 0 1-.48-.48V7.79h1.441v8.354h-.961zM20.693 9.6a3.306 3.306 0 1 1 .002 6.612a3.306 3.306 0 0 1-.002-6.612zm-10.14 5.253a1.932 1.932 0 1 0 0-3.863a1.932 1.932 0 0 0 0 3.863zm10.14-.003a1.945 1.945 0 1 0 0-3.89a1.945 1.945 0 0 0 0 3.89z"
                    fill="#FFFFFF"
                />
            </svg>
        </a>

        <!-- Hotline Floating Button (Figma 1264:48287 bottom circle) -->
        <a
            v-if="phoneHref"
            :href="phoneHref"
            :aria-label="tt('Gọi hotline') + (displayPhone ? ': ' + displayPhone : '')"
            :title="displayPhone ? tt('Gọi hotline') + ': ' + displayPhone : tt('Gọi hotline')"
            class="w-[52px] h-[52px] lg:w-[60px] lg:h-[60px] rounded-full bg-[#008910] hover:bg-[#00700D] active:bg-[#005B0A] text-white shadow-lg inline-flex items-center justify-center transition-colors duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#008910] focus-visible:ring-offset-2"
        >
            <svg
                class="w-[24px] h-[24px] lg:w-[28px] lg:h-[28px]"
                viewBox="0 0 24 24"
                fill="none"
                xmlns="http://www.w3.org/2000/svg"
                aria-hidden="true"
            >
                <path
                    d="M21.97 18.33C21.97 18.69 21.89 19.06 21.72 19.42C21.55 19.78 21.33 20.12 21.04 20.44C20.55 20.98 20.01 21.37 19.4 21.62C18.8 21.87 18.15 22 17.45 22C16.43 22 15.34 21.76 14.19 21.27C13.04 20.78 11.89 20.12 10.75 19.29C9.6 18.45 8.51 17.52 7.47 16.49C6.44 15.45 5.51 14.36 4.68 13.22C3.86 12.08 3.2 10.94 2.72 9.81C2.24 8.67 2 7.58 2 6.54C2 5.86 2.12 5.21 2.36 4.61C2.6 4 2.98 3.44 3.51 2.94C4.15 2.31 4.85 2 5.59 2C5.87 2 6.15 2.06 6.4 2.18C6.66 2.3 6.89 2.48 7.07 2.74L9.39 6.01C9.57 6.26 9.7 6.49 9.79 6.71C9.88 6.92 9.93 7.13 9.93 7.32C9.93 7.56 9.86 7.8 9.72 8.03C9.59 8.26 9.4 8.5 9.16 8.74L8.4 9.53C8.29 9.64 8.24 9.77 8.24 9.93C8.24 10.01 8.25 10.08 8.27 10.16C8.3 10.24 8.33 10.3 8.35 10.36C8.53 10.69 8.84 11.12 9.28 11.64C9.73 12.16 10.21 12.69 10.73 13.22C11.27 13.75 11.79 14.24 12.32 14.69C12.84 15.13 13.27 15.43 13.61 15.61C13.66 15.63 13.72 15.66 13.79 15.69C13.87 15.72 13.95 15.73 14.04 15.73C14.21 15.73 14.34 15.67 14.45 15.56L15.21 14.81C15.46 14.56 15.7 14.37 15.93 14.25C16.16 14.11 16.39 14.04 16.64 14.04C16.83 14.04 17.03 14.08 17.25 14.17C17.47 14.26 17.7 14.39 17.95 14.56L21.26 16.91C21.52 17.09 21.7 17.3 21.81 17.55C21.91 17.8 21.97 18.05 21.97 18.33Z"
                    fill="#FFFFFF"
                />
            </svg>
        </a>
    </div>
</template>

<script>
export default {
    name: 'FloatingCtaWidget',
    data() {
        return {
            showScrollTop: false,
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
        scrollTopLabel() {
            const translated = typeof this.tt === 'function' ? this.tt('Lên đầu trang') : 'Lên đầu trang'
            if (translated && translated !== 'Lên đầu trang') return translated
            return this.currentLocale === 'en' ? 'Back to top' : 'Lên đầu trang'
        },
        siteConfig() {
            return {
                ...(this.$page?.props?.global || {}),
                ...(this.$page?.props?.configs || {}),
            }
        },
        displayPhone() {
            const raw =
                this.siteConfig.general_phone ||
                this.siteConfig.hotline ||
                this.siteConfig.phone ||
                ''
            return typeof raw === 'string' ? raw.trim() : ''
        },
        cleanPhone() {
            return String(this.displayPhone || '').replace(/[^\d+]/g, '')
        },
        phoneHref() {
            return this.cleanPhone ? `tel:${this.cleanPhone}` : ''
        },
        zaloHref() {
            const raw =
                this.siteConfig.general_zalo ||
                this.siteConfig.zalo ||
                this.siteConfig.social_zalo ||
                ''
            const trimmed = typeof raw === 'string' ? raw.trim() : ''
            if (trimmed) {
                if (/^https?:\/\//i.test(trimmed)) return trimmed
                if (/^zalo\.me\//i.test(trimmed)) return `https://${trimmed}`
                const digits = trimmed.replace(/[^\d]/g, '')
                if (digits) return `https://zalo.me/${digits}`
            }
            const fallbackDigits = this.cleanPhone.replace(/^\+/, '')
            return fallbackDigits ? `https://zalo.me/${fallbackDigits}` : ''
        },
    },
    watch: {
        '$page.url'() {
            this.handleScroll()
        },
    },
    methods: {
        handleScroll() {
            if (typeof window === 'undefined') return
            const scrollY = window.scrollY ?? window.pageYOffset ?? 0
            this.showScrollTop = scrollY > 300
        },
        scrollToTop() {
            if (typeof window === 'undefined') return
            const prefersReducedMotion =
                typeof window.matchMedia === 'function' &&
                window.matchMedia('(prefers-reduced-motion: reduce)').matches
            window.scrollTo({
                top: 0,
                behavior: prefersReducedMotion ? 'auto' : 'smooth',
            })
        },
    },
    mounted() {
        if (typeof window !== 'undefined') {
            this.handleScroll()
            window.addEventListener('scroll', this.handleScroll, { passive: true })
        }
    },
    beforeUnmount() {
        if (typeof window !== 'undefined') {
            window.removeEventListener('scroll', this.handleScroll)
        }
    },
}
</script>
