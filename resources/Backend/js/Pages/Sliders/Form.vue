<template layout>
    <Form v-model="formData">
        <template #default="{ form, errors }">
            <div class="card">
                <div class="card-header font-bold text-slate-800">
                    {{ tt('models.setting.general_information') }}
                </div>
                <div class="card-body">
                    <Field v-model="form.title" :field="{
                        type: 'text',
                        name: 'title',
                        label: 'Tiêu đề chính',
                        size: 'sm',
                        placeholder: 'VD: GIẢI PHÁP THIẾT BỊ CÔNG NGHIỆP & PHỤ TÙNG THANG CUỐN CHUẨN OEM',
                    }" />
                    <Field v-model="form.subtitle" :field="{
                        type: 'text',
                        name: 'subtitle',
                        label: 'Phụ đề (Subtitle / Tagline)',
                        placeholder: 'VD: VỀ CHÚNG TÔI / GIẢI PHÁP TRUYỀN ĐỘNG & TIẾT KIỆM ĐIỆN',
                    }" />
                    <Field v-model="form.description" :field="{
                        type: 'textarea',
                        name: 'description',
                        label: 'Mô tả ngắn',
                        rows: 3,
                        placeholder: 'Cung cấp linh kiện thang cuốn, xích tải công nghiệp và giải pháp tiết kiệm điện hàng đầu...',
                    }" />

                    <!-- Tùy chỉnh hiển thị chữ & căn lề (Typography & Alignment - Tùy chọn) -->
                    <div class="pt-4 mt-4 border-t border-slate-100">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-600">
                                Tùy chỉnh hiển thị chữ &amp; căn lề (Tùy chọn)
                            </h4>
                            <button
                                type="button"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-medium rounded border transition-colors"
                                :class="
                                    hasCustomTypography(form)
                                        ? 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50 cursor-pointer'
                                        : 'border-slate-200 bg-slate-50 text-slate-400 cursor-not-allowed'
                                "
                                :disabled="!hasCustomTypography(form)"
                                @click="resetTypography(form)"
                            >
                                Khôi phục mặc định
                            </button>
                        </div>

                        <p class="text-xs text-slate-500 mb-3 leading-relaxed">
                            Để trống hoặc chọn Mặc định để giữ thiết kế gốc. Cỡ chữ và căn lề có thể tùy biến riêng cho từng ngôn ngữ VI / EN; trên Mobile cỡ chữ tự động thu nhỏ theo tỷ lệ.
                        </p>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="field">
                                <label
                                    for="slider-title-font-size"
                                    class="flex items-center label"
                                >
                                    Cỡ chữ Tiêu đề — Desktop (px)
                                </label>
                                <input
                                    id="slider-title-font-size"
                                    v-model="form.custom_fields.title_font_size"
                                    type="number"
                                    min="14"
                                    max="72"
                                    step="1"
                                    inputmode="numeric"
                                    class="p-inputtext p-component w-full"
                                    :class="{ 'p-invalid': Boolean(errors && errors['custom_fields.title_font_size']) }"
                                    :placeholder="getPositionTypographyHint(form.position_display).titlePlaceholder"
                                />
                                <small class="block text-xs text-slate-500 mt-1 leading-4">
                                    {{ getPositionTypographyHint(form.position_display).titleHint }}
                                </small>
                                <small
                                    v-if="errors && errors['custom_fields.title_font_size']"
                                    class="p-error block mt-1"
                                >
                                    {{ errors['custom_fields.title_font_size'] }}
                                </small>
                            </div>

                            <div class="field">
                                <label
                                    for="slider-subtitle-font-size"
                                    class="flex items-center label"
                                >
                                    Cỡ chữ Phụ đề / Nhãn trên — Desktop (px)
                                </label>
                                <input
                                    id="slider-subtitle-font-size"
                                    v-model="form.custom_fields.subtitle_font_size"
                                    type="number"
                                    min="12"
                                    max="48"
                                    step="1"
                                    inputmode="numeric"
                                    class="p-inputtext p-component w-full"
                                    :class="{ 'p-invalid': Boolean(errors && errors['custom_fields.subtitle_font_size']) }"
                                    :placeholder="getPositionTypographyHint(form.position_display).subtitlePlaceholder"
                                />
                                <small class="block text-xs text-slate-500 mt-1 leading-4">
                                    {{ getPositionTypographyHint(form.position_display).subtitleHint }}
                                </small>
                                <small
                                    v-if="errors && errors['custom_fields.subtitle_font_size']"
                                    class="p-error block mt-1"
                                >
                                    {{ errors['custom_fields.subtitle_font_size'] }}
                                </small>
                            </div>

                            <div class="field">
                                <label
                                    for="slider-description-font-size"
                                    class="flex items-center label"
                                >
                                    Cỡ chữ Mô tả — Desktop (px)
                                </label>
                                <input
                                    id="slider-description-font-size"
                                    v-model="form.custom_fields.description_font_size"
                                    type="number"
                                    min="12"
                                    max="32"
                                    step="1"
                                    inputmode="numeric"
                                    class="p-inputtext p-component w-full"
                                    :class="{ 'p-invalid': Boolean(errors && errors['custom_fields.description_font_size']) }"
                                    :placeholder="getPositionTypographyHint(form.position_display).descriptionPlaceholder"
                                />
                                <small class="block text-xs text-slate-500 mt-1 leading-4">
                                    {{ getPositionTypographyHint(form.position_display).descriptionHint }}
                                </small>
                                <small
                                    v-if="errors && errors['custom_fields.description_font_size']"
                                    class="p-error block mt-1"
                                >
                                    {{ errors['custom_fields.description_font_size'] }}
                                </small>
                            </div>
                        </div>

                        <!-- Căn chỉnh lề nội dung (Text Alignment) -->
                        <div class="field mt-4">
                            <span class="flex items-center label mb-2">
                                Căn chỉnh lề nội dung
                            </span>
                            <div
                                class="inline-flex flex-wrap gap-1.5"
                                role="radiogroup"
                                aria-label="Căn chỉnh lề nội dung"
                            >
                                <button
                                    v-for="option in textAlignOptions"
                                    :key="option.value || 'default'"
                                    type="button"
                                    role="radio"
                                    :aria-checked="(form.custom_fields?.text_align || '') === option.value"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium rounded border transition-colors cursor-pointer"
                                    :class="
                                        (form.custom_fields?.text_align || '') === option.value
                                            ? 'bg-primary text-white border-primary shadow-sm'
                                            : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50'
                                    "
                                    @click="setTextAlign(form, option.value)"
                                >
                                    <!-- Default Icon -->
                                    <svg
                                        v-if="option.value === ''"
                                        class="w-3.5 h-3.5 shrink-0"
                                        viewBox="0 0 16 16"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.5"
                                        stroke-linecap="round"
                                        aria-hidden="true"
                                    >
                                        <path d="M2.5 4h11M4.5 8h7M2.5 12h11" />
                                    </svg>
                                    <!-- Align Left Icon -->
                                    <svg
                                        v-else-if="option.value === 'left'"
                                        class="w-3.5 h-3.5 shrink-0"
                                        viewBox="0 0 16 16"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.5"
                                        stroke-linecap="round"
                                        aria-hidden="true"
                                    >
                                        <path d="M2.5 3.5h11M2.5 6.5h7.5M2.5 9.5h11M2.5 12.5h7.5" />
                                    </svg>
                                    <!-- Align Center Icon -->
                                    <svg
                                        v-else-if="option.value === 'center'"
                                        class="w-3.5 h-3.5 shrink-0"
                                        viewBox="0 0 16 16"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.5"
                                        stroke-linecap="round"
                                        aria-hidden="true"
                                    >
                                        <path d="M2.5 3.5h11M4.25 6.5h7.5M2.5 9.5h11M4.25 12.5h7.5" />
                                    </svg>
                                    <!-- Align Right Icon -->
                                    <svg
                                        v-else-if="option.value === 'right'"
                                        class="w-3.5 h-3.5 shrink-0"
                                        viewBox="0 0 16 16"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.5"
                                        stroke-linecap="round"
                                        aria-hidden="true"
                                    >
                                        <path d="M2.5 3.5h11M6 6.5h7.5M2.5 9.5h11M6 12.5h7.5" />
                                    </svg>
                                    <!-- Align Justify Icon -->
                                    <svg
                                        v-else
                                        class="w-3.5 h-3.5 shrink-0"
                                        viewBox="0 0 16 16"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.5"
                                        stroke-linecap="round"
                                        aria-hidden="true"
                                    >
                                        <path d="M2.5 3.5h11M2.5 6.5h11M2.5 9.5h11M2.5 12.5h11" />
                                    </svg>
                                    <span>{{ option.label }}</span>
                                </button>
                            </div>
                            <small class="block text-xs text-slate-500 mt-1.5 leading-4">
                                Chọn "Mặc định" để giữ nguyên bố cục căn lề gốc của vị trí banner.
                            </small>
                            <small
                                v-if="errors && errors['custom_fields.text_align']"
                                class="p-error block mt-1"
                            >
                                {{ errors['custom_fields.text_align'] }}
                            </small>
                        </div>
                    </div>

                    <!-- Cụm CTA Buttons -->
                    <div class="pt-3 mt-3 border-t border-slate-100">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">
                            Nút kêu gọi hành động (Call To Action - CTA)
                        </h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-3">
                            <Field v-model="form.primary_cta_text" :field="{
                                type: 'text',
                                name: 'primary_cta_text',
                                label: 'Nút chính - Tiêu đề',
                                placeholder: 'VD: Khám phá ngay',
                            }" />
                            <Field v-model="form.primary_cta_link" :field="{
                                type: 'text',
                                name: 'primary_cta_link',
                                label: 'Nút chính - Đường dẫn',
                                placeholder: 'VD: #product-categories-section hoặc /san-pham',
                            }" />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field v-model="form.secondary_cta_text" :field="{
                                type: 'text',
                                name: 'secondary_cta_text',
                                label: 'Nút phụ - Tiêu đề',
                                placeholder: 'VD: Nhận tư vấn thiết kế',
                            }" />
                            <Field v-model="form.secondary_cta_link" :field="{
                                type: 'text',
                                name: 'secondary_cta_link',
                                label: 'Nút phụ - Đường dẫn',
                                placeholder: 'VD: #contact-section hoặc /lien-he',
                            }" />
                        </div>
                    </div>

                    <div class="pt-3 mt-3 border-t border-slate-100">
                        <Field v-model="form.image" :field="{
                            type: 'file_upload',
                            name: 'image',
                            label: 'Hình desktop (Khuyến nghị: 1280x620px)',
                        }" />
                        <Field v-model="form.image_mobile" :field="{
                            type: 'file_upload',
                            name: 'image_mobile',
                            label: 'Hình mobile',
                        }" />
                        <Field v-model="form.is_video" :field="{
                            type: 'checkbox',
                            name: 'is_video',
                            label: 'Sử dụng Video thay cho hình ảnh',
                        }" />
                        <Field v-if="form.is_video" v-model="form.link" :field="{
                            type: 'text',
                            name: 'link',
                            label: 'Đường dẫn Video (YouTube / MP4)',
                        }" />
                    </div>
                </div>
            </div>
        </template>
        <template #aside="{ form }">
            <div class="card">
                <div class="card-body">
                    <Field v-model="form.status" :field="{
                        type: 'radio_list',
                        name: 'status',
                        label: 'Trạng thái',
                        options: schema.columns.status.list,
                    }" />
                    <Field v-model="form.position_sort" :field="{
                        type: 'number',
                        name: 'position_sort',
                        label: 'Thứ tự hiển thị (số lớn lên trước)',
                        placeholder: 'VD: 50, 40, 30, 20, 10',
                    }" />
                    <Field v-model="form.position_display" :field="{
                        type: 'radio_list',
                        name: 'position_display',
                        label: 'Vị trí hiển thị',
                        options: position_display,
                    }" />
                </div>
            </div>
        </template>
    </Form>
</template>
<script>
const POSITION_TYPOGRAPHY_DEFAULTS = {
    HOME_SLIDER: { title: 48, subtitle: 28, description: 18 },
    BANNER_ABOUT_HERO: { title: 48, subtitle: 28, description: 18 },
    BANNER_ABOUT_MISSION_VISION: { title: 24, subtitle: 18, description: 16 },
    ABOUT_MISSION_VISION_ITEMS: { title: 24, subtitle: 18, description: 16 },
    ABOUT_STATS_ITEMS: { title: 36, subtitle: 16, description: 16 },
    ABOUT_COMPANION_CARDS: { title: 24, subtitle: null, description: 16 },
    BANNER_PROCESS_HERO: { title: 38, subtitle: 16, description: 16 },
    BANNER_DOCUMENT_HERO: { title: 36, subtitle: 14, description: 14 },
    BANNER_DOCUMENT_CTA: { title: 28, subtitle: null, description: 16 },
    BANNER_PRODUCT_HERO: { title: 36, subtitle: 14, description: 14 },
    BANNER_GLOBAL_CTA: { title: 28, subtitle: null, description: 16 },
    BANNER_HOME_CATEGORIES_CTA: { title: 20, subtitle: 18, description: null },
    BANNER_HOME_TRUST: { title: 18, subtitle: null, description: 14 },
    HOME_TRUST_PILLARS: { title: 24, subtitle: null, description: 14 },
    BANNER_HOME_PROCESS: { title: 28, subtitle: null, description: 16 },
    HOME_PROCESS_STEPS: { title: 20, subtitle: 48, description: 16 },
}

const ALLOWED_TEXT_ALIGNS = ['left', 'center', 'right', 'justify']

const TEXT_ALIGN_OPTIONS = [
    { value: '', label: 'Mặc định' },
    { value: 'left', label: 'Trái' },
    { value: 'center', label: 'Giữa' },
    { value: 'right', label: 'Phải' },
    { value: 'justify', label: 'Căn đều' },
]

function normalizeCustomFields(raw) {
    const base =
        raw && typeof raw === 'object' && !Array.isArray(raw)
            ? { ...raw }
            : {}

    const normalizeValue = (val) => {
        if (val === null || val === undefined || val === '') return ''
        return String(val)
    }

    const rawAlign = typeof base.text_align === 'string' ? base.text_align.trim().toLowerCase() : ''

    return {
        ...base,
        title_font_size: normalizeValue(base.title_font_size),
        subtitle_font_size: normalizeValue(base.subtitle_font_size),
        description_font_size: normalizeValue(base.description_font_size),
        text_align: ALLOWED_TEXT_ALIGNS.includes(rawAlign) ? rawAlign : '',
    }
}

function buildFormData(item = {}) {
    const safeItem = item && typeof item === 'object' ? item : {}
    const customFields = normalizeCustomFields(safeItem.custom_fields)

    return {
        ...safeItem,
        position_sort: safeItem.position_sort ?? 0,
        target: safeItem.target ?? '_self',
        subtitle: safeItem.subtitle ?? customFields.subtitle ?? '',
        primary_cta_text: safeItem.primary_cta_text ?? customFields.primary_cta_text ?? '',
        primary_cta_link: safeItem.primary_cta_link ?? customFields.primary_cta_link ?? '',
        secondary_cta_text: safeItem.secondary_cta_text ?? customFields.secondary_cta_text ?? '',
        secondary_cta_link: safeItem.secondary_cta_link ?? customFields.secondary_cta_link ?? '',
        custom_fields: customFields,
    }
}

export default {
    props: ['item', 'schema', 'data'],
    data() {
        return {
            formData: buildFormData(this.item),
            position_display: this.data.slider.position_display,
            textAlignOptions: TEXT_ALIGN_OPTIONS,
        }
    },

    watch: {
        item(newItem) {
            this.formData = buildFormData(newItem)
        },
    },

    methods: {
        getPositionTypographyHint(position) {
            const preset = POSITION_TYPOGRAPHY_DEFAULTS[position] || null
            const buildHint = (px, min, max) => {
                if (px) {
                    return {
                        placeholder: `Mặc định: ${px}px`,
                        hint: `Mặc định vị trí này: ${px}px (hợp lệ ${min}–${max}px)`,
                    }
                }
                return {
                    placeholder: `Theo thiết kế (${min}–${max})`,
                    hint: `Hợp lệ ${min}–${max}px (để trống = mặc định)`,
                }
            }

            const title = buildHint(preset?.title, 14, 72)
            const subtitle = buildHint(preset?.subtitle, 12, 48)
            const description = buildHint(preset?.description, 12, 32)

            return {
                titlePlaceholder: title.placeholder,
                titleHint: title.hint,
                subtitlePlaceholder: subtitle.placeholder,
                subtitleHint: subtitle.hint,
                descriptionPlaceholder: description.placeholder,
                descriptionHint: description.hint,
            }
        },

        hasCustomTypography(form) {
            const cf = form?.custom_fields
            if (!cf || typeof cf !== 'object') return false
            return Boolean(
                (cf.title_font_size !== '' && cf.title_font_size !== null && cf.title_font_size !== undefined) ||
                (cf.subtitle_font_size !== '' && cf.subtitle_font_size !== null && cf.subtitle_font_size !== undefined) ||
                (cf.description_font_size !== '' && cf.description_font_size !== null && cf.description_font_size !== undefined) ||
                (typeof cf.text_align === 'string' && cf.text_align.trim() !== '')
            )
        },

        setTextAlign(form, value) {
            if (!form) return
            const base =
                form.custom_fields && typeof form.custom_fields === 'object' && !Array.isArray(form.custom_fields)
                    ? { ...form.custom_fields }
                    : {}
            form.custom_fields = {
                ...base,
                text_align: ALLOWED_TEXT_ALIGNS.includes(value) ? value : '',
            }
        },

        resetTypography(form) {
            if (!form) return
            const base =
                form.custom_fields && typeof form.custom_fields === 'object' && !Array.isArray(form.custom_fields)
                    ? { ...form.custom_fields }
                    : {}
            form.custom_fields = {
                ...base,
                title_font_size: '',
                subtitle_font_size: '',
                description_font_size: '',
                text_align: '',
            }
        },
    },
}
</script>
