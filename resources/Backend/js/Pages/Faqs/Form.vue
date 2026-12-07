<template layout>
    <Form v-model="formData">
        <template #default="{ form }">
            <div class="card">
                <div class="card-header">{{ tt('models.setting.general_information') }}</div>
                <div class="card-body space-y-4">
                    <Field
                        v-model="form.title"
                        :field="{
                            type: 'text',
                            name: 'title',
                            label: 'Câu hỏi',
                            placeholder: 'Nhập câu hỏi thường gặp...',
                        }"
                    />
                    <Field
                        v-model="form.content"
                        :field="{
                            type: 'richtext',
                            name: 'content',
                            label: 'Câu trả lời',
                        }"
                    />
                </div>
            </div>
        </template>
        <template #aside="{ form }">
            <div class="card">
                <div class="card-body space-y-4">
                    <Field
                        v-model="form.status"
                        :field="{
                            type: 'radio_list',
                            name: 'status',
                            label: 'Trạng thái',
                            options: schema.columns.status.list,
                        }"
                    />
                    <Field
                        v-model="form.type"
                        :field="{
                            type: 'dropdown',
                            name: 'type',
                            label: 'Phạm vi hiển thị',
                            keyBy: 'id',
                            labelBy: 'label',
                            options: resolvedFaqTypes,
                        }"
                    />
                    <Field
                        v-model="form.position"
                        :field="{
                            type: 'number',
                            name: 'position',
                            label: 'Thứ tự hiển thị',
                            placeholder: 'VD: 1, 2, 3... (số nhỏ lên trước)',
                        }"
                    />
                    <Field
                        v-if="form.type === 'PRODUCT_FAQ'"
                        v-model="form.product_category_ids"
                        :field="{
                            type: 'select_multiple',
                            name: 'product_category_ids',
                            label: 'Danh mục sản phẩm áp dụng',
                            keyBy: 'id',
                            labelBy: 'title',
                            options: productCategories,
                            help: 'Chọn danh mục cha hoặc con. Sản phẩm thuộc danh mục đã chọn (hoặc danh mục con của nó) sẽ hiển thị FAQ này.',
                        }"
                    />
                </div>
            </div>
        </template>
    </Form>
</template>
<script>
const DEFAULT_FAQ_TYPES = [
    { id: 'FAQ', label: 'Trang Liên hệ & Quy trình' },
    { id: 'PRODUCT_FAQ', label: 'Trang Chi tiết sản phẩm (theo danh mục)' },
]

function normalizeCategoryIds(raw) {
    if (!Array.isArray(raw)) return []
    return raw
        .map((entry) => {
            if (entry && typeof entry === 'object') {
                return entry.id !== undefined && entry.id !== null ? String(entry.id) : null
            }
            return entry !== undefined && entry !== null && entry !== '' ? String(entry) : null
        })
        .filter(Boolean)
}

function buildFaqFormData(item = {}) {
    const safeItem = item && typeof item === 'object' ? item : {}
    return {
        ...safeItem,
        type: safeItem.type || 'FAQ',
        status: safeItem.status ?? 'ACTIVE',
        position: safeItem.position ?? 0,
        view_count: safeItem.view_count ?? 0,
        price: safeItem.price ?? 0,
        product_category_ids: normalizeCategoryIds(safeItem.product_category_ids),
    }
}

export default {
    props: {
        item: {
            type: Object,
            default: () => ({}),
        },
        schema: {
            type: Object,
            default: () => ({}),
        },
        productCategories: {
            type: Array,
            default: () => [],
        },
        faqTypes: {
            type: Array,
            default: () => [],
        },
    },
    data() {
        return {
            formData: buildFaqFormData(this.item),
        }
    },
    computed: {
        resolvedFaqTypes() {
            return Array.isArray(this.faqTypes) && this.faqTypes.length > 0
                ? this.faqTypes
                : DEFAULT_FAQ_TYPES
        },
    },
    watch: {
        item(newItem) {
            this.formData = buildFaqFormData(newItem)
        },
    },
}
</script>
