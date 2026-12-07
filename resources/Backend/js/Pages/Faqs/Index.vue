<template layout>
    <Table
        :schema="schema"
        :columns="[
            'id',
            'title',
            {
                field: 'type',
                transform: (data) => getTypeLabel(data.type),
            },
            'position',
            'status',
            'updated_at',
        ]"
    >
        <template #filter="{ filters }">
            <div>
                <Field
                    class="w-[260px]"
                    v-model="selectedType"
                    @change="filters['type'] = selectedType"
                    :field="{
                        type: 'dropdown',
                        name: 'type',
                        label: false,
                        keyBy: 'id',
                        labelBy: 'label',
                        options: typeOptions,
                    }"
                />
            </div>
        </template>
    </Table>
</template>
<script>
const FAQ_TYPE_LABELS = {
    FAQ: 'Trang Liên hệ & Quy trình',
    PRODUCT_FAQ: 'Trang Chi tiết sản phẩm',
}

export default {
    props: ['schema'],
    data() {
        return {
            selectedType: 'ALL',
            typeOptions: [
                { id: 'ALL', label: 'Tất cả phạm vi FAQ' },
                { id: 'FAQ', label: FAQ_TYPE_LABELS.FAQ },
                { id: 'PRODUCT_FAQ', label: FAQ_TYPE_LABELS.PRODUCT_FAQ },
            ],
        }
    },
    methods: {
        getTypeLabel(type) {
            return FAQ_TYPE_LABELS[type] || type || '—'
        },
    },
}
</script>
