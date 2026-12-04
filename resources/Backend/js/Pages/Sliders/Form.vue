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

                    <!-- Tùy chỉnh cỡ chữ hiển thị (Typography - Tùy chọn) -->
                    <div class="pt-4 mt-4 border-t border-slate-100">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-600">
                                Tùy chỉnh cỡ chữ hiển thị (Tùy chọn)
                            </h4>
                            <button
                                type="button"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-medium rounded border transition-colors"
                                :class="
                                    hasCustomFontSize(form)
                                        ? 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50 cursor-pointer'
                                        : 'border-slate-200 bg-slate-50 text-slate-400 cursor-not-allowed'
                                "
                                :disabled="!hasCustomFontSize(form)"
                                @click="resetTypography(form)"
                            >
                                Khôi phục mặc định
                            </button>
                        </div>

                        <p class="text-xs text-slate-500 mb-3 leading-relaxed">
                            Để trống để giữ cỡ chữ mặc định theo thiết kế. Trên Mobile cỡ chữ sẽ tự động thu nhỏ theo tỷ lệ để không vỡ bố cục.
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

function normalizeCustomFields(raw) {
    const base =
        raw && typeof raw === 'object' && !Array.isArray(raw)
            ? { ...raw }
            : {}

    const normalizeValue = (val) => {
        if (val === null || val === undefined || val === '') return ''
        return String(val)
    }

    return {
        ...base,
        title_font_size: normalizeValue(base.title_font_size),
        subtitle_font_size: normalizeValue(base.subtitle_font_size),
        description_font_size: normalizeValue(base.description_font_size),
    }
}

function buildFormData(item = {}) {
    const safeItem = item && typeof item === 'object' ? item : {}
    const customFields = normalizeCustomFields(safeItem.custom_fields)

    return {
        ...safeItem,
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

        hasCustomFontSize(form) {
            const cf = form?.custom_fields
            if (!cf || typeof cf !== 'object') return false
            return Boolean(
                (cf.title_font_size !== '' && cf.title_font_size !== null && cf.title_font_size !== undefined) ||
                (cf.subtitle_font_size !== '' && cf.subtitle_font_size !== null && cf.subtitle_font_size !== undefined) ||
                (cf.description_font_size !== '' && cf.description_font_size !== null && cf.description_font_size !== undefined)
            )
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
            }
        },
    },
}
</script>
