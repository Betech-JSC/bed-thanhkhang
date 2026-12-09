<template>
    <div class="flex flex-col flex-1 min-w-0">
        <!-- Inline Success View -->
        <div
            v-if="isSubmitted"
            data-testid="quote-form-success"
            class="flex flex-col flex-1 items-center justify-center text-center py-8 sm:py-12 gap-4"
        >
            <div class="w-14 h-14 rounded-full bg-primary/10 flex items-center justify-center">
                <svg
                    class="w-7 h-7 text-primary"
                    viewBox="0 0 20 20"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <path
                        d="M6.25 10L8.75 12.5L13.75 7.5M18.3333 10C18.3333 14.6024 14.6024 18.3333 10 18.3333C5.39763 18.3333 1.66667 14.6024 1.66667 10C1.66667 5.39763 5.39763 1.66667 10 1.66667C14.6024 1.66667 18.3333 5.39763 18.3333 10Z"
                    />
                </svg>
            </div>
            <h3 class="text-h3-mobile md:text-h3 font-bold text-ink-heading">
                {{ successTitle }}
            </h3>
            <p class="text-body-sm text-ink-body max-w-md leading-[1.6]">
                {{ successMessage }}
            </p>
            <div class="mt-2 flex flex-wrap items-center justify-center gap-3">
                <button
                    type="button"
                    data-testid="quote-form-reset"
                    class="bg-surface-white hover:bg-primary-50 active:bg-secondary text-primary border-[1.5px] border-primary font-sans font-semibold text-body-sm leading-[1.25] min-h-[44px] px-5 py-2.5 rounded-cta transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                    @click="handleSendAnother"
                >
                    {{ translate('Gửi yêu cầu khác') }}
                </button>
                <button
                    v-if="showCloseAction"
                    type="button"
                    class="bg-primary hover:bg-primary-hover active:bg-primary-active text-surface font-sans font-semibold text-body-sm leading-[1.25] min-h-[44px] px-6 py-2.5 rounded-cta transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                    @click="$emit('close')"
                >
                    {{ translate('Đóng cửa sổ') }}
                </button>
            </div>
        </div>

        <!-- 2-Tab Interactive Form View -->
        <form
            v-else
            :id="formId"
            :class="[
                'flex flex-col flex-1',
                isModalVariant ? 'gap-3' : 'gap-4 md:gap-5',
            ]"
            novalidate
            @submit.prevent="handleSubmit"
        >
            <!-- 2-Tab Selector: Yêu cầu báo giá | Tư vấn chọn sản phẩm -->
            <div
                role="tablist"
                :aria-label="translate('Chọn loại yêu cầu')"
                class="grid grid-cols-2 gap-1 p-1 rounded-btn bg-surface-100 border border-surface-300"
            >
                <button
                    :id="`${formId}-tab-quote`"
                    type="button"
                    role="tab"
                    data-testid="quote-tab-quote"
                    :aria-selected="activeTab === 'quote'"
                    :aria-controls="`${formId}-tabpanel`"
                    :tabindex="activeTab === 'quote' ? 0 : -1"
                    class="min-h-[44px] px-2.5 sm:px-3 py-2 rounded-cta font-sans text-body-sm font-semibold leading-[1.25] transition-colors flex items-center justify-center text-center cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                    :class="
                        activeTab === 'quote'
                            ? 'bg-primary text-surface shadow-xs'
                            : 'bg-transparent text-ink-body hover:text-primary hover:bg-surface-white/70'
                    "
                    @click="selectTab('quote')"
                    @keydown.right.prevent="selectTab('consultation')"
                    @keydown.left.prevent="selectTab('consultation')"
                >
                    {{ tabQuoteLabel }}
                </button>
                <button
                    :id="`${formId}-tab-consultation`"
                    type="button"
                    role="tab"
                    data-testid="quote-tab-consultation"
                    :aria-selected="activeTab === 'consultation'"
                    :aria-controls="`${formId}-tabpanel`"
                    :tabindex="activeTab === 'consultation' ? 0 : -1"
                    class="min-h-[44px] px-2.5 sm:px-3 py-2 rounded-cta font-sans text-body-sm font-semibold leading-[1.25] transition-colors flex items-center justify-center text-center cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                    :class="
                        activeTab === 'consultation'
                            ? 'bg-primary text-surface shadow-xs'
                            : 'bg-transparent text-ink-body hover:text-primary hover:bg-surface-white/70'
                    "
                    @click="selectTab('consultation')"
                    @keydown.right.prevent="selectTab('quote')"
                    @keydown.left.prevent="selectTab('quote')"
                >
                    {{ tabConsultLabel }}
                </button>
            </div>

            <div
                :id="`${formId}-tabpanel`"
                role="tabpanel"
                :aria-labelledby="
                    activeTab === 'consultation'
                        ? `${formId}-tab-consultation`
                        : `${formId}-tab-quote`
                "
                :class="['flex flex-col', isModalVariant ? 'gap-2.5' : 'gap-3.5']"
            >
                <!-- Row 1: Full-width Product Bar (replaces half-width Mã sản phẩm in Tab 1 & unified with Tab 2) -->
                <div v-if="showProductBar" class="flex flex-col gap-1">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label
                            :for="`${formId}-product-code`"
                            class="text-body-sm font-medium text-field-label"
                        >
                            {{
                                isProductAutofilled
                                    ? translate('Sản phẩm đang xem')
                                    : translate('Tên / Mã sản phẩm')
                            }}
                        </label>
                        <div v-if="isProductAutofilled" class="flex items-center gap-1.5">
                            <span
                                class="inline-flex items-center px-2 py-0.5 rounded-cta bg-primary-50 border border-primary-200 text-body-xs font-semibold text-primary leading-tight"
                            >
                                {{ translate('Tự động điền') }}
                            </span>
                            <button
                                type="button"
                                data-testid="quote-clear-product"
                                :aria-label="translate('Xóa sản phẩm')"
                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-cta bg-surface-white hover:bg-error-50 border border-field-border hover:border-error-200 font-sans text-body-xs font-semibold text-ink-body hover:text-error-700 leading-tight transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                                @click="handleClearProduct"
                            >
                                <svg
                                    class="w-3 h-3 shrink-0"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2.25"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    aria-hidden="true"
                                >
                                    <line x1="18" y1="6" x2="6" y2="18" />
                                    <line x1="6" y1="6" x2="18" y2="18" />
                                </svg>
                                <span>{{ translate('Bỏ chọn') }}</span>
                            </button>
                        </div>
                    </div>
                    <div class="relative">
                        <input
                            :id="`${formId}-product-code`"
                            ref="productInputRef"
                            v-model="form.product_code"
                            type="text"
                            data-testid="quote-product-code-input"
                            :placeholder="translate('VD: TK-C2040 / Tên sản phẩm')"
                            :class="[
                                'w-full text-base rounded-btn shadow-xs px-3 transition-colors focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20',
                                inputPaddingYClass,
                                isProductAutofilled
                                    ? 'bg-primary-50/70 border border-primary-200 text-ink-heading font-medium placeholder:text-field-placeholder focus:bg-surface-white'
                                    : 'bg-surface-white border border-field-border text-ink-dark placeholder:text-field-placeholder',
                                !isProductAutofilled && hasProductValue ? 'pr-9' : '',
                            ]"
                            @input="handleProductInput"
                        />
                        <button
                            v-if="!isProductAutofilled && hasProductValue"
                            type="button"
                            data-testid="quote-clear-product"
                            :aria-label="translate('Xóa sản phẩm')"
                            class="absolute right-1.5 top-1/2 -translate-y-1/2 w-7 h-7 rounded-cta inline-flex items-center justify-center text-ink-subtle hover:text-error-700 hover:bg-error-50 transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                            @click="handleClearProduct"
                        >
                            <svg
                                class="w-4 h-4"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >
                                <line x1="18" y1="6" x2="6" y2="18" />
                                <line x1="6" y1="6" x2="18" y2="18" />
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Row 2: Full Name & Company -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 sm:gap-3">
                    <div class="flex flex-col gap-1">
                        <label
                            :for="`${formId}-name`"
                            class="text-body-sm font-medium text-field-label"
                        >
                            {{ translate('Họ và tên') }}<span class="text-field-required">*</span>
                        </label>
                        <input
                            :id="`${formId}-name`"
                            v-model.trim="form.name"
                            type="text"
                            autocomplete="name"
                            required
                            :placeholder="translate('Nguyễn Văn A')"
                            :aria-invalid="Boolean(errors.name)"
                            :class="[
                                baseInputClass,
                                { 'border-error focus:border-error focus:ring-error/20': errors.name },
                            ]"
                            @input="clearError('name')"
                        />
                        <p v-if="errors.name" class="text-body-xs text-error">
                            {{ errors.name }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-1">
                        <label
                            :for="`${formId}-company`"
                            class="text-body-sm font-medium text-field-label"
                        >
                            {{ translate('Tên công ty/ Đơn vị') }}
                        </label>
                        <input
                            :id="`${formId}-company`"
                            v-model.trim="form.company"
                            type="text"
                            autocomplete="organization"
                            :placeholder="translate('Công ty TNHH ABC')"
                            :class="baseInputClass"
                        />
                    </div>
                </div>

                <!-- Row 3: Email & Phone -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 sm:gap-3">
                    <div class="flex flex-col gap-1">
                        <label
                            :for="`${formId}-email`"
                            class="text-body-sm font-medium text-field-label"
                        >
                            {{ translate('Email') }}<span class="text-field-required">*</span>
                        </label>
                        <input
                            :id="`${formId}-email`"
                            v-model.trim="form.email"
                            type="email"
                            autocomplete="email"
                            required
                            :placeholder="translate('ten@congty.com')"
                            :aria-invalid="Boolean(errors.email)"
                            :class="[
                                baseInputClass,
                                { 'border-error focus:border-error focus:ring-error/20': errors.email },
                            ]"
                            @input="clearError('email')"
                        />
                        <p v-if="errors.email" class="text-body-xs text-error">
                            {{ errors.email }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-1">
                        <label
                            :for="`${formId}-phone`"
                            class="text-body-sm font-medium text-field-label"
                        >
                            {{ translate('Số điện thoại') }}<span class="text-field-required">*</span>
                        </label>
                        <input
                            :id="`${formId}-phone`"
                            v-model.trim="form.phone"
                            type="tel"
                            autocomplete="tel"
                            required
                            :placeholder="translate('0901 234 567')"
                            :aria-invalid="Boolean(errors.phone)"
                            :class="[
                                baseInputClass,
                                { 'border-error focus:border-error focus:ring-error/20': errors.phone },
                            ]"
                            @input="clearError('phone')"
                        />
                        <p v-if="errors.phone" class="text-body-xs text-error">
                            {{ errors.phone }}
                        </p>
                    </div>
                </div>

                <!-- Row 4: Full-width Application Dropdown (both tabs — zero category truncation) -->
                <div class="flex flex-col gap-1">
                    <label
                        :for="`${formId}-application`"
                        class="text-body-sm font-medium text-field-label"
                    >
                        {{ translate('Ứng dụng') }}
                    </label>
                    <select
                        :id="`${formId}-application`"
                        v-model="form.application"
                        data-testid="quote-application-select"
                        :class="[
                            baseInputClass,
                            { 'text-field-placeholder': !form.application },
                        ]"
                    >
                        <option value="">
                            {{ translate('Chọn danh mục sản phẩm') }}
                        </option>
                        <option
                            v-for="cat in mainProductCategories"
                            :key="cat.key"
                            :value="cat.title"
                        >
                            {{ cat.title }}
                        </option>
                    </select>
                </div>

                <!-- Row 5 (Tab 1 - Quote): 2-col Estimated Quantity & Desired Delivery Time -->
                <div v-if="activeTab === 'quote'" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 sm:gap-3">
                    <div class="flex flex-col gap-1">
                        <label
                            :for="`${formId}-quantity`"
                            class="text-body-sm font-medium text-field-label"
                        >
                            {{ translate('Số lượng dự kiến') }}
                        </label>
                        <input
                            :id="`${formId}-quantity`"
                            v-model.trim="form.quantity"
                            type="text"
                            data-testid="quote-quantity-input"
                            :placeholder="translate('VD: 50 mét, 10 bộ...')"
                            :class="baseInputClass"
                        />
                    </div>

                    <div class="flex flex-col gap-1">
                        <label
                            :for="`${formId}-delivery-time`"
                            class="text-body-sm font-medium text-field-label"
                        >
                            {{ translate('Thời gian giao hàng mong muốn') }}
                        </label>
                        <input
                            :id="`${formId}-delivery-time`"
                            v-model.trim="form.delivery_time"
                            type="text"
                            data-testid="quote-delivery-time-input"
                            :placeholder="translate('VD: Trong 7 ngày')"
                            :class="baseInputClass"
                        />
                    </div>
                </div>

                <!-- Row 5 (Tab 2 - Consultation): Full-width Desired Delivery Time -->
                <div v-else class="flex flex-col gap-1">
                    <label
                        :for="`${formId}-delivery-time-consultation`"
                        class="text-body-sm font-medium text-field-label"
                    >
                        {{ translate('Thời gian giao hàng mong muốn') }}
                    </label>
                    <input
                        :id="`${formId}-delivery-time-consultation`"
                        v-model.trim="form.delivery_time"
                        type="text"
                        data-testid="quote-delivery-time-input"
                        :placeholder="translate('VD: Trong 7 ngày')"
                        :class="baseInputClass"
                    />
                </div>

                <!-- Row 6: Message / Note -->
                <div class="flex flex-col gap-1">
                    <label
                        :for="`${formId}-note`"
                        class="text-body-sm font-medium text-field-label"
                    >
                        {{ translate('Lời nhắn') }}
                    </label>
                    <textarea
                        :id="`${formId}-note`"
                        v-model="form.note"
                        :placeholder="
                            activeTab === 'consultation'
                                ? translate('Nhập mô tả nhu cầu, điều kiện vận hành hoặc thông số thiết bị cần tư vấn...')
                                : translate('Nhập nội dung bạn cần báo giá (sản phẩm, số lượng, thời gian cần hàng...)')
                        "
                        :class="[
                            baseInputClass,
                            'resize-none',
                            isModalVariant
                                ? 'min-h-[68px] lg:min-h-[72px]'
                                : 'min-h-[104px] lg:min-h-[116px]',
                        ]"
                    ></textarea>
                </div>

                <!-- Row 7: Attachments / Drawings -->
                <QuoteAttachmentInput
                    :id="`${formId}-attachments`"
                    v-model="form.files"
                    :action-text="translate('Tải lên hình ảnh/bản vẽ thiết bị')"
                    :error="errors.images"
                    :disabled="isLoading"
                    :variant="variant"
                    @clear-error="clearError('images')"
                />
            </div>

            <!-- Server Error Alert -->
            <div
                v-if="serverError"
                class="rounded-btn bg-error-50 border border-error-200 px-3.5 py-2.5 text-body-sm text-error-700"
                role="alert"
            >
                {{ serverError }}
            </div>

            <!-- Submit CTA -->
            <button
                type="submit"
                :disabled="isLoading"
                data-testid="quote-popup-submit"
                :class="[
                    hideMobileSubmit ? 'hidden lg:flex' : 'flex',
                    'lg:mt-auto w-full min-h-[46px] bg-primary hover:bg-primary-hover active:bg-primary-active disabled:opacity-60 disabled:cursor-not-allowed text-surface font-sans font-semibold text-body-sm md:text-body-md leading-[1.25] px-6 py-2.5 rounded-cta transition-colors items-center justify-center gap-2 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2',
                ]"
            >
                <span
                    v-if="isLoading"
                    class="inline-block w-4 h-4 border-2 border-surface/30 border-t-surface rounded-full animate-spin"
                    aria-hidden="true"
                ></span>
                <span>{{ submitButtonLabel }}</span>
            </button>
        </form>
    </div>
</template>

<script setup>
import { computed, getCurrentInstance, nextTick, reactive, ref, watch } from 'vue'
import { useTranslate } from '@/composables/useTranslate.js'
import { validatePhoneNumber } from '@/lib/validator'
import QuoteAttachmentInput from '@/Components/QuoteAttachmentInput.vue'

const props = defineProps({
    variant: {
        type: String,
        default: 'modal',
        validator: (val) => ['modal', 'page'].includes(val),
    },
    formId: {
        type: String,
        default: 'quote-consultation-form',
    },
    initialContext: {
        type: Object,
        default: null,
    },
    syncKey: {
        type: [Number, String],
        default: 0,
    },
    defaultFormSource: {
        type: String,
        default: 'quote_popup_modal',
    },
    hideMobileSubmit: {
        type: Boolean,
        default: false,
    },
    showCloseAction: {
        type: Boolean,
        default: false,
    },
})

const emit = defineEmits(['submitted', 'close', 'state-change'])

const instance = getCurrentInstance()
const { translate, currentLocale, pageProps } = useTranslate()

const siteConfig = computed(() => ({
    ...(pageProps.value?.global || {}),
    ...(pageProps.value?.configs || {}),
}))

const getLocalizedConfig = (key) => {
    const cfg = siteConfig.value
    if (currentLocale.value === 'en') {
        const enVal = cfg[`${key}_en`]
        if (typeof enVal === 'string' && enVal.trim().length > 0) return enVal.trim()
    }
    const val = cfg[key]
    return typeof val === 'string' && val.trim().length > 0 ? val.trim() : ''
}

const tabQuoteLabel = computed(
    () => getLocalizedConfig('rfq_tab_quote') || translate('Yêu cầu báo giá')
)

const tabConsultLabel = computed(
    () => getLocalizedConfig('rfq_tab_consult') || translate('Tư vấn chọn sản phẩm')
)

const successTitle = computed(() => {
    const custom = getLocalizedConfig('rfq_success_title')
    if (custom) return custom
    return activeTab.value === 'consultation'
        ? translate('Gửi yêu cầu tư vấn thành công')
        : translate('Gửi yêu cầu báo giá thành công')
})

const successMessage = computed(
    () =>
        getLocalizedConfig('rfq_success_message') ||
        translate(
            'Cảm ơn quý khách đã liên hệ Thành Khang. Đội ngũ kỹ thuật và kinh doanh của chúng tôi sẽ phản hồi báo giá trong thời gian sớm nhất.'
        )
)

const isModalVariant = computed(() => props.variant === 'modal')

const inputPaddingYClass = computed(() => (isModalVariant.value ? 'py-1.5' : 'py-2'))

const baseInputClass = computed(() => [
    'w-full text-base bg-surface-white border border-field-border rounded-btn shadow-xs px-3 text-ink-dark placeholder:text-field-placeholder focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors',
    inputPaddingYClass.value,
])

const mainProductCategories = computed(() => {
    const raw =
        pageProps.value?.configs?.product_categories ||
        pageProps.value?.product_categories ||
        pageProps.value?.data?.product_categories ||
        []

    if (!Array.isArray(raw) || raw.length === 0) return []

    const seen = new Set()
    return raw
        .filter((cat) => cat && (!cat.parent_id || Number(cat.parent_id) === 0))
        .map((cat, idx) => {
            const title = String(cat.title || cat.name || '').trim()
            if (!title) return null
            const dedupeKey = title.toLowerCase()
            if (seen.has(dedupeKey)) return null
            seen.add(dedupeKey)
            return {
                key: cat.id || cat.slug || idx,
                id: cat.id ?? null,
                slug: String(cat.slug || '').trim(),
                title,
                children: [
                    ...(Array.isArray(cat.children) ? cat.children : []),
                    ...(Array.isArray(cat.nodes) ? cat.nodes : []),
                    ...(Array.isArray(cat.subcategories) ? cat.subcategories : []),
                ],
            }
        })
        .filter(Boolean)
})

const activeTab = ref('quote')
const productInputRef = ref(null)
const isProductAutofilled = ref(false)
const openedWithProductContext = ref(false)
const lastAutofilledProduct = ref('')

const form = reactive({
    name: '',
    company: '',
    email: '',
    phone: '',
    application: '',
    product_code: '',
    quantity: '',
    delivery_time: '',
    note: '',
    files: [],
})

const errors = reactive({
    name: '',
    email: '',
    phone: '',
    images: '',
})

const isLoading = ref(false)
const isSubmitted = ref(false)
const serverError = ref('')

const hasProductValue = computed(() => String(form.product_code || '').trim() !== '')

const showProductBar = computed(() => {
    if (activeTab.value === 'quote') return true
    return Boolean(isProductAutofilled.value || openedWithProductContext.value || hasProductValue.value)
})

const submitButtonLabel = computed(() => {
    if (isLoading.value) return translate('Đang gửi yêu cầu...')
    const customLabel = getLocalizedConfig('rfq_submit_label')
    if (customLabel) return customLabel
    return activeTab.value === 'consultation'
        ? translate('Gửi yêu cầu tư vấn')
        : translate('Gửi yêu cầu báo giá')
})

watch(
    [isLoading, isSubmitted, activeTab, submitButtonLabel],
    ([loading, submitted, tab, label]) => {
        emit('state-change', {
            isLoading: loading,
            isSubmitted: submitted,
            activeTab: tab,
            submitButtonLabel: label,
        })
    },
    { immediate: true }
)

const resolveContactUrl = () => {
    const proxy = instance?.proxy
    if (proxy && typeof proxy.route === 'function') {
        const resolved = proxy.route('contact.store')
        if (resolved && resolved !== '#') return resolved
    }
    if (typeof window !== 'undefined' && typeof window.route === 'function') {
        try {
            const resolved = window.route('contact.store')
            if (resolved && resolved !== '#') return resolved
        } catch (e) {
            // fallback to default endpoint
        }
    }
    return currentLocale.value === 'en' ? '/en/contacts' : '/contacts'
}

const buildPrefilledProductCode = (ctx) => {
    const sku = String(ctx?.sku || '').trim()
    const product = String(ctx?.product || '').trim()
    if (sku && product) {
        if (product.toLowerCase().includes(sku.toLowerCase())) {
            return product
        }
        return `${sku} - ${product}`
    }
    return sku || product || ''
}

const resolveMatchingApplication = (ctx) => {
    const candidates = [ctx?.rootCategory, ctx?.category]
        .map((v) => String(v || '').trim().toLowerCase())
        .filter(Boolean)

    if (candidates.length === 0 || mainProductCategories.value.length === 0) {
        return ''
    }

    const nodeMatches = (node, target) => {
        if (!node || typeof node !== 'object') return false
        const title = String(node.title || node.name || '').trim().toLowerCase()
        const slug = String(node.slug || node.seo_slug || '').trim().toLowerCase()
        if (title === target || slug === target) return true
        const children = [
            ...(Array.isArray(node.children) ? node.children : []),
            ...(Array.isArray(node.nodes) ? node.nodes : []),
            ...(Array.isArray(node.subcategories) ? node.subcategories : []),
        ]
        return children.some((child) => nodeMatches(child, target))
    }

    for (const candidate of candidates) {
        const directMatch = mainProductCategories.value.find(
            (cat) => cat.title.toLowerCase() === candidate || cat.slug.toLowerCase() === candidate
        )
        if (directMatch) return directMatch.title

        const nestedMatch = mainProductCategories.value.find((cat) => nodeMatches(cat, candidate))
        if (nestedMatch) return nestedMatch.title
    }

    return ''
}

const resetForm = () => {
    form.name = ''
    form.company = ''
    form.email = ''
    form.phone = ''
    form.application = ''
    form.product_code = ''
    form.quantity = ''
    form.delivery_time = ''
    form.note = ''
    form.files = []
    errors.name = ''
    errors.email = ''
    errors.phone = ''
    errors.images = ''
    serverError.value = ''
    isSubmitted.value = false
    isLoading.value = false
    isProductAutofilled.value = false
    openedWithProductContext.value = false
    lastAutofilledProduct.value = ''
}

const applyContextToForm = () => {
    const ctx = props.initialContext || {}
    activeTab.value = ctx.tab === 'consultation' ? 'consultation' : 'quote'

    const prefilled = buildPrefilledProductCode(ctx)
    form.product_code = prefilled
    lastAutofilledProduct.value = prefilled
    isProductAutofilled.value = prefilled !== ''
    openedWithProductContext.value = prefilled !== ''

    form.application = resolveMatchingApplication(ctx)

    if (typeof ctx.note === 'string' && ctx.note.trim() !== '' && !form.note) {
        form.note = ctx.note.trim()
    }
}

watch(
    () => props.syncKey,
    () => {
        if (isSubmitted.value) {
            resetForm()
        }
        applyContextToForm()
    },
    { immediate: true }
)

const selectTab = (tab) => {
    activeTab.value = tab === 'consultation' ? 'consultation' : 'quote'
    if (serverError.value) {
        serverError.value = ''
    }
}

const handleProductInput = () => {
    if (isProductAutofilled.value && form.product_code.trim() !== lastAutofilledProduct.value) {
        isProductAutofilled.value = false
    }
}

const handleClearProduct = () => {
    form.product_code = ''
    isProductAutofilled.value = false
    nextTick(() => {
        productInputRef.value?.focus()
    })
}

const handleSendAnother = () => {
    resetForm()
    applyContextToForm()
}

const clearError = (field) => {
    if (errors[field]) {
        errors[field] = ''
    }
    if (serverError.value) {
        serverError.value = ''
    }
}

const validateForm = () => {
    errors.name = ''
    errors.email = ''
    errors.phone = ''
    errors.images = ''
    serverError.value = ''

    let isValid = true

    if (!form.name || form.name.trim().length < 2) {
        errors.name = translate('Vui lòng nhập họ và tên.')
        isValid = false
    }

    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
    if (!form.email || !emailRegex.test(form.email.trim())) {
        errors.email = translate('Vui lòng nhập địa chỉ email hợp lệ.')
        isValid = false
    }

    const phoneCheck = validatePhoneNumber(form.phone, {
        locale: currentLocale.value,
    })
    if (!phoneCheck.valid) {
        errors.phone = translate(phoneCheck.message) || phoneCheck.message
        isValid = false
    }

    return isValid
}

const handleSubmit = async () => {
    if (isLoading.value) return
    if (!validateForm()) {
        await nextTick()
        if (typeof document !== 'undefined') {
            document
                .querySelector(`#${props.formId} [aria-invalid="true"]`)
                ?.scrollIntoView({ behavior: 'smooth', block: 'center' })
        }
        return
    }

    isLoading.value = true
    serverError.value = ''

    const isConsultation = activeTab.value === 'consultation'
    const leadType = isConsultation ? 'consultation' : 'quote'
    const requestTypeLabel = isConsultation ? 'Tư vấn chọn sản phẩm' : 'Yêu cầu báo giá'
    const applicationVal = (form.application || '').trim()
    const productCodeVal = (form.product_code || '').trim()
    const quantityVal = isConsultation ? '' : (form.quantity || '').trim()
    const deliveryTimeVal = (form.delivery_time || '').trim()
    const noteVal = (form.note || '').trim()
    const formSourceVal = props.initialContext?.source || props.defaultFormSource

    const dataFields = {
        'Loại yêu cầu': requestTypeLabel,
        'Họ và tên': form.name.trim(),
        'Tên công ty/ Đơn vị': form.company.trim(),
        Email: form.email.trim(),
        'Số điện thoại': form.phone.trim(),
        ...(applicationVal ? { 'Ứng dụng': applicationVal } : {}),
        ...(productCodeVal ? { 'Mã sản phẩm': productCodeVal } : {}),
        ...(quantityVal ? { 'Số lượng dự kiến': quantityVal } : {}),
        ...(deliveryTimeVal ? { 'Thời gian giao hàng mong muốn': deliveryTimeVal } : {}),
        'Lời nhắn': noteVal,
        form_source: formSourceVal,
        lead_type: leadType,
        product_context: props.initialContext,
    }

    const payload = {
        type: 'CONTACT_FORM',
        lead_type: leadType,
        form_source: formSourceVal,
        name: form.name.trim(),
        company: form.company.trim(),
        email: form.email.trim(),
        phone: form.phone.trim(),
        application: applicationVal,
        product_code: productCodeVal,
        quantity: quantityVal,
        delivery_time: deliveryTimeVal,
        note: noteVal,
        data: dataFields,
    }

    try {
        const endpoint = resolveContactUrl()
        const hasFiles = Array.isArray(form.files) && form.files.length > 0
        let requestBody = payload
        if (hasFiles) {
            const formData = new FormData()
            formData.append('type', payload.type)
            formData.append('lead_type', payload.lead_type)
            formData.append('form_source', payload.form_source)
            formData.append('name', payload.name)
            formData.append('company', payload.company)
            formData.append('email', payload.email)
            formData.append('phone', payload.phone)
            if (payload.application) formData.append('application', payload.application)
            if (payload.product_code) formData.append('product_code', payload.product_code)
            if (payload.quantity) formData.append('quantity', payload.quantity)
            if (payload.delivery_time) formData.append('delivery_time', payload.delivery_time)
            formData.append('note', payload.note)
            formData.append('contact[type]', payload.type)
            formData.append('contact[data]', JSON.stringify(payload.data))
            form.files.forEach((file) => {
                formData.append('contact[images][]', file)
            })
            requestBody = formData
        }

        const csrfToken =
            typeof document !== 'undefined'
                ? document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                : ''

        if (typeof window !== 'undefined' && window.axios) {
            await window.axios.post(endpoint, requestBody, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
                },
            })
        } else {
            const xsrfMatch =
                typeof document !== 'undefined'
                    ? document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/)
                    : null
            const xsrfToken = xsrfMatch ? decodeURIComponent(xsrfMatch[1]) : ''
            const response = await fetch(endpoint, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    ...(hasFiles ? {} : { 'Content-Type': 'application/json' }),
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    ...(csrfToken
                        ? { 'X-CSRF-TOKEN': csrfToken }
                        : xsrfToken
                        ? { 'X-XSRF-TOKEN': xsrfToken }
                        : {}),
                },
                body: hasFiles ? requestBody : JSON.stringify(payload),
            })
            if (!response.ok) {
                const errJson = await response.json().catch(() => null)
                const err = new Error(errJson?.message || 'Request failed')
                err.response = { status: response.status, data: errJson }
                throw err
            }
        }
        isSubmitted.value = true
        emit('submitted', { tab: activeTab.value, payload })
    } catch (error) {
        const responseData = error?.response?.data
        if (responseData?.errors && typeof responseData.errors === 'object') {
            if (responseData.errors.name?.[0]) errors.name = responseData.errors.name[0]
            if (responseData.errors.email?.[0]) errors.email = responseData.errors.email[0]
            if (responseData.errors.phone?.[0]) errors.phone = responseData.errors.phone[0]
            const imageErrorKey = Object.keys(responseData.errors).find(
                (k) =>
                    k === 'images' ||
                    k === 'contact.images' ||
                    k.startsWith('contact.images.') ||
                    k.startsWith('images.')
            )
            if (imageErrorKey) {
                const val = responseData.errors[imageErrorKey]
                errors.images = Array.isArray(val) ? val[0] : String(val || '')
            }
            serverError.value =
                responseData.message || translate('Vui lòng kiểm tra lại thông tin đã nhập.')
        } else {
            serverError.value =
                responseData?.message ||
                translate(
                    'Không thể gửi yêu cầu lúc này. Vui lòng thử lại sau hoặc gọi hotline để được hỗ trợ ngay.'
                )
        }
    } finally {
        isLoading.value = false
    }
}

defineExpose({
    resetForm,
    applyContextToForm,
})
</script>
