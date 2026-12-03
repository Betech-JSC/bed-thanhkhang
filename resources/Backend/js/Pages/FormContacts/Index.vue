<template layout>
    <Table
        :schema="schema"
        :columns="[
            'id',
            {
                field: 'lead_type',
                label: 'Loại yêu cầu',
                transform: (data) => {
                    const d = data.data || data.data_contact || {}
                    if (d['Loại yêu cầu']) return d['Loại yêu cầu']
                    if (d.lead_type_label) return d.lead_type_label
                    if (d.lead_type === 'consultation') return 'Tư vấn chọn sản phẩm'
                    if (d.lead_type === 'quote') return 'Yêu cầu báo giá'
                    return 'Liên hệ chung'
                },
            },
            {
                field: 'name',
                label: 'Họ và tên',
                transform: (data) => {
                    const d = data.data || data.data_contact || {}
                    return d['Họ và tên'] || d['Họ tên'] || d.name || d.full_name || '-'
                },
            },
            {
                field: 'phone',
                label: 'Số điện thoại',
                transform: (data) => {
                    const d = data.data || data.data_contact || {}
                    return d['Số điện thoại'] || d['Số ĐT'] || d.phone || d.telephone || '-'
                },
            },
            {
                field: 'email',
                label: 'Email',
                transform: (data) => {
                    const d = data.data || data.data_contact || {}
                    return d['Email'] || d.email || data.data_contact?.email || '-'
                },
            },
            {
                field: 'application',
                label: 'Ứng dụng / Dịch vụ',
                transform: (data) => {
                    const d = data.data || data.data_contact || {}
                    const app = d['Ứng dụng'] || d.application
                    if (app) return app
                    const s = d['Dịch vụ quan tâm'] || d['Dịch vụ'] || d.service || d.service_title || d.Service
                    if (typeof s === 'object' && s !== null) {
                        return s.title || s.name || '-'
                    }
                    return s || '-'
                },
            },
            {
                field: 'product_code',
                label: 'Mã sản phẩm',
                transform: (data) => {
                    const d = data.data || data.data_contact || {}
                    return d['Mã sản phẩm'] || d.product_code || d['Sản phẩm'] || d.product_title || '-'
                },
            },
            'status',
            'created_at',
        ]"
        :config="{
            canCreate: false,
        }"
    />
</template>
<script>
export default {
    props: ['schema'],
}
</script>
