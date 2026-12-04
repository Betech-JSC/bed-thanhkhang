<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition-opacity duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
            @after-leave="onModalAfterLeave"
        >
            <div
                v-if="isOpen"
                class="quote-modal-backdrop fixed inset-0 z-[9999] flex items-center justify-center bg-black/65 px-4 md:px-8 py-4 lg:py-6 overflow-hidden overscroll-none"
                role="dialog"
                aria-modal="true"
                aria-labelledby="quote-popup-title"
                @click.self="handleClose"
            >
                <div
                    class="w-full max-w-full lg:max-w-quote-popup my-auto flex flex-col items-center gap-4 lg:gap-5"
                    @click.self="handleClose"
                >
                    <div
                        class="max-h-[calc(100dvh-32px)] lg:max-h-[calc(100dvh-112px)] flex flex-col overflow-hidden relative w-full bg-dark rounded-cta shadow-2xl"
                    >
                        <!-- Mobile Close Row (Dedicated non-scrolling top bar above scrollable body, Figma 1329:52835) -->
                        <div class="lg:hidden shrink-0 flex items-center justify-end px-3 pt-2.5 pb-1 bg-dark z-20">
                            <button
                                type="button"
                                class="w-11 h-11 rounded-btn text-white/90 hover:text-white hover:bg-white/10 inline-flex items-center justify-center focus:outline-none focus:ring-2 focus:ring-white/80 transition-colors cursor-pointer"
                                :aria-label="translate('Đóng')"
                                @click="handleClose"
                            >
                                <svg
                                    class="w-5 h-5"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.75"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    aria-hidden="true"
                                >
                                    <line x1="18" y1="6" x2="6" y2="18" />
                                    <line x1="6" y1="6" x2="18" y2="18" />
                                </svg>
                            </button>
                        </div>

                        <!-- Decorative Chain Mask: Top-Right (Exact Figma 1264:49743) -->
                        <div
                            class="quote-chain-wrap quote-chain-wrap--top-right pointer-events-none select-none"
                            aria-hidden="true"
                        >
                            <div class="quote-chain-rot quote-chain-rot--top-right">
                                <div class="quote-chain-img quote-chain-img--top-right">
                                    <img
                                        src="/assets/figma/quote-popup/chain-texture.webp"
                                        alt=""
                                        class="w-full h-full object-cover max-w-none"
                                        decoding="async"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Decorative Chain Mask: Bottom-Left (Exact Figma 1264:49746) -->
                        <div
                            class="quote-chain-wrap quote-chain-wrap--bottom-left pointer-events-none select-none"
                            aria-hidden="true"
                        >
                            <div class="quote-chain-rot quote-chain-rot--bottom-left">
                                <div class="quote-chain-img quote-chain-img--bottom-left">
                                    <img
                                        src="/assets/figma/quote-popup/chain-texture.webp"
                                        alt=""
                                        class="w-full h-full object-cover max-w-none"
                                        decoding="async"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Scrollable Body Container (Mobile & Low-Height Viewports) / Flex Row (Desktop) -->
                        <div
                            class="relative z-10 flex-1 min-h-0 overflow-y-auto overscroll-contain pt-1 px-5 pb-5 sm:pt-1 sm:px-6 sm:pb-6 lg:p-8 flex flex-col lg:flex-row gap-4 md:gap-6 items-stretch lg:items-start"
                        >
                            <!-- Left Column: Brand Value Proposition & 4 Assurances -->
                            <div class="relative z-10 min-w-0 flex flex-col lg:justify-start lg:pt-4 gap-5 md:gap-6 lg:gap-7 lg:w-[372px] lg:h-auto shrink-0">
                                <div class="flex flex-col gap-3">
                            <h2
                                id="quote-popup-title"
                                class="text-h2-mobile md:text-pc-h5 font-bold leading-[1.4] text-surface uppercase break-words"
                            >
                                {{ displayTitle }}
                            </h2>
                            <p class="text-body-sm font-medium leading-[1.6] text-ink-muted">
                                {{ displaySubtitle }}
                            </p>
                        </div>

                        <ul class="flex flex-col gap-3 md:gap-4">
                            <li
                                v-for="(item, index) in assuranceItems"
                                :key="index"
                                class="flex items-center gap-3 min-w-0"
                            >
                                <span
                                    class="w-8 h-8 rounded-btn bg-surface-100 flex items-center justify-center shrink-0"
                                >
                                    <img
                                        :src="item.icon"
                                        alt=""
                                        class="w-5 h-5 object-contain"
                                        aria-hidden="true"
                                        loading="lazy"
                                        decoding="async"
                                    />
                                </span>
                                <span class="text-body-sm font-bold leading-[1.6] text-surface-100">
                                    {{ translate(item.label) }}
                                </span>
                            </li>
                        </ul>
                    </div>

                    <!-- Right Column: Interactive Quote Form -->
                    <div
                        class="relative z-10 min-w-0 max-w-full flex-1 bg-surface-200 rounded-btn p-5 sm:p-6 lg:p-8 lg:min-h-[636px] flex flex-col justify-between gap-4 md:gap-5"
                    >
                        <!-- Success View -->
                        <div
                            v-if="isSubmitted"
                            class="flex flex-col flex-1 items-center justify-center text-center py-8 sm:py-12 gap-4"
                        >
                            <div
                                class="w-14 h-14 rounded-full bg-primary/10 flex items-center justify-center"
                            >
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
                                    <path d="M6.25 10L8.75 12.5L13.75 7.5M18.3333 10C18.3333 14.6024 14.6024 18.3333 10 18.3333C5.39763 18.3333 1.66667 14.6024 1.66667 10C1.66667 5.39763 5.39763 1.66667 10 1.66667C14.6024 1.66667 18.3333 5.39763 18.3333 10Z" />
                                </svg>
                            </div>
                            <h3 class="text-h3-mobile md:text-h3 font-bold text-ink-heading">
                                {{
                                    activeTab === 'consultation'
                                        ? translate('Gửi yêu cầu tư vấn thành công')
                                        : translate('Gửi yêu cầu báo giá thành công')
                                }}
                            </h3>
                            <p class="text-body-sm text-ink-body max-w-md leading-[1.6]">
                                {{ translate('Cảm ơn quý khách đã liên hệ Thành Khang. Đội ngũ kỹ thuật và kinh doanh của chúng tôi sẽ phản hồi báo giá trong thời gian sớm nhất.') }}
                            </p>
                            <button
                                type="button"
                                class="mt-2 bg-primary hover:bg-primary-hover active:bg-primary-active text-surface font-semibold text-body-sm leading-[1.25] min-h-[44px] px-6 py-2.5 rounded-cta transition-colors cursor-pointer"
                                @click="handleClose"
                            >
                                {{ translate('Đóng cửa sổ') }}
                            </button>
                        </div>

                        <!-- Form View -->
                        <form id="quote-popup-form" v-else class="flex flex-col flex-1 gap-3.5 md:gap-4" novalidate @submit.prevent="handleSubmit">
                            <!-- 2-Tab Selector: Yêu cầu báo giá | Tư vấn chọn sản phẩm -->
                            <div
                                role="tablist"
                                :aria-label="translate('Chọn loại yêu cầu')"
                                class="grid grid-cols-2 gap-1 p-1 rounded-btn bg-surface-100 border border-surface-300"
                            >
                                <button
                                    id="quote-tab-quote"
                                    type="button"
                                    role="tab"
                                    data-testid="quote-tab-quote"
                                    :aria-selected="activeTab === 'quote'"
                                    aria-controls="quote-popup-tabpanel"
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
                                    {{ translate('Yêu cầu báo giá') }}
                                </button>
                                <button
                                    id="quote-tab-consultation"
                                    type="button"
                                    role="tab"
                                    data-testid="quote-tab-consultation"
                                    :aria-selected="activeTab === 'consultation'"
                                    aria-controls="quote-popup-tabpanel"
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
                                    {{ translate('Tư vấn chọn sản phẩm') }}
                                </button>
                            </div>

                            <div
                                id="quote-popup-tabpanel"
                                role="tabpanel"
                                :aria-labelledby="activeTab === 'consultation' ? 'quote-tab-consultation' : 'quote-tab-quote'"
                                class="flex flex-col gap-3"
                            >
                                <!-- Tab 2 PDP Autofilled Product Bar (visible when opened from product page or product_code present) -->
                                <div
                                    v-if="activeTab === 'consultation' && showConsultationProductField"
                                    class="flex flex-col gap-1"
                                >
                                    <div class="flex items-center justify-between gap-2">
                                        <label
                                            for="quote-popup-consultation-product"
                                            class="text-body-sm font-medium text-field-label"
                                        >
                                            {{ translate('Sản phẩm đang xem') }}
                                        </label>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-cta bg-primary-50 border border-primary-200 text-body-xs font-semibold text-primary leading-tight">
                                            {{ translate('Tự động điền') }}
                                        </span>
                                    </div>
                                    <input
                                        id="quote-popup-consultation-product"
                                        v-model.trim="form.product_code"
                                        type="text"
                                        data-testid="quote-consultation-product-input"
                                        :placeholder="translate('VD: TK-C2040 / Tên sản phẩm')"
                                        class="w-full text-base bg-primary-50/70 border border-primary-200 rounded-btn shadow-xs px-3 py-2 text-ink-heading font-medium placeholder:text-field-placeholder focus:outline-none focus:bg-surface-white focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors"
                                    />
                                </div>

                                <!-- Row 1: Full Name & Company -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div class="flex flex-col gap-1">
                                        <label
                                            for="quote-popup-name"
                                            class="text-body-sm font-medium text-field-label"
                                        >
                                            {{ translate('Họ và tên') }}<span class="text-field-required">*</span>
                                        </label>
                                        <input
                                            id="quote-popup-name"
                                            v-model.trim="form.name"
                                            type="text"
                                            autocomplete="name"
                                            required
                                            :placeholder="translate('Nguyễn Văn A')"
                                            :aria-invalid="Boolean(errors.name)"
                                            class="w-full text-base bg-surface-white border border-field-border rounded-btn shadow-xs px-3 py-2 text-ink-dark placeholder:text-field-placeholder focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors"
                                            :class="{ 'border-error focus:border-error focus:ring-error/20': errors.name }"
                                            @input="clearError('name')"
                                        />
                                        <p v-if="errors.name" class="text-body-xs text-error">
                                            {{ errors.name }}
                                        </p>
                                    </div>

                                    <div class="flex flex-col gap-1">
                                        <label
                                            for="quote-popup-company"
                                            class="text-body-sm font-medium text-field-label"
                                        >
                                            {{ translate('Tên công ty/ Đơn vị') }}
                                        </label>
                                        <input
                                            id="quote-popup-company"
                                            v-model.trim="form.company"
                                            type="text"
                                            autocomplete="organization"
                                            :placeholder="translate('Công ty TNHH ABC')"
                                            class="w-full text-base bg-surface-white border border-field-border rounded-btn shadow-xs px-3 py-2 text-ink-dark placeholder:text-field-placeholder focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors"
                                        />
                                    </div>
                                </div>

                                <!-- Row 2: Email & Phone -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div class="flex flex-col gap-1">
                                        <label
                                            for="quote-popup-email"
                                            class="text-body-sm font-medium text-field-label"
                                        >
                                            {{ translate('Email') }}<span class="text-field-required">*</span>
                                        </label>
                                        <input
                                            id="quote-popup-email"
                                            v-model.trim="form.email"
                                            type="email"
                                            autocomplete="email"
                                            required
                                            :placeholder="translate('ten@congty.com')"
                                            :aria-invalid="Boolean(errors.email)"
                                            class="w-full text-base bg-surface-white border border-field-border rounded-btn shadow-xs px-3 py-2 text-ink-dark placeholder:text-field-placeholder focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors"
                                            :class="{ 'border-error focus:border-error focus:ring-error/20': errors.email }"
                                            @input="clearError('email')"
                                        />
                                        <p v-if="errors.email" class="text-body-xs text-error">
                                            {{ errors.email }}
                                        </p>
                                    </div>

                                    <div class="flex flex-col gap-1">
                                        <label
                                            for="quote-popup-phone"
                                            class="text-body-sm font-medium text-field-label"
                                        >
                                            {{ translate('Số điện thoại') }}<span class="text-field-required">*</span>
                                        </label>
                                        <input
                                            id="quote-popup-phone"
                                            v-model.trim="form.phone"
                                            type="tel"
                                            autocomplete="tel"
                                            required
                                            :placeholder="translate('0901 234 567')"
                                            :aria-invalid="Boolean(errors.phone)"
                                            class="w-full text-base bg-surface-white border border-field-border rounded-btn shadow-xs px-3 py-2 text-ink-dark placeholder:text-field-placeholder focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors"
                                            :class="{ 'border-error focus:border-error focus:ring-error/20': errors.phone }"
                                            @input="clearError('phone')"
                                        />
                                        <p v-if="errors.phone" class="text-body-xs text-error">
                                            {{ errors.phone }}
                                        </p>
                                    </div>
                                </div>

                                <!-- Row 3 (Tab 1 - Quote): Application Dropdown & Product Code -->
                                <template v-if="activeTab === 'quote'">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div class="flex flex-col gap-1">
                                            <label
                                                for="quote-popup-application"
                                                class="text-body-sm font-medium text-field-label"
                                            >
                                                {{ translate('Ứng dụng') }}
                                            </label>
                                            <select
                                                id="quote-popup-application"
                                                v-model="form.application"
                                                data-testid="quote-application-select"
                                                class="w-full text-base bg-surface-white border border-field-border rounded-btn shadow-xs px-3 py-2 text-ink-dark focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors"
                                                :class="{ 'text-field-placeholder': !form.application }"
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

                                        <div class="flex flex-col gap-1">
                                            <label
                                                for="quote-popup-product-code"
                                                class="text-body-sm font-medium text-field-label"
                                            >
                                                {{ translate('Mã sản phẩm') }}
                                            </label>
                                            <input
                                                id="quote-popup-product-code"
                                                v-model.trim="form.product_code"
                                                type="text"
                                                data-testid="quote-product-code-input"
                                                :placeholder="translate('VD: TK-C2040 / Tên sản phẩm')"
                                                class="w-full text-base bg-surface-white border border-field-border rounded-btn shadow-xs px-3 py-2 text-ink-dark placeholder:text-field-placeholder focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors"
                                            />
                                        </div>
                                    </div>

                                    <!-- Row 4 (Tab 1 - Quote): Estimated Quantity & Desired Delivery Time -->
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div class="flex flex-col gap-1">
                                            <label
                                                for="quote-popup-quantity"
                                                class="text-body-sm font-medium text-field-label"
                                            >
                                                {{ translate('Số lượng dự kiến') }}
                                            </label>
                                            <input
                                                id="quote-popup-quantity"
                                                v-model.trim="form.quantity"
                                                type="text"
                                                data-testid="quote-quantity-input"
                                                :placeholder="translate('VD: 50 mét, 10 bộ...')"
                                                class="w-full text-base bg-surface-white border border-field-border rounded-btn shadow-xs px-3 py-2 text-ink-dark placeholder:text-field-placeholder focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors"
                                            />
                                        </div>

                                        <div class="flex flex-col gap-1">
                                            <label
                                                for="quote-popup-delivery-time"
                                                class="text-body-sm font-medium text-field-label"
                                            >
                                                {{ translate('Thời gian giao hàng mong muốn') }}
                                            </label>
                                            <input
                                                id="quote-popup-delivery-time"
                                                v-model.trim="form.delivery_time"
                                                type="text"
                                                data-testid="quote-delivery-time-input"
                                                :placeholder="translate('VD: Trong 7 ngày')"
                                                class="w-full text-base bg-surface-white border border-field-border rounded-btn shadow-xs px-3 py-2 text-ink-dark placeholder:text-field-placeholder focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors"
                                            />
                                        </div>
                                    </div>
                                </template>

                                <!-- Row 3 (Tab 2 - Consultation): Application Dropdown & Desired Delivery Time -->
                                <div v-else class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div class="flex flex-col gap-1">
                                        <label
                                            for="quote-popup-application-consultation"
                                            class="text-body-sm font-medium text-field-label"
                                        >
                                            {{ translate('Ứng dụng') }}
                                        </label>
                                        <select
                                            id="quote-popup-application-consultation"
                                            v-model="form.application"
                                            data-testid="quote-application-select"
                                            class="w-full text-base bg-surface-white border border-field-border rounded-btn shadow-xs px-3 py-2 text-ink-dark focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors"
                                            :class="{ 'text-field-placeholder': !form.application }"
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

                                    <div class="flex flex-col gap-1">
                                        <label
                                            for="quote-popup-delivery-time-consultation"
                                            class="text-body-sm font-medium text-field-label"
                                        >
                                            {{ translate('Thời gian giao hàng mong muốn') }}
                                        </label>
                                        <input
                                            id="quote-popup-delivery-time-consultation"
                                            v-model.trim="form.delivery_time"
                                            type="text"
                                            data-testid="quote-delivery-time-input"
                                            :placeholder="translate('VD: Trong 7 ngày')"
                                            class="w-full text-base bg-surface-white border border-field-border rounded-btn shadow-xs px-3 py-2 text-ink-dark placeholder:text-field-placeholder focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors"
                                        />
                                    </div>
                                </div>

                                <!-- Message / Note -->
                                <div class="flex flex-col gap-1">
                                    <label
                                        for="quote-popup-note"
                                        class="text-body-sm font-medium text-field-label"
                                    >
                                        {{ translate('Lời nhắn') }}
                                    </label>
                                    <textarea
                                        id="quote-popup-note"
                                        v-model="form.note"
                                        :placeholder="
                                            activeTab === 'consultation'
                                                ? translate('Nhập mô tả nhu cầu, điều kiện vận hành hoặc thông số thiết bị cần tư vấn...')
                                                : translate('Nhập nội dung bạn cần báo giá (sản phẩm, số lượng, thời gian cần hàng...)')
                                        "
                                        class="w-full min-h-[84px] lg:min-h-[92px] resize-none text-base bg-surface-white border border-field-border rounded-btn shadow-xs px-3 py-2 text-ink-dark placeholder:text-field-placeholder focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors"
                                    ></textarea>
                                </div>

                                <!-- Attachments / Drawings -->
                                <QuoteAttachmentInput
                                    id="quote-popup-attachments"
                                    v-model="form.files"
                                    :action-text="translate('Tải lên hình ảnh/bản vẽ thiết bị')"
                                    :error="errors.images"
                                    :disabled="isLoading"
                                    variant="modal"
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

                            <!-- Submit CTA (Desktop In-Form) -->
                            <button
                                type="submit"
                                :disabled="isLoading"
                                data-testid="quote-popup-submit"
                                class="hidden lg:flex lg:mt-auto w-full min-h-[46px] bg-primary hover:bg-primary-hover active:bg-primary-active disabled:opacity-60 disabled:cursor-not-allowed text-surface font-sans font-semibold text-body-sm md:text-body-md leading-[1.25] px-6 py-2.5 rounded-cta transition-colors items-center justify-center gap-2 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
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
                        </div>

                        <!-- Sticky Mobile Footer CTA Bar -->
                        <div
                            v-if="!isSubmitted"
                            class="lg:hidden relative z-20 shrink-0 bg-surface-200 px-5 sm:px-6 py-3.5 shadow-[0_-4px_12px_rgba(0,0,0,0.12)]"
                        >
                            <button
                                type="submit"
                                form="quote-popup-form"
                                :disabled="isLoading"
                                data-testid="quote-popup-submit-mobile"
                                class="w-full min-h-[46px] bg-primary hover:bg-primary-hover active:bg-primary-active disabled:opacity-60 disabled:cursor-not-allowed text-surface font-sans font-semibold text-body-sm leading-[1.25] px-6 py-2.5 rounded-cta transition-colors flex items-center justify-center gap-2 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                            >
                                <span
                                    v-if="isLoading"
                                    class="inline-block w-4 h-4 border-2 border-surface/30 border-t-surface rounded-full animate-spin"
                                    aria-hidden="true"
                                ></span>
                                <span>{{ submitButtonLabel }}</span>
                            </button>
                        </div>
                    </div>

                    <!-- Close Button (Centered Below Modal - Desktop Only) -->
                    <button
                        type="button"
                        class="hidden lg:flex w-11 h-11 rounded-full border border-white/90 bg-dark/90 hover:bg-dark active:bg-primary shadow-lg text-white items-center justify-center focus:outline-none focus:ring-2 focus:ring-white/80 transition-colors shrink-0"
                        :aria-label="translate('Đóng')"
                        @click="handleClose"
                    >
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="18" y1="6" x2="6" y2="18" />
                            <line x1="6" y1="6" x2="18" y2="18" />
                        </svg>
                    </button>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<script setup>
import { computed, getCurrentInstance, nextTick, onBeforeUnmount, reactive, ref, watch } from 'vue'
import { usePage } from '@inertiajs/inertia-vue3'
import { useQuoteModal } from '@/composables/useQuoteModal'
import { validatePhoneNumber } from '@/lib/validator'
import QuoteAttachmentInput from '@/Components/QuoteAttachmentInput.vue'

const props = defineProps({
    quoteContent: {
        type: Object,
        default: null,
    },
})

const instance = getCurrentInstance()
const page = usePage()

const translate = (text) => {
    const globalTt = instance?.appContext?.config?.globalProperties?.tt
    if (typeof globalTt === 'function') {
        return globalTt.call(instance.proxy, text)
    }
    const proxyTt = instance?.proxy?.tt
    if (typeof proxyTt === 'function') {
        return proxyTt.call(instance.proxy, text)
    }
    return text
}

const pageProps = computed(() => {
    const raw = page?.props
    if (!raw) return {}
    return raw.value !== undefined ? raw.value || {} : raw
})

const currentLocale = computed(() => {
    const locale = pageProps.value?.locale
    if (typeof locale === 'string') return locale
    return locale?.current || 'vi'
})

const siteConfig = computed(() => ({
    ...(pageProps.value?.global || {}),
    ...(pageProps.value?.configs || {}),
}))

const getLocalizedConfig = (key) => {
    const cfg = siteConfig.value
    if (currentLocale.value === 'en') {
        return cfg[`${key}_en`] || cfg[key] || null
    }
    return cfg[key] || null
}

const DEFAULT_ASSURANCE_ITEMS = [
    {
        icon: '/assets/figma/quote-popup/icon-check-circle.svg',
        label: 'Tư vấn chọn đúng mã & quy cách vật tư',
    },
    {
        icon: '/assets/figma/quote-popup/icon-truck.svg',
        label: 'Giao hàng tận chân công trình',
    },
    {
        icon: '/assets/figma/quote-popup/icon-file-check.svg',
        label: 'Đầy đủ CO/CQ, hóa đơn VAT',
    },
    {
        icon: '/assets/figma/quote-popup/icon-coins-hand.svg',
        label: 'Cam kết bảo hành chính hãng',
    },
]

const displayTitle = computed(() => {
    return (
        props.quoteContent?.title ||
        getLocalizedConfig('quote_popup_title') ||
        translate('Báo giá & tư vấn chọn vật tư')
    )
})

const displaySubtitle = computed(() => {
    return (
        props.quoteContent?.subtitle ||
        getLocalizedConfig('quote_popup_subtitle') ||
        translate('Để lại thông tin để nhận báo giá và tư vấn lựa chọn tay vịn Semperit, xích thang cuốn, xích công nghiệp, quạt công nghiệp chính hãng.')
    )
})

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

const normalizeAssurances = (rawList) => {
    if (!Array.isArray(rawList) || rawList.length === 0) return null
    const normalized = rawList
        .map((item, idx) => {
            const fallback = DEFAULT_ASSURANCE_ITEMS[idx % DEFAULT_ASSURANCE_ITEMS.length]
            if (typeof item === 'string') {
                const label = item.trim()
                return label ? { icon: fallback.icon, label } : null
            }
            if (item && typeof item === 'object') {
                const label = String(item.label || item.title || item.text || '').trim()
                if (!label) return null
                return {
                    icon: item.icon || fallback.icon,
                    label,
                }
            }
            return null
        })
        .filter(Boolean)
    return normalized.length > 0 ? normalized : null
}

const assuranceItems = computed(() => {
    const fromProp = normalizeAssurances(props.quoteContent?.assurances)
    if (fromProp) return fromProp

    const rawConfigAssurances = getLocalizedConfig('quote_popup_assurances')
    const parsedConfigAssurances =
        typeof rawConfigAssurances === 'string'
            ? (() => {
                  try {
                      return JSON.parse(rawConfigAssurances)
                  } catch (e) {
                      return null
                  }
              })()
            : rawConfigAssurances
    const fromConfig = normalizeAssurances(parsedConfigAssurances)
    if (fromConfig) return fromConfig

    return DEFAULT_ASSURANCE_ITEMS
})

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
    return '/contacts'
}

const { isOpen, initialContext, openCount, closeQuoteModal } = useQuoteModal()

const activeTab = ref('quote')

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

const showConsultationProductField = computed(() => {
    const ctx = initialContext.value
    return Boolean(
        (form.product_code && form.product_code.trim() !== '') ||
            (ctx?.product && String(ctx.product).trim() !== '') ||
            (ctx?.sku && String(ctx.sku).trim() !== '')
    )
})

const submitButtonLabel = computed(() => {
    if (isLoading.value) return translate('Đang gửi yêu cầu...')
    return activeTab.value === 'consultation'
        ? translate('Gửi yêu cầu tư vấn')
        : translate('Gửi yêu cầu báo giá')
})

const selectTab = (tab) => {
    activeTab.value = tab === 'consultation' ? 'consultation' : 'quote'
    if (serverError.value) {
        serverError.value = ''
    }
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

const applyContextToForm = () => {
    const ctx = initialContext.value || {}
    activeTab.value = ctx.tab === 'consultation' ? 'consultation' : 'quote'
    form.product_code = buildPrefilledProductCode(ctx)
    form.application = resolveMatchingApplication(ctx)
}

const clearError = (field) => {
    if (errors[field]) {
        errors[field] = ''
    }
    if (serverError.value) {
        serverError.value = ''
    }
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
                .querySelector('[aria-invalid="true"]')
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
        form_source: initialContext.value?.source || 'quote_popup_modal',
        lead_type: leadType,
        product_context: initialContext.value,
    }

    const payload = {
        type: 'CONTACT_FORM',
        lead_type: leadType,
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
                    ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : xsrfToken ? { 'X-XSRF-TOKEN': xsrfToken } : {}),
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
                translate('Không thể gửi yêu cầu lúc này. Vui lòng thử lại sau hoặc gọi hotline để được hỗ trợ ngay.')
        }
    } finally {
        isLoading.value = false
    }
}

const handleClose = () => {
    closeQuoteModal()
}

const handleKeydown = (event) => {
    if (event.key === 'Escape' && isOpen.value) {
        handleClose()
    }
}

let previousBodyPaddingRight = ''
let isScrollLocked = false

const syncBodyScrollLock = (locked) => {
    if (typeof document === 'undefined' || typeof window === 'undefined') return
    const shouldLock = Boolean(locked)
    if (shouldLock === isScrollLocked) return

    if (shouldLock) {
        const scrollbarWidth = Math.max(0, window.innerWidth - document.documentElement.clientWidth)
        previousBodyPaddingRight = document.body.style.paddingRight
        if (scrollbarWidth > 0) {
            document.body.style.paddingRight = `${scrollbarWidth}px`
        }
        document.documentElement.classList.add('overflow-hidden')
        document.body.classList.add('overflow-hidden')
        isScrollLocked = true
    } else {
        document.documentElement.classList.remove('overflow-hidden')
        document.body.classList.remove('overflow-hidden')
        document.body.style.paddingRight = previousBodyPaddingRight
        previousBodyPaddingRight = ''
        isScrollLocked = false
    }
}

const onModalAfterLeave = () => {
    if (!isOpen.value) {
        syncBodyScrollLock(false)
    }
}

watch([isOpen, openCount], ([open]) => {
    if (open) {
        syncBodyScrollLock(true)
        if (isSubmitted.value) {
            resetForm()
        }
        applyContextToForm()
        if (typeof window !== 'undefined') {
            window.addEventListener('keydown', handleKeydown)
        }
    } else if (typeof window !== 'undefined') {
        window.removeEventListener('keydown', handleKeydown)
    }
})

onBeforeUnmount(() => {
    syncBodyScrollLock(false)
    if (typeof window !== 'undefined') {
        window.removeEventListener('keydown', handleKeydown)
    }
})
</script>

<style scoped>
.quote-modal-backdrop {
    will-change: opacity;
    contain: layout style;
}

.quote-chain-wrap {
    position: absolute;
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 0;
    opacity: 1;
    contain: layout paint;
    transform: translateZ(0);
}

.quote-chain-rot {
    flex: none;
}

.quote-chain-img {
    position: relative;
    mask-image: url('/assets/figma/quote-popup/chain-mask.svg');
    -webkit-mask-image: url('/assets/figma/quote-popup/chain-mask.svg');
    mask-repeat: no-repeat;
    -webkit-mask-repeat: no-repeat;
}

/* Desktop (>=1024px): Exact Figma 1264:49742 geometry & full opacity (hidden on <1024px per Figma 1329:52835) */
@media (min-width: 1024px) {
    .quote-chain-wrap {
        display: flex;
        opacity: 1;
    }

    .quote-chain-wrap--top-right {
        width: 676.876px;
        height: 403.822px;
        right: -373.876px;
        left: auto;
        top: -168px;
    }
    .quote-chain-rot--top-right {
        transform: rotate(161.81deg);
    }
    .quote-chain-img--top-right {
        width: 642.146px;
        height: 214.049px;
        mask-position: -284.999px 121px;
        -webkit-mask-position: -284.999px 121px;
        mask-size: 1062px 253px;
        -webkit-mask-size: 1062px 253px;
    }

    .quote-chain-wrap--bottom-left {
        width: 841.165px;
        height: 503.795px;
        left: 24px;
        top: auto;
        bottom: -150px;
    }
    .quote-chain-rot--bottom-left {
        transform: rotate(161.64deg);
    }
    .quote-chain-img--bottom-left {
        width: 798px;
        height: 266px;
        mask-position: -259.644px 81.216px;
        -webkit-mask-position: -259.644px 81.216px;
        mask-size: 1083.714px 370.818px;
        -webkit-mask-size: 1083.714px 370.818px;
    }
}
</style>
