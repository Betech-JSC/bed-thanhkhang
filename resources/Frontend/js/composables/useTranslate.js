import { computed, inject, reactive, ref } from 'vue'
import { usePage } from '@inertiajs/inertia-vue3'

const TRANSLATE_I18N_KEY = Symbol('frontend-translate-i18n')

const VIETNAMESE_DIACRITIC_RE =
    /[àáạảãâầấậẩẫăằắặẳẵèéẹẻẽêềếệểễìíịỉĩòóọỏõôồốộổỗơờớợởỡùúụủũưừứựửữỳýỵỷỹđ]/i

const EXTRA_EN_FALLBACKS = {
    'Thép hợp kim cường độ cao': 'High-strength Alloy Steel',
    'Thép carbon nhiệt luyện': 'Heat-treated Carbon Steel',
    'Thép không gỉ công nghiệp': 'Industrial Stainless Steel',
    'Liên hệ đặt hàng & báo giá B2B': 'Contact for B2B Orders & Quotes',
}

// Reactive per-locale dictionary store (populated dynamically on client, synchronously on SSR)
const loadedDictionaries = reactive({
    vi: null,
    en: null,
})

const pendingLoads = {}

const localeLoaders = {
    vi: () => import('../../lang/vi.json'),
    en: () => import('../../lang/en.json'),
}

export function registerLocaleMessages(locale, dict) {
    const normalized = normalizeLocaleCode(locale)
    if (!normalized || !dict || typeof dict !== 'object') return
    const raw = dict.default && typeof dict.default === 'object' ? dict.default : dict
    loadedDictionaries[normalized] =
        normalized === 'en' ? { ...EXTRA_EN_FALLBACKS, ...raw } : { ...raw }
}

export async function loadFrontendLocaleMessages(locale = 'vi') {
    const normalized = normalizeLocaleCode(locale)
    if (loadedDictionaries[normalized]) {
        return loadedDictionaries[normalized]
    }
    const loader = localeLoaders[normalized]
    if (!loader) {
        return {}
    }
    if (!pendingLoads[normalized]) {
        pendingLoads[normalized] = loader()
            .then((mod) => {
                registerLocaleMessages(normalized, mod)
                return loadedDictionaries[normalized] || {}
            })
            .catch(() => {
                loadedDictionaries[normalized] = normalized === 'en' ? { ...EXTRA_EN_FALLBACKS } : {}
                return loadedDictionaries[normalized]
            })
            .finally(() => {
                delete pendingLoads[normalized]
            })
    }
    return pendingLoads[normalized]
}

function normalizeLocaleCode(raw, fallback = 'vi') {
    if (typeof raw !== 'string') return fallback
    const lower = raw.trim().toLowerCase()
    if (lower === 'en' || lower.startsWith('en-') || lower.startsWith('en_')) return 'en'
    if (lower === 'vi' || lower.startsWith('vi-') || lower.startsWith('vi_')) return 'vi'
    return lower || fallback
}

export function hasVietnameseDiacritics(text) {
    if (typeof text !== 'string' || !text) return false
    return VIETNAMESE_DIACRITIC_RE.test(text)
}

export function normalizeTranslateKey(raw) {
    if (raw === null || raw === undefined) return ''
    return String(raw)
        .replace(/\u00a0/g, ' ')
        .replace(/\s+/g, ' ')
        .trim()
}

function decodeBasicHtmlEntities(str) {
    if (typeof str !== 'string' || !str) return ''
    return str
        .replace(/&amp;/gi, '&')
        .replace(/&lt;/gi, '<')
        .replace(/&gt;/gi, '>')
        .replace(/&quot;/gi, '"')
        .replace(/&#0*39;|&apos;/gi, "'")
        .replace(/&nbsp;/gi, ' ')
        .replace(/&ndash;/gi, '–')
        .replace(/&mdash;/gi, '—')
}

function escapeBasicHtml(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
}

/**
 * Translate technical specification labels consistently across PDP sections,
 * normalizing whitespace/colons before looking up via `tt()`.
 */
export function translateSpecLabel(rawLabel, translator = null) {
    const normalized = normalizeTranslateKey(rawLabel)
    if (!normalized) return ''
    const fn = typeof translator === 'function' ? translator : (text) => text

    const direct = fn(normalized)
    if (direct && direct !== normalized) {
        return direct
    }

    const hasColon = normalized.endsWith(':')
    const base = hasColon ? normalized.slice(0, -1).trim() : normalized
    if (!base) return normalized

    const candidates = [base]
    const hyphenVariant = base.replace(/[–—]/g, '-')
    const enDashVariant = base.replace(/\s-\s/g, ' – ')
    if (hyphenVariant !== base) candidates.push(hyphenVariant)
    if (enDashVariant !== base) candidates.push(enDashVariant)

    for (const candidate of candidates) {
        const translatedBase = fn(candidate)
        if (translatedBase && translatedBase !== candidate) {
            return hasColon ? `${translatedBase}:` : translatedBase
        }
        if (!hasColon) {
            const withColon = `${candidate}:`
            const translatedColon = fn(withColon)
            if (translatedColon && translatedColon !== withColon) {
                return translatedColon.replace(/:\s*$/, '')
            }
        }
    }

    return normalized
}

/**
 * Translate technical specification values (numbers/units pass through untouched;
 * known Vietnamese phrases like strand count or heat-treatment notes localize on EN).
 */
export function translateSpecValue(rawValue, translator = null, isEnLocale = false) {
    const normalized = normalizeTranslateKey(rawValue)
    if (!normalized) return ''
    const fn = typeof translator === 'function' ? translator : (text) => text

    const direct = fn(normalized)
    if (direct && direct !== normalized) {
        return direct
    }

    if (!isEnLocale || !hasVietnameseDiacritics(normalized)) {
        return normalized
    }

    return normalized
        .replace(/\b(\d+)\s+hoặc\s+(\d+)\s+dãy\b/gi, '$1 or $2 strands')
        .replace(/\bchưa nhiệt luyện\b/gi, 'non-heat-treated')
        .replace(/\bnhiệt luyện\b/gi, 'heat-treated')
        .replace(/\bKiểu\s*\(type\)/gi, 'Type')
        .replace(/\bbề dày má\b/gi, 'plate thickness')
}

/**
 * Localize DB-seeded Vietnamese headings and `<li><strong>Label:</strong> Value</li>`
 * entries inside product rich HTML when rendering EN locale.
 */
export function localizeRichHtmlForLocale(rawHtml, isEnLocale = false, translator = null) {
    if (typeof rawHtml !== 'string' || !rawHtml.trim() || !isEnLocale) {
        return typeof rawHtml === 'string' ? rawHtml : ''
    }
    const fn = typeof translator === 'function' ? translator : (text) => text

    let localized = rawHtml.replace(
        /(<(h[1-6])\b[^>]*>)([^<]+)(<\/\2>)/gi,
        (full, openTag, tagName, inner, closeTag) => {
            const decoded = decodeBasicHtmlEntities(inner)
            const translated = translateSpecLabel(decoded, fn)
            if (translated && translated !== normalizeTranslateKey(decoded)) {
                return `${openTag}${escapeBasicHtml(translated)}${closeTag}`
            }
            return full
        }
    )

    localized = localized.replace(
        /(<li\b[^>]*>\s*<(strong|b)\b[^>]*>)([^<]+)(<\/\2>)/gi,
        (full, prefix, tagName, labelRaw, closeTag) => {
            const decodedLabel = decodeBasicHtmlEntities(labelRaw)
            const translatedLabel = translateSpecLabel(decodedLabel, fn)
            if (translatedLabel && translatedLabel !== normalizeTranslateKey(decodedLabel)) {
                return `${prefix}${escapeBasicHtml(translatedLabel)}${closeTag}`
            }
            return full
        }
    )

    localized = localized.replace(
        /(<li\b[^>]*>\s*<(?:strong|b)\b[^>]*>[^<]+<\/(?:strong|b)>\s*:?\s*)([^<]+)(<\/li>)/gi,
        (full, prefix, valueRaw, closeLi) => {
            const decodedValue = decodeBasicHtmlEntities(valueRaw)
            const translatedValue = translateSpecValue(decodedValue, fn, true)
            if (translatedValue && translatedValue !== normalizeTranslateKey(decodedValue)) {
                const leadingSpace = /^\s/.test(valueRaw) ? ' ' : ''
                return `${prefix}${leadingSpace}${escapeBasicHtml(translatedValue)}${closeLi}`
            }
            return full
        }
    )

    return localized
}

/**
 * Resolve current locale code ('vi' | 'en' | ...) from Inertia page props.
 */
export function resolveLocaleFromProps(pageProps, fallback = 'vi') {
    const loc = pageProps?.locale
    if (typeof loc === 'string' && loc) return loc
    return loc?.current || fallback
}

/**
 * Synchronize the active locale code on the lightweight i18n store.
 */
export function syncI18nLocale(i18n, locale) {
    const target = i18n?.global || i18n
    if (!target || !locale) return
    const normalized = normalizeLocaleCode(locale)

    if (typeof target.locale === 'object' && target.locale !== null && 'value' in target.locale) {
        if (target.locale.value !== normalized) {
            target.locale.value = normalized
        }
    } else if (typeof target.locale === 'string' && target.locale !== normalized) {
        target.locale = normalized
    }
}

function lookupInDict(dict, text) {
    if (!dict || typeof dict !== 'object') return null
    if (dict.ui && typeof dict.ui === 'object' && dict.ui[text]) {
        return dict.ui[text]
    }
    if (dict[text]) {
        return dict[text]
    }
    if (typeof text === 'string') {
        if (text.includes('\n')) {
            const literalSlashN = text.replace(/\r?\n/g, '\\n')
            if (dict.ui?.[literalSlashN]) return dict.ui[literalSlashN]
            if (dict[literalSlashN]) return dict[literalSlashN]

            const singleSpaced = text.replace(/\r?\n/g, ' ')
            if (dict.ui?.[singleSpaced]) return dict.ui[singleSpaced]
            if (dict[singleSpaced]) return dict[singleSpaced]
        }
        const trimmed = text.trim()
        if (trimmed !== text) {
            if (dict.ui?.[trimmed]) return dict.ui[trimmed]
            if (dict[trimmed]) return dict[trimmed]
        }
    }
    return null
}

/**
 * Translate text against the active locale dictionary without pulling in vue-i18n compiler.
 */
export function translateMessage(text, locale = 'vi', i18n = null) {
    if (!text) return ''

    const normalized = normalizeLocaleCode(locale)
    const composer = i18n?.global || i18n
    syncI18nLocale(composer, normalized)

    const composerMsgs = composer?.messages?.[normalized]
    const currentMsgs = composerMsgs || loadedDictionaries[normalized]

    const hit = lookupInDict(currentMsgs, text)
    if (hit !== null) {
        return hit
    }

    return text
}

/**
 * Create a lightweight reactive i18n store compatible with Vue plugin `.use(i18n)`
 * and `provideFrontendI18n()` without bundling `@intlify/message-compiler` or `vue-i18n`.
 */
export function createFrontendI18n(locale = 'vi', fallbackLocale = 'vi') {
    const activeLocale = ref(normalizeLocaleCode(locale))
    const fallback = normalizeLocaleCode(fallbackLocale)

    const composer = {
        locale: activeLocale,
        fallbackLocale: fallback,
        messages: loadedDictionaries,
        t(key) {
            return translateMessage(key, activeLocale.value, composer)
        },
        te(key) {
            return lookupInDict(loadedDictionaries[activeLocale.value], key) !== null
        },
    }

    return {
        global: composer,
        install(app) {
            app.config.globalProperties.$i18n = composer
        },
    }
}

/**
 * Provide the active i18n store to Composition API consumers via inject.
 */
export function provideFrontendI18n(appInstance, i18n) {
    appInstance.provide(TRANSLATE_I18N_KEY, i18n)
}

/**
 * Reactive translation composable for <script setup> components.
 * Uses `translate` (non-shadowing) so templates continue using global mixin `tt()`.
 */
export function useTranslate() {
    const page = usePage()
    const i18n = inject(TRANSLATE_I18N_KEY, null)

    const pageProps = computed(() => page?.props?.value ?? page?.props ?? {})
    const currentLocale = computed(() => resolveLocaleFromProps(pageProps.value, 'vi'))
    const isEn = computed(() => currentLocale.value === 'en')

    function translate(text) {
        return translateMessage(text, currentLocale.value, i18n)
    }

    return {
        translate,
        currentLocale,
        isEn,
        page,
        pageProps,
    }
}
