<template layout>
    <Form v-model="formData">
        <template #default="{ form }">
            <div class="card">
                <div class="card-header">{{ tt('models.setting.general_information') }}</div>
                <div class="card-body">
                    <Field
                        v-model="form.title"
                        :field="{
                            type: 'text',
                            name: 'title',
                            label: 'Tiêu đề',
                        }"
                    />
                    <small v-if="form.id">
                        <span v-for="(item, locale) in form.url" :key="locale">
                            {{ locale }}: <a :href="item" target="_blank" class="link">{{ decodeURI(item) }}</a
                            ><br />
                        </span>
                    </small>
                    <Field
                        v-model="form.description"
                        :field="{
                            type: 'textarea',
                            name: 'description',
                            label: 'Mô tả',
                        }"
                    />
                    <Field
                        v-model="form.content"
                        :field="{
                            type: 'richtext',
                            name: 'content',
                            label: 'Nội dung',
                        }"
                    />
                </div>
            </div>
            <!-- E-E-A-T Tác giả & Người duyệt bài (P2-3) -->
            <div class="card">
                <div class="card-header">Thông tin chuyên môn (E-E-A-T)</div>
                <div class="card-body space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <Field
                            v-model="form.author_name"
                            :field="{
                                type: 'text',
                                name: 'author_name',
                                label: 'Tác giả (Author)',
                                placeholder: 'VD: Kỹ sư Nguyễn Văn A - Thành Khang',
                            }"
                        />
                        <Field
                            v-model="form.reviewer_name"
                            :field="{
                                type: 'text',
                                name: 'reviewer_name',
                                label: 'Người duyệt chuyên môn (Reviewer)',
                                placeholder: 'VD: ThS. Trần Văn B - Trưởng phòng Kỹ thuật',
                            }"
                        />
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <Field
                            v-model="form.reviewer_title"
                            :field="{
                                type: 'text',
                                name: 'reviewer_title',
                                label: 'Chức danh người duyệt (tùy chọn)',
                                placeholder: 'VD: Kỹ sư trưởng cơ khí',
                            }"
                        />
                        <Field
                            v-model="form.content_updated_at"
                            :field="{
                                type: 'date',
                                name: 'content_updated_at',
                                label: 'Ngày cập nhật nội dung (để trống dùng ngày sửa gần nhất)',
                            }"
                        />
                    </div>
                </div>
            </div>
            <SeoFields :modelValue="form" @update:modelValue="form = $event" />
        </template>
        <template #aside="{ form }">
            <div class="card">
                <div class="card-body">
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
                        v-model="form.published_at"
                        :field="{
                            type: 'date',
                            name: 'published_at',
                            label: 'Ngày xuất bản',
                        }"
                    />
                    <Field
                        v-model="form.position"
                        :field="{
                            type: 'number',
                            name: 'position',
                            label: 'Vị trí',
                        }"
                    />
                    <Field
                        v-model="form.home_position"
                        :field="{
                            type: 'checkbox',
                            name: 'home_position',
                            label: 'Nổi bật',
                        }"
                    />
                    <Field
                        v-model="form.image"
                        :field="{
                            type: 'file_upload',
                            name: 'image',
                            multiple: false,
                        }"
                    />
                    <Field
                        v-model="form.banner"
                        :field="{
                            type: 'file_upload',
                            name: 'banner',
                            multiple: false,
                        }"
                    />
                    <Field
                        v-model="form.banner_mobile"
                        :field="{
                            type: 'file_upload',
                            name: 'banner_mobile',
                            multiple: false,
                        }"
                    />
                </div>
            </div>
            <div class="card">
                <div class="card-body">
                    <Field
                        v-model="form.categories"
                        :field="{
                            type: 'select_multiple',
                            name: 'categories',
                            labelBy: 'title',
                            source: {
                                model: 'App\\Models\\Post\\PostCategory',
                                method: 'getPosts',
                                only: ['id', 'title'],
                            },
                        }"
                    />
                    <Field
                        v-model="form.related_posts"
                        :field="{
                            type: 'select_multiple',
                            name: 'related_posts',
                            labelBy: 'title',
                            source: {
                                model: 'App\\Models\\Post\\Post',
                                method: 'getPosts',
                                only: ['id', 'title'],
                            },
                        }"
                    />
                    <Field
                        v-model="form.products"
                        :field="{
                            type: 'select_multiple',
                            name: 'products',
                            label: 'Sản phẩm liên quan',
                            labelBy: 'title',
                            source: {
                                model: 'App\\Models\\Product\\Product',
                                method: 'getProducts',
                                only: ['id', 'title'],
                            },
                        }"
                    />
                </div>
            </div>
        </template>
    </Form>
</template>
<script>
export default {
    props: ['item', 'schema'],
    data() {
        return {
            formData: {
                ...this.item,
                type: 'POST',
                status: this.item.status ?? 'ACTIVE',
                view_count: this.item.view_count ?? 0,
            },
        }
    },
    watch: {
        item() {
            this.formData = {
                type: 'POST',
                status: this.item.status ?? 'ACTIVE',
                ...this.item,
            }
        },
    },
}
</script>
