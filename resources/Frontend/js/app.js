import MainLayout from '@/Layouts/MainLayout.vue'
import { createInertiaApp, Head, Link } from '@inertiajs/inertia-vue3'
import { Inertia } from '@inertiajs/inertia'
import { InertiaProgress } from '@inertiajs/progress'
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers'
import { createPinia } from 'pinia'
import { createApp, h } from 'vue'
import { vScrollReveal } from '@/composables/useScrollReveal.js'
import {
    createFrontendI18n,
    loadFrontendLocaleMessages,
    provideFrontendI18n,
    resolveLocaleFromProps,
    syncI18nLocale,
    translateMessage,
} from '@/composables/useTranslate.js'
import route from 'ziggy-js'
import { Ziggy } from '../../../public/build/ziggy.frontend.js'

if (typeof window !== 'undefined') {
    Ziggy.url = window.location.origin
    Ziggy.port = window.location.port ? Number(window.location.port) : null
    Ziggy.location = window.location
    if (Ziggy.routes) {
        for (const name in Ziggy.routes) {
            delete Ziggy.routes[name].domain
        }
    }
}

import '../scss/app.scss'

import { useThemeStore } from './stores/themeStore.js'
import axios from 'axios'

// Axios: gửi cookie session và CSRF để POST/PUT/DELETE hoạt động với Laravel
axios.defaults.withCredentials = true
axios.defaults.xsrfCookieName = 'XSRF-TOKEN'
axios.defaults.xsrfHeaderName = 'X-XSRF-TOKEN'
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest'
window.axios = axios

createInertiaApp({
    title: (title) => title,
    resolve: (name) => {
        const page = resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue'))

        page.then((module) => {
            module.default.layout = module.default.layout || MainLayout
        })
        return page
    },
    async setup({ el, app, props, plugin }) {
        const pinia = createPinia()
        const initialLocale = props.initialPage.props.locale?.current || 'vi'
        const defaultLocale = props.initialPage.props.locale?.default || 'vi'

        // Dynamically load ONLY the active locale dictionary before mounting
        await loadFrontendLocaleMessages(initialLocale)

        const app_instance = createApp({ render: () => h(app, props) })
            .use(plugin)
            .use(pinia)
        const i18n = createFrontendI18n(initialLocale, defaultLocale)

        // Synchronize & lazy-load target locale dictionary when Inertia navigates
        Inertia.on('navigate', (event) => {
            const nextLocale = resolveLocaleFromProps(event.detail.page.props, '')
            if (nextLocale) {
                loadFrontendLocaleMessages(nextLocale).then(() => {
                    syncI18nLocale(i18n, nextLocale)
                })
            }
        })

        provideFrontendI18n(app_instance, i18n)

        app_instance
            .use(i18n)
            .component('Link', Link)
            .component('Head', Head)
            .directive('scroll-reveal', vScrollReveal)
            .mixin({
                methods: {
                    routeLocaleName(name) {
                        if (!name) return ''
                        if (name.startsWith('vi.') || name.startsWith('en.')) {
                            return Ziggy.routes && Ziggy.routes[name] ? name : name
                        }
                        const locale = resolveLocaleFromProps(
                            this.$page?.props || this.$inertia?.page?.props || props.initialPage?.props,
                            'vi'
                        )
                        if (!locale) return name
                        const localeName = locale + '.' + name

                        return Ziggy.routes && Ziggy.routes[localeName] ? localeName : name
                    },
                    route(
                        name,
                        params,
                        absolute = false,
                        config = { ...Ziggy }
                    ) {
                        try {
                            const res = route(this.routeLocaleName(name), params, absolute, config)
                            return res === '' ? '/' : res
                        } catch (e) {
                            console.error('Ziggy route error for: ' + name, e)
                            return '#'
                        }
                    },
                    routes() {
                        return Ziggy.routes
                    },
                    tt(text) {
                        const locale = resolveLocaleFromProps(
                            this.$page?.props || this.$inertia?.page?.props || props.initialPage?.props,
                            'vi'
                        )
                        return translateMessage(text, locale, i18n)
                    },
                    toMoney: function (value) {
                        const locale = resolveLocaleFromProps(
                            this.$page?.props || this.$inertia?.page?.props || props.initialPage?.props,
                            'vi'
                        )
                        let options = {}
                        if (locale === 'vi') {
                            options = {
                                minimumFractionDigits: 0,
                                style: 'currency',
                                currency: 'VND',
                            }
                        } else if (locale === 'en') {
                            options = {
                                minimumFractionDigits: 0,
                                style: 'currency',
                                currency: 'USD',
                            }
                        }

                        const formatter = new Intl.NumberFormat(locale, options)

                        return formatter.format(value ?? 0)
                    },
                    toNumber: function (value) {
                        return new Intl.NumberFormat('vi-VN', {
                            minimumFractionDigits: 1,
                            maximumFractionDigits: 4,
                            minimumSignificantDigits: 1,
                            maximumSignificantDigits: 4,
                        }).format(value)
                    },
                },
            })
            .mount(el)

        // Initialize theme after app is mounted
        const themeStore = useThemeStore()
        themeStore.initializeTheme()
    },
})
InertiaProgress.init({
    color: '#2970FF',
    showSpinner: true, // Hide the spinner
    delay: 50, // Show the progress bar after 200ms
})
