<template>
    <div class="flex flex-col gap-1.5">
        <div class="flex items-baseline justify-between gap-2">
            <label :for="id" :class="labelClass">
                {{ resolvedLabel }}
                <span class="font-normal text-ink-muted">({{ translate('không bắt buộc') }})</span>
            </label>
            <span
                v-if="modelValue.length > 0"
                class="text-[12px] font-medium text-ink-muted shrink-0"
            >
                {{ modelValue.length }}/{{ maxFiles }}
            </span>
        </div>

        <input
            :id="id"
            ref="inputRef"
            type="file"
            multiple
            :accept="acceptAttr"
            :disabled="disabled || isLimitReached"
            class="sr-only"
            @change="onFileChange"
        />

        <div
            role="button"
            :tabindex="disabled || isLimitReached ? -1 : 0"
            :aria-disabled="disabled || isLimitReached"
            :aria-invalid="Boolean(displayError)"
            :aria-describedby="displayError ? `${id}-error` : `${id}-hint`"
            class="w-full bg-surface-white border border-dashed rounded-btn shadow-xs px-3 transition-colors flex items-center gap-3 select-none focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
            :class="[variant === 'modal' ? 'py-2' : 'py-3', dropzoneClasses]"
            @click="triggerFilePicker"
            @keydown.enter.prevent="triggerFilePicker"
            @keydown.space.prevent="triggerFilePicker"
            @dragenter.prevent="onDragEnter"
            @dragover.prevent="onDragOver"
            @dragleave.prevent="onDragLeave"
            @drop.prevent="onDrop"
        >
            <span
                class="w-9 h-9 rounded-[6px] bg-surface-100 border border-field-border/70 flex items-center justify-center text-ink-secondary shrink-0"
                aria-hidden="true"
            >
                <svg
                    class="w-5 h-5"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.75"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                >
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                    <polyline points="17 8 12 3 7 8" />
                    <line x1="12" y1="3" x2="12" y2="15" />
                </svg>
            </span>

            <div class="min-w-0 flex-1">
                <p class="text-body-sm font-medium text-ink-dark leading-snug">
                    {{
                        isLimitReached
                            ? translate('Đã đạt giới hạn tệp đính kèm')
                            : resolvedActionText
                    }}
                </p>
                <p :id="`${id}-hint`" class="text-[12px] text-ink-muted leading-snug mt-0.5">
                    {{ helperText }}
                </p>
            </div>
        </div>

        <!-- Selected files list -->
        <ul v-if="modelValue.length > 0" class="mt-1 space-y-1.5">
            <li
                v-for="(file, index) in modelValue"
                :key="fileKey(file, index)"
                class="flex items-center gap-2.5 bg-surface-white border border-field-border rounded-[6px] px-2.5 py-1.5 shadow-xs"
            >
                <img
                    v-if="isImageFile(file) && getPreviewUrl(file)"
                    :src="getPreviewUrl(file)"
                    :alt="file.name"
                    class="w-9 h-9 rounded object-cover border border-field-border shrink-0"
                />
                <span
                    v-else
                    class="w-9 h-9 rounded bg-surface-100 border border-field-border flex items-center justify-center text-[10px] font-semibold uppercase text-ink-secondary shrink-0"
                    aria-hidden="true"
                >
                    {{ getExtension(file.name) || 'FILE' }}
                </span>

                <div class="min-w-0 flex-1">
                    <p class="truncate text-body-xs font-medium text-ink-dark leading-tight" :title="file.name">
                        {{ file.name }}
                    </p>
                    <p class="text-[11px] text-ink-muted leading-tight mt-0.5">
                        {{ formatSize(file.size) }}
                    </p>
                </div>

                <button
                    type="button"
                    :disabled="disabled"
                    :aria-label="`${translate('Xóa tệp')} ${file.name}`"
                    class="w-7 h-7 rounded inline-flex items-center justify-center text-ink-muted hover:text-error hover:bg-error/10 disabled:opacity-40 disabled:cursor-not-allowed transition-colors shrink-0 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
                    @click.stop="removeFile(index)"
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
            </li>
        </ul>

        <p
            v-if="displayError"
            :id="`${id}-error`"
            role="alert"
            :class="errorClass"
        >
            {{ displayError }}
        </p>
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { useTranslate } from '@/composables/useTranslate.js'

const ACCEPTED_EXTENSIONS = [
    'jpg',
    'jpeg',
    'png',
    'webp',
    'gif',
    'pdf',
    'doc',
    'docx',
    'xls',
    'xlsx',
    'dwg',
    'dxf',
    'step',
    'stp',
    'zip',
]
const ACCEPTED_SET = new Set(ACCEPTED_EXTENSIONS)
const IMAGE_EXTENSIONS = new Set(['jpg', 'jpeg', 'png', 'webp', 'gif'])

const props = defineProps({
    modelValue: {
        type: Array,
        default: () => [],
    },
    error: {
        type: String,
        default: '',
    },
    disabled: {
        type: Boolean,
        default: false,
    },
    id: {
        type: String,
        default: 'quote-attachments',
    },
    maxFiles: {
        type: Number,
        default: 5,
    },
    maxSizeMb: {
        type: Number,
        default: 10,
    },
    variant: {
        type: String,
        default: 'modal',
    },
    label: {
        type: String,
        default: '',
    },
    actionText: {
        type: String,
        default: '',
    },
})

const emit = defineEmits(['update:modelValue', 'clear-error'])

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

const resolvedLabel = computed(
    () => props.label || getLocalizedConfig('rfq_file_label') || translate('Tệp đính kèm / Bản vẽ')
)
const resolvedActionText = computed(
    () => props.actionText || translate('Chọn tệp hoặc kéo thả vào đây')
)

const inputRef = ref(null)
const isDragging = ref(false)
const clientError = ref('')
const previewMap = ref(new Map())

const acceptAttr = computed(() => ACCEPTED_EXTENSIONS.map((ext) => `.${ext}`).join(','))
const isLimitReached = computed(() => (props.modelValue?.length || 0) >= props.maxFiles)
const displayError = computed(() => clientError.value || props.error || '')

const helperText = computed(() => {
    const customHint = getLocalizedConfig('rfq_file_hint')
    if (customHint) return customHint
    const base = translate('JPG, PNG, PDF, DOC, XLS, DWG, STEP, ZIP · Tối đa 5 tệp, 10MB/tệp')
    if (props.maxFiles === 5 && props.maxSizeMb === 10) {
        return base
    }
    return base
        .replace(/\b5\b/, String(props.maxFiles))
        .replace(/\b10MB\b/, `${props.maxSizeMb}MB`)
})

const labelClass = computed(() => {
    if (props.variant === 'home') {
        return 'block text-[14px] font-medium leading-[1.6] text-[#424242]'
    }
    return 'text-body-sm font-medium text-field-label'
})

const errorClass = computed(() => {
    if (props.variant === 'home') {
        return 'text-[13px] font-medium text-[#B42318]'
    }
    return 'text-body-xs text-error'
})

const dropzoneClasses = computed(() => {
    if (props.disabled || isLimitReached.value) {
        return 'border-field-border opacity-70 cursor-not-allowed'
    }
    if (isDragging.value) {
        return 'border-primary bg-primary/5 cursor-pointer'
    }
    if (displayError.value) {
        return 'border-error hover:border-error cursor-pointer'
    }
    return 'border-field-border hover:border-primary hover:bg-primary/5 cursor-pointer'
})

function getExtension(filename) {
    if (!filename || typeof filename !== 'string') return ''
    const parts = filename.split('.')
    if (parts.length < 2) return ''
    return parts[parts.length - 1].toLowerCase()
}

function isImageFile(file) {
    if (!file) return false
    if (typeof file.type === 'string' && file.type.startsWith('image/')) {
        return true
    }
    return IMAGE_EXTENSIONS.has(getExtension(file.name))
}

function fileKey(file, index) {
    return `${file?.name || 'file'}-${file?.size || 0}-${file?.lastModified || index}`
}

function formatSize(bytes) {
    const size = Number(bytes) || 0
    if (size < 1024) return `${size} B`
    if (size < 1024 * 1024) return `${(size / 1024).toFixed(1)} KB`
    return `${(size / (1024 * 1024)).toFixed(2)} MB`
}

function getPreviewUrl(file) {
    return previewMap.value.get(file) || ''
}

function syncPreviewUrls(files) {
    if (typeof URL === 'undefined' || typeof URL.createObjectURL !== 'function') return
    const currentFiles = Array.isArray(files) ? files : []
    const currentSet = new Set(currentFiles)
    const nextMap = new Map(previewMap.value)

    for (const [file, url] of nextMap.entries()) {
        if (!currentSet.has(file)) {
            URL.revokeObjectURL(url)
            nextMap.delete(file)
        }
    }

    for (const file of currentFiles) {
        if (isImageFile(file) && !nextMap.has(file)) {
            try {
                nextMap.set(file, URL.createObjectURL(file))
            } catch (e) {
                // Ignore preview creation failures
            }
        }
    }

    previewMap.value = nextMap
}

watch(
    () => props.modelValue,
    (files) => {
        syncPreviewUrls(files)
        if (!files || files.length === 0) {
            clientError.value = ''
        }
    },
    { immediate: true }
)

onBeforeUnmount(() => {
    if (typeof URL !== 'undefined' && typeof URL.revokeObjectURL === 'function') {
        for (const url of previewMap.value.values()) {
            URL.revokeObjectURL(url)
        }
    }
    previewMap.value.clear()
})

function triggerFilePicker() {
    if (props.disabled || isLimitReached.value) return
    inputRef.value?.click()
}

function onDragEnter() {
    if (props.disabled || isLimitReached.value) return
    isDragging.value = true
}

function onDragOver() {
    if (props.disabled || isLimitReached.value) return
    isDragging.value = true
}

function onDragLeave(event) {
    if (!event.currentTarget.contains(event.relatedTarget)) {
        isDragging.value = false
    }
}

function onDrop(event) {
    isDragging.value = false
    if (props.disabled || isLimitReached.value) return
    const droppedFiles = event.dataTransfer?.files
    if (droppedFiles?.length) {
        addFiles(droppedFiles)
    }
}

function onFileChange(event) {
    const selectedFiles = event.target?.files
    if (selectedFiles?.length) {
        addFiles(selectedFiles)
    }
    if (inputRef.value) {
        inputRef.value.value = ''
    }
}

function addFiles(fileList) {
    clientError.value = ''
    emit('clear-error')

    const maxBytes = props.maxSizeMb * 1024 * 1024
    const nextFiles = Array.isArray(props.modelValue) ? [...props.modelValue] : []
    let validationMessage = ''

    for (const file of Array.from(fileList)) {
        const ext = getExtension(file.name)
        if (!ACCEPTED_SET.has(ext)) {
            validationMessage = translate(
                'Định dạng tệp không được hỗ trợ. Vui lòng chọn JPG, PNG, PDF, DOC, XLS, DWG, STEP hoặc ZIP.'
            )
            continue
        }

        if (file.size > maxBytes) {
            const msg = translate('Tệp vượt quá dung lượng cho phép (tối đa 10MB/tệp).')
            validationMessage =
                props.maxSizeMb === 10 ? msg : msg.replace(/\b10MB\b/, `${props.maxSizeMb}MB`)
            continue
        }

        const isDuplicate = nextFiles.some(
            (existing) =>
                existing.name === file.name &&
                existing.size === file.size &&
                existing.lastModified === file.lastModified
        )
        if (isDuplicate) {
            continue
        }

        if (nextFiles.length >= props.maxFiles) {
            const msg = translate('Chỉ có thể đính kèm tối đa 5 tệp.')
            validationMessage =
                props.maxFiles === 5 ? msg : msg.replace(/\b5\b/, String(props.maxFiles))
            break
        }

        nextFiles.push(file)
    }

    if (validationMessage) {
        clientError.value = validationMessage
    }

    if (nextFiles.length !== (props.modelValue?.length || 0)) {
        emit('update:modelValue', nextFiles)
    }
}

function removeFile(index) {
    if (props.disabled) return
    clientError.value = ''
    emit('clear-error')
    const nextFiles = (props.modelValue || []).filter((_, i) => i !== index)
    emit('update:modelValue', nextFiles)
}
</script>
