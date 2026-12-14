<template>
    <div>
        <Header />
        <slot />
        <Footer v-if="!isMigrated" />
        <SocialFixed />
        <NotificationPopup />
        <QuotePopupModal />
        <!-- <CursorIcon /> -->
    </div>
</template>

<script>
import QuotePopupModal from '@/Components/QuotePopupModal.vue'

export default {
    components: {
        QuotePopupModal,
    },
    computed: {
        isMigrated() {
            const comp = this.$page?.component || ''
            const url = this.$page?.url || ''
            return (
                comp === 'Home' ||
                comp === 'Home/Index' ||
                comp === 'About' ||
                comp === 'About/Index' ||
                comp === 'Product' ||
                comp === 'Product/Index' ||
                comp === 'Products' ||
                comp === 'Products/Index' ||
                url === '/' ||
                url === '' ||
                url.includes('gioi-thieu') ||
                url.includes('about') ||
                url.includes('san-pham') ||
                url.includes('products')
            )
        },
        isHome() {
            return this.isMigrated
        },
    },
    watch: {
        '$page.url': function (newUrl, oldUrl) {
            if (typeof document === 'undefined') return

            const seo = this.$page.props?.seo
            const global = this.$page.props?.global

            let seo_meta_title = seo?.seo_meta_title ?? global?.seo_meta_title ?? this.tt('Thành Khang - Thiết bị công nghiệp & Phụ tùng thang cuốn')
            let seo_meta_description = seo?.seo_meta_description ?? global?.seo_meta_description ?? this.tt('Cung cấp linh kiện thang cuốn, thang nâng ô tô, xích công nghiệp nhập khẩu chính hãng, hệ thống băng tải và quạt trần công nghiệp BLDC HVLS.')
            let seo_meta_robots = seo?.seo_meta_robots ?? global?.seo_meta_robots ?? 'index, follow'
            let seo_meta_keywords = seo?.seo_meta_keywords ?? global?.seo_meta_keywords ?? 'Thành Khang, phụ tùng thang cuốn, xích công nghiệp, hàng nhập khẩu chính hãng, quạt BLDC'
            let seo_image = seo?.seo_image ?? (global?.seo_image && !global.seo_image.includes('funkystyle') && !global.seo_image.includes('khoqua') && !global.seo_image.includes('copy.jpg') && !global.seo_image.includes('hhmaker') ? global.seo_image : '/og-image.jpg')
            const fallbackCanonical =
                (window.location.origin + window.location.pathname).replace(/\/+$/, '') ||
                window.location.origin
            const seo_canonical = seo?.seo_canonical || seo?.canonical || fallbackCanonical

            const titleEl = document.querySelector('title')
            if (titleEl) titleEl.textContent = seo_meta_title
            document.querySelector('meta[property="og:title"]')?.setAttribute('content', seo_meta_title)
            document.querySelector('meta[name="twitter:title"]')?.setAttribute('content', seo_meta_title)

            document.querySelector('meta[name="description"]')?.setAttribute('content', seo_meta_description)
            document.querySelector('meta[property="og:description"]')?.setAttribute('content', seo_meta_description)
            document.querySelector('meta[name="twitter:description"]')?.setAttribute('content', seo_meta_description)

            document.querySelector('meta[name="robots"]')?.setAttribute('content', seo_meta_robots)

            document.querySelector('meta[name="keywords"]')?.setAttribute('content', seo_meta_keywords)

            let absoluteSeoImage = seo_image
            if (seo_image && !seo_image.startsWith('http://') && !seo_image.startsWith('https://')) {
                absoluteSeoImage = window.location.origin + (seo_image.startsWith('/') ? '' : '/') + seo_image
            }

            document
                .querySelector('meta[property="og:image"]')
                ?.setAttribute('content', absoluteSeoImage)

            document.querySelector('meta[property="og:url"]')?.setAttribute('content', seo_canonical)
            document.querySelector('link[rel="canonical"]')?.setAttribute('href', seo_canonical)
        },
    },
}
</script>

<style>
/* Đảm bảo lớp overflow-hidden ngăn cuộn */
body.overflow-hidden {
    overflow: hidden;
}
</style>
