import { computed, unref } from 'vue'

const FIELD_CONFIG = {
    title: {
        key: 'title_font_size',
        min: 14,
        max: 72,
        mobileScale: 0.7,
        mobileFloor: 16,
    },
    subtitle: {
        key: 'subtitle_font_size',
        min: 12,
        max: 48,
        mobileScale: 0.75,
        mobileFloor: 13,
    },
    description: {
        key: 'description_font_size',
        min: 12,
        max: 32,
        mobileScale: 0.85,
        mobileFloor: 13,
    },
}

const ALLOWED_TEXT_ALIGNS = new Set(['left', 'center', 'right', 'justify'])

const MIN_VIEWPORT = 390
const MAX_VIEWPORT = 1280

export function extractBannerCustomFields(source) {
    if (!source || typeof source !== 'object' || Array.isArray(source)) {
        return null
    }
    if (
        source.custom_fields &&
        typeof source.custom_fields === 'object' &&
        !Array.isArray(source.custom_fields)
    ) {
        return source.custom_fields
    }
    if (
        source.banner &&
        typeof source.banner === 'object' &&
        source.banner.custom_fields &&
        typeof source.banner.custom_fields === 'object' &&
        !Array.isArray(source.banner.custom_fields)
    ) {
        return source.banner.custom_fields
    }
    if (
        'title_font_size' in source ||
        'subtitle_font_size' in source ||
        'description_font_size' in source ||
        'text_align' in source
    ) {
        return source
    }
    return null
}

export function parseBannerFontSize(raw, field = 'title') {
    const cfg = FIELD_CONFIG[field] || FIELD_CONFIG.title
    if (raw === null || raw === undefined || raw === '') return null
    const cleaned = typeof raw === 'string' ? raw.trim().replace(/px$/i, '') : raw
    if (cleaned === '' || cleaned === null || cleaned === undefined) return null
    const parsed = Number(cleaned)
    if (!Number.isFinite(parsed) || parsed <= 0) return null
    return Math.min(cfg.max, Math.max(cfg.min, Math.round(parsed)))
}

export function hasBannerFontSize(source, field = 'title') {
    const cfg = FIELD_CONFIG[field] || FIELD_CONFIG.title
    const cf = extractBannerCustomFields(source)
    if (!cf) return false
    return parseBannerFontSize(cf[cfg.key], field) !== null
}

function buildFluidFontSize(desktopPx, mobileScale, mobileFloor) {
    const mobilePx = Math.min(desktopPx, Math.max(mobileFloor, Math.round(desktopPx * mobileScale)))
    if (mobilePx >= desktopPx) {
        return `${desktopPx}px`
    }

    const slope = (desktopPx - mobilePx) / (MAX_VIEWPORT - MIN_VIEWPORT)
    const vwCoeff = Number((slope * 100).toFixed(3))
    const intercept = Number((mobilePx - slope * MIN_VIEWPORT).toFixed(2))

    const preferred =
        intercept >= 0
            ? `calc(${intercept}px + ${vwCoeff}vw)`
            : `calc(${vwCoeff}vw - ${Math.abs(intercept)}px)`

    return `clamp(${mobilePx}px, ${preferred}, ${desktopPx}px)`
}

function resolveLineHeight(desktopPx, field) {
    if (field === 'title') {
        return desktopPx >= 32 ? '1.3' : '1.38'
    }
    if (field === 'subtitle') {
        return '1.45'
    }
    return '1.55'
}

export function getBannerTextStyle(source, field = 'title', options = {}) {
    const cfg = FIELD_CONFIG[field] || FIELD_CONFIG.title
    const cf = extractBannerCustomFields(source)
    if (!cf) return {}

    const desktopPx = parseBannerFontSize(cf[cfg.key], field)
    if (desktopPx === null) return {}

    const mobileScale = typeof options.mobileScale === 'number' ? options.mobileScale : cfg.mobileScale
    const mobileFloor = typeof options.mobileFloor === 'number' ? options.mobileFloor : cfg.mobileFloor
    const lineHeight = options.lineHeight || resolveLineHeight(desktopPx, field)

    return {
        fontSize: buildFluidFontSize(desktopPx, mobileScale, mobileFloor),
        lineHeight,
    }
}

export function parseBannerTextAlign(source) {
    const raw =
        typeof source === 'string'
            ? source
            : extractBannerCustomFields(source)?.text_align
    if (typeof raw !== 'string') return null
    const normalized = raw.trim().toLowerCase()
    return ALLOWED_TEXT_ALIGNS.has(normalized) ? normalized : null
}

export function hasBannerTextAlign(source) {
    return parseBannerTextAlign(source) !== null
}

export function getBannerAlignStyle(source) {
    const align = parseBannerTextAlign(source)
    if (!align) return {}
    return { textAlign: align }
}

export function getBannerBoxAlignStyle(source) {
    const align = parseBannerTextAlign(source)
    if (!align) return {}
    if (align === 'left') {
        return {
            textAlign: 'left',
            marginLeft: '0px',
            marginRight: 'auto',
            alignItems: 'flex-start',
        }
    }
    if (align === 'center') {
        return {
            textAlign: 'center',
            marginLeft: 'auto',
            marginRight: 'auto',
            alignItems: 'center',
        }
    }
    if (align === 'right') {
        return {
            textAlign: 'right',
            marginLeft: 'auto',
            marginRight: '0px',
            alignItems: 'flex-end',
        }
    }
    return { textAlign: 'justify', alignItems: 'stretch' }
}

export function getBannerFlexJustifyStyle(source) {
    const align = parseBannerTextAlign(source)
    if (!align) return {}
    if (align === 'center') return { justifyContent: 'center' }
    if (align === 'right') return { justifyContent: 'flex-end' }
    return { justifyContent: 'flex-start' }
}

export function useBannerTypography(sourceOrGetter, options = {}) {
    const resolveSource = () => {
        if (typeof sourceOrGetter === 'function') {
            return sourceOrGetter()
        }
        return unref(sourceOrGetter)
    }

    const titleStyle = computed(() => getBannerTextStyle(resolveSource(), 'title', options.title))
    const subtitleStyle = computed(() =>
        getBannerTextStyle(resolveSource(), 'subtitle', options.subtitle)
    )
    const descriptionStyle = computed(() =>
        getBannerTextStyle(resolveSource(), 'description', options.description)
    )

    const hasTitleSize = computed(() => hasBannerFontSize(resolveSource(), 'title'))
    const hasSubtitleSize = computed(() => hasBannerFontSize(resolveSource(), 'subtitle'))
    const hasDescriptionSize = computed(() => hasBannerFontSize(resolveSource(), 'description'))

    const textAlign = computed(() => parseBannerTextAlign(resolveSource()))
    const hasTextAlign = computed(() => textAlign.value !== null)
    const alignStyle = computed(() => getBannerAlignStyle(resolveSource()))
    const boxAlignStyle = computed(() => getBannerBoxAlignStyle(resolveSource()))
    const flexJustifyStyle = computed(() => getBannerFlexJustifyStyle(resolveSource()))

    return {
        titleStyle,
        subtitleStyle,
        descriptionStyle,
        hasTitleSize,
        hasSubtitleSize,
        hasDescriptionSize,
        textAlign,
        hasTextAlign,
        alignStyle,
        boxAlignStyle,
        flexJustifyStyle,
        getStyle: (field, fieldOptions) => getBannerTextStyle(resolveSource(), field, fieldOptions),
    }
}
