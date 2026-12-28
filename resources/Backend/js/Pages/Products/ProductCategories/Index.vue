<template>
    <div class="grid grid-cols-12 gap-3">
        <div class="col-span-5 p-3 bg-white rounded shadow">
            <Field
                v-if="categories && categories.length"
                :field="{
                    key: 'ProductCategory',
                    label: false,
                    type: 'tree',
                    maxLevel: 4,
                    expandDefaultLevel: 1,
                    keyBy: 'id',
                    labelBy: 'title',
                    childrenBy: 'nodes',
                    options: categories,
                    draggable: false,
                }"
            />
            <hr class="my-8" />
            <div>
                <Button class="btn-primary" label="Thêm danh mục gốc" size="sm" @click="initForm()" />
            </div>
        </div>
        <div class="col-span-7 py-3">
            <Form
                :form="form"
                :config="{
                    addGrid: false,
                    showActions: false,
                }"
                :rules="rules"
            >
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
                            v-model="form.parent_id"
                            :field="{
                                label: 'Menu cha',
                                type: 'dropdown',
                                options: parentCategories,
                                emptyLabel: '-- Danh mục gốc --',
                                labelBy: 'title',
                            }"
                        />
                        <Field
                            v-if="form.id"
                            v-model="form.id"
                            :disabled="true"
                            :field="{
                                label: 'ID',
                            }"
                        />
                        <Field
                            v-model="form.title"
                            :field="{
                                type: 'text',
                                name: 'title',
                                label: 'Tên danh mục',
                            }"
                        />
                        <Field
                            v-model="form.slug"
                            :field="{
                                type: 'text',
                                name: 'slug',
                                label: 'Slug đường dẫn',
                                placeholder: 'VD: xich-thang-cuon',
                            }"
                        />
                        <small v-if="form.id">
                            <span v-for="(item, locale) in form.url" :key="locale">
                                {{ locale }}: <a :href="item" target="_blank" class="link">{{ decodeURI(item) }}</a
                                ><br />
                            </span>
                        </small>
                        <Field
                            v-model="form.position"
                            :field="{
                                name: 'position',
                                label: 'Số thứ tự',
                                type: 'number',
                            }"
                        />
                        <Field
                            v-model="form.description"
                            :field="{
                                label: 'Mô tả',
                                type: 'richtext',
                            }"
                        />
                        <div class="card">
                            <div class="card-body">
                                <Field
                                    v-model="form.image"
                                    :field="{
                                        type: 'file_upload',
                                        name: 'image',
                                    }"
                                />
                                <Field
                                    v-model="form.image_mobile"
                                    :field="{
                                        type: 'file_upload',
                                        name: 'image_mobile',
                                    }"
                                />
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <Field
                            v-model="form.products"
                            :field="{
                                type: 'select_multiple',
                                name: 'products',
                                keyBy: 'id',
                                options: products,
                            }"
                        />
                    </div>
                </div>

                <!-- P1-4: Bảng thông số kỹ thuật, FAQ & Tài liệu PDF cho Danh mục -->
                <div class="card">
                    <div class="card-header font-bold text-slate-800">
                        Thông số kỹ thuật, FAQ &amp; Tài liệu PDF danh mục
                    </div>
                    <div class="card-body space-y-6">
                        <!-- Bảng thông số kỹ thuật danh mục -->
                        <div class="space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h4 class="text-sm font-semibold text-slate-800">
                                        Bảng thông số kỹ thuật danh mục (Specifications)
                                    </h4>
                                    <p class="text-xs text-slate-500">
                                        Hiển thị bảng thông số kỹ thuật tổng quan trên trang danh mục sản phẩm.
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    @click="addCategorySpecRow()"
                                    class="px-3 py-1.5 text-xs font-medium rounded bg-[#005EA4] hover:bg-[#004D86] text-white transition-colors"
                                >
                                    + Thêm thông số
                                </button>
                            </div>
                            <div v-if="Array.isArray(form.specifications) && form.specifications.length > 0" class="space-y-2">
                                <div
                                    v-for="(spec, sIdx) in form.specifications"
                                    :key="sIdx"
                                    class="grid grid-cols-1 md:grid-cols-12 gap-2 items-center bg-slate-50 p-2.5 rounded border border-slate-200"
                                >
                                    <div class="md:col-span-5">
                                        <input
                                            v-model="spec.label"
                                            type="text"
                                            class="w-full rounded border border-slate-300 px-3 py-1.5 text-sm bg-white focus:border-[#005EA4] focus:outline-none"
                                            placeholder="Tên thông số"
                                        />
                                    </div>
                                    <div class="md:col-span-6">
                                        <input
                                            v-model="spec.value"
                                            type="text"
                                            class="w-full rounded border border-slate-300 px-3 py-1.5 text-sm bg-white focus:border-[#005EA4] focus:outline-none"
                                            placeholder="Giá trị"
                                        />
                                    </div>
                                    <div class="md:col-span-1 flex justify-end">
                                        <button
                                            type="button"
                                            @click="removeCategorySpecRow(sIdx)"
                                            class="px-2.5 py-1.5 text-xs font-medium rounded text-red-600 hover:bg-red-50 border border-red-200"
                                        >
                                            Xóa
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- FAQ danh mục -->
                        <div class="pt-4 border-t border-slate-200 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h4 class="text-sm font-semibold text-slate-800">
                                        Câu hỏi thường gặp danh mục (FAQ)
                                    </h4>
                                    <p class="text-xs text-slate-500">
                                        Hiển thị FAQ chuyên sâu cho trang danh mục (hỗ trợ đa ngôn ngữ VI/EN).
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    @click="addCategoryFaqRow()"
                                    class="px-3 py-1.5 text-xs font-medium rounded bg-[#005EA4] hover:bg-[#004D86] text-white transition-colors"
                                >
                                    + Thêm FAQ
                                </button>
                            </div>
                            <div v-if="Array.isArray(form.faqs) && form.faqs.length > 0" class="space-y-2">
                                <div
                                    v-for="(faq, fIdx) in form.faqs"
                                    :key="fIdx"
                                    class="bg-slate-50 p-3 rounded border border-slate-200 space-y-2"
                                >
                                    <div class="flex items-center gap-2">
                                        <input
                                            v-model="faq.question"
                                            type="text"
                                            class="flex-1 rounded border border-slate-300 px-3 py-1.5 text-sm bg-white focus:border-[#005EA4] focus:outline-none"
                                            placeholder="Câu hỏi..."
                                        />
                                        <button
                                            type="button"
                                            @click="removeCategoryFaqRow(fIdx)"
                                            class="px-2.5 py-1.5 text-xs font-medium rounded text-red-600 hover:bg-red-50 border border-red-200 shrink-0"
                                        >
                                            Xóa
                                        </button>
                                    </div>
                                    <textarea
                                        v-model="faq.answer"
                                        rows="2"
                                        class="w-full rounded border border-slate-300 px-3 py-1.5 text-sm bg-white focus:border-[#005EA4] focus:outline-none"
                                        placeholder="Câu trả lời..."
                                    ></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Tài liệu PDF danh mục -->
                        <div class="pt-4 border-t border-slate-200 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h4 class="text-sm font-semibold text-slate-800">
                                        Tài liệu PDF / Catalogue danh mục
                                    </h4>
                                    <p class="text-xs text-slate-500">
                                        Tải lên hoặc chọn tệp PDF từ FileManager để hiển thị link tải trực tiếp trên trang danh mục.
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    @click="addCategoryDocumentRow()"
                                    class="px-3 py-1.5 text-xs font-medium rounded bg-[#005EA4] hover:bg-[#004D86] text-white transition-colors"
                                >
                                    + Thêm tệp PDF
                                </button>
                            </div>
                            <div v-if="Array.isArray(form.documents) && form.documents.length > 0" class="space-y-2">
                                <div
                                    v-for="(doc, dIdx) in form.documents"
                                    :key="dIdx"
                                    class="grid grid-cols-1 md:grid-cols-12 gap-2 items-center bg-slate-50 p-2.5 rounded border border-slate-200"
                                >
                                    <div class="md:col-span-5">
                                        <input
                                            v-model="doc.title"
                                            type="text"
                                            class="w-full rounded border border-slate-300 px-3 py-1.5 text-sm bg-white focus:border-[#005EA4] focus:outline-none"
                                            placeholder="Tên tài liệu PDF"
                                        />
                                    </div>
                                    <div class="md:col-span-5 flex items-center gap-1.5">
                                        <input
                                            v-model="doc.file_url"
                                            type="text"
                                            class="w-full rounded border border-slate-300 px-3 py-1.5 text-sm bg-white focus:border-[#005EA4] focus:outline-none"
                                            placeholder="/static/files/catalogue.pdf"
                                        />
                                        <button
                                            type="button"
                                            @click="openCategoryPdfManager(dIdx)"
                                            class="px-2.5 py-1.5 text-xs font-medium rounded border border-[#005EA4] text-[#005EA4] hover:bg-blue-50 whitespace-nowrap"
                                        >
                                            Chọn tệp
                                        </button>
                                    </div>
                                    <div class="md:col-span-2 flex justify-end gap-2">
                                        <a
                                            v-if="doc.file_url"
                                            :href="doc.file_url"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="px-2 py-1.5 text-xs text-blue-600 underline"
                                        >
                                            Xem
                                        </a>
                                        <button
                                            type="button"
                                            @click="removeCategoryDocumentRow(dIdx)"
                                            class="px-2.5 py-1.5 text-xs font-medium rounded text-red-600 hover:bg-red-50 border border-red-200"
                                        >
                                            Xóa
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <FileManager
                    v-if="showPdfManager"
                    v-model:show="showPdfManager"
                    :multiple="false"
                    @on-select="handleSelectCategoryPdf($event)"
                />

                <SeoFields :modelValue="form" @update:modelValue="form = $event" />

                <div class="flex mt-6">
                    <Button :label="tt('models.form.save')" class="btn-primary" @click="store()" />
                    <Button
                        v-if="form.id"
                        variant="link-danger"
                        label="Xóa"
                        class="ml-auto btn-danger-link"
                        @click="destroy()"
                    />
                </div>
            </Form>
        </div>
    </div>
</template>

<script>
import FileManager from '@Core/Components/FileManager.vue'

export default {
    components: {
        FileManager,
    },
    props: ['item', 'schema'],

    provide() {
        return {
            productCategoryContext: this,
        }
    },

    data() {
        return {
            form: {},
            categories: [],
            parentCategories: [],
            products: [],
            options: [],
            showPdfManager: false,
            activePdfRowIndex: null,
        }
    },

    watch: {
        item() {
            this.initForm()
        },
    },

    created() {
        this.getData()
        this.initForm()
    },

    mounted() {
        this.$bus.on('treeSelectedItemProductCategory', (item) => {
            this.selectedItem(item)
        })
    },

    beforeUnmount() {
        this.$bus.off('treeSelectedItemProductCategory')
    },

    methods: {
        getData() {
            const locale = this.getCurrentLocale()
            this.$axios
                .post(this.route(`admin.helper.model-data`, { locale }), {
                    model: 'App\\Models\\Product\\ProductCategory',
                    method: 'getRoot',
                })
                .then((res) => {
                    this.categories = res.data

                    if (this.route().params.id) {
                        const defaultItem = res.data.find((x) => x.id == this.route().params.id)
                        defaultItem && this.selectedItem(defaultItem)
                    }
                })
        },
        getProducts(categoryId) {
            const locale = this.getCurrentLocale()
            this.$axios
                .post(this.route(`admin.helper.model-data`, { locale, categoryId }), {
                    model: 'App\\Models\\Product\\Product',
                    method: 'getRootCategory',
                })
                .then((res) => {
                    this.products = res.data
                })
        },
        getOptions() {
            const locale = this.getCurrentLocale()
            this.$axios
                .post(this.route(`admin.helper.model-data`, { locale }), {
                    model: 'App\\Models\\Option\\Option',
                    method: 'getParentNodes',
                })
                .then((res) => {
                    this.options = res.data
                })
        },
        getParentCategories() {
            const locale = this.getCurrentLocale()
            this.$axios
                .post(this.route(`admin.helper.model-data`, { locale }), {
                    model: 'App\\Models\\Product\\ProductCategory',
                    method: 'getFlattenCategories',
                })
                .then((res) => {
                    this.parentCategories = res.data
                })
        },
        getDataInCategory(categoryId) {
            const locale = this.getCurrentLocale()
            this.$axios
                .post(this.route(`admin.helper.model-data`, { locale, id: categoryId }), {
                    model: 'App\\Models\\Product\\ProductCategory',
                    method: 'getDataDetail',
                })
                .then((res) => {
                    this.form.products = res.data.products ?? []
                    this.form.options = res.data.options ?? []
                })
        },
        store() {
            this.form.parent_id = this.form.parent_id == null ? 0 : this.form.parent_id
            this.$inertia.post(
                this.route(`admin.product-categories.store`, {
                    id: this.form?.id,
                }),
                this.form,
                { onSuccess: () => this.getData() }
            )
        },
        destroy() {
            if (confirm('Bạn chắc chắn muốn xoá đối tượng này?')) {
                const url = this.route(`admin.product-categories.destroy`, {
                    id: this.form.id,
                })
                this.$inertia.post(url, {}, { onSuccess: () => this.getData() })
            }
        },
        selectedItem(item) {
            this.form = {
                options: [],
                products: [],
                specifications: [],
                faqs: [],
                documents: [],
                ...this.form,
                ...item,
                specifications: Array.isArray(item?.specifications) ? item.specifications : [],
                faqs: Array.isArray(item?.faqs) ? item.faqs : [],
                documents: Array.isArray(item?.documents) ? item.documents : [],
                banner: this.form.banner ?? [],
                banner_mobile: this.form.banner_mobile ?? [],
            }

            if (this.form.id) {
                this.getProducts(this.form.id)
                this.getOptions()
                this.getDataInCategory(this.form.id)
                this.getParentCategories()
            } else {
                this.products = []
                this.options = []
                this.parentCategories = []
            }
        },
        initForm() {
            this.form = this.$inertia.form({
                options: [],
                products: [],
                specifications: [],
                faqs: [],
                documents: [],
                ...this.item,
            })
            this.form.status = this.form.status ?? 'ACTIVE'
            this.form.view_count = this.form.view_count ?? 0
            this.form.is_home = this.form.is_home ?? false
            this.form.is_hot = this.form.is_hot ?? false
            this.form.is_medicine = this.form.is_medicine ?? false
            this.form.is_featured = this.form.is_featured ?? false
            this.form.banner = this.form.banner ?? []
            this.form.banner_mobile = this.form.banner_mobile ?? []
            this.form.specifications = Array.isArray(this.form.specifications) ? this.form.specifications : []
            this.form.faqs = Array.isArray(this.form.faqs) ? this.form.faqs : []
            this.form.documents = Array.isArray(this.form.documents) ? this.form.documents : []
        },
        addCategorySpecRow() {
            if (!Array.isArray(this.form.specifications)) this.form.specifications = []
            this.form.specifications.push({ label: '', value: '' })
        },
        removeCategorySpecRow(index) {
            if (Array.isArray(this.form.specifications)) this.form.specifications.splice(index, 1)
        },
        addCategoryFaqRow() {
            if (!Array.isArray(this.form.faqs)) this.form.faqs = []
            this.form.faqs.push({ question: '', answer: '' })
        },
        removeCategoryFaqRow(index) {
            if (Array.isArray(this.form.faqs)) this.form.faqs.splice(index, 1)
        },
        addCategoryDocumentRow() {
            if (!Array.isArray(this.form.documents)) this.form.documents = []
            this.form.documents.push({ title: '', file_url: '' })
        },
        removeCategoryDocumentRow(index) {
            if (Array.isArray(this.form.documents)) this.form.documents.splice(index, 1)
        },
        openCategoryPdfManager(index) {
            this.activePdfRowIndex = index
            this.showPdfManager = true
        },
        handleSelectCategoryPdf(files) {
            if (!Array.isArray(files) || files.length === 0 || this.activePdfRowIndex === null) return
            const file = files[0]
            let rawUrl = file?.static_url || file?.path || ''
            if (!rawUrl) return
            try {
                if (rawUrl.startsWith('http://') || rawUrl.startsWith('https://')) {
                    const parsed = new URL(rawUrl)
                    if (parsed.pathname.includes('/static/')) {
                        rawUrl = '/' + parsed.pathname.replace(/^\/+/, '')
                    }
                }
            } catch (e) {}
            const target = this.form.documents?.[this.activePdfRowIndex]
            if (target) {
                target.file_url = rawUrl
                if (!target.title && file?.filename) {
                    target.title = file.filename
                }
            }
        },
    },
}
</script>
<style lang="scss">
.multiselect__tags {
    @apply max-w-[100%];
}
</style>
