<template layout>
    <Head :title="tt('models.titles.setting')" />
    <WrapSetting>
        <Form v-model="formData" :config="{ canDestroy: false, reverse: true, addGrid: false, resource: 'settings' }">
            <template #default="{ form }">
                <div class="card">
                    <div class="card-body">
                        <Field
                            v-model="form.general_logo"
                            :field="{
                                type: 'file_upload',
                                label: 'Logo thương hiệu',
                                name: 'general_logo',
                            }"
                        />
                        <Field
                            v-model="form.general_business_name"
                            :field="{
                                name: 'general_business_name',
                            }"
                        />
                        <Field
                            v-model="form.general_business_name_en"
                            :field="{
                                label: 'Tên doanh nghiệp (EN)',
                                name: 'general_business_name_en',
                                placeholder: 'Để trống tự động lấy Tiếng Việt',
                            }"
                        />
                        <Field
                            v-model="form.general_site_name"
                            :field="{
                                name: 'general_site_name',
                            }"
                        />
                        <Field
                            v-model="form.general_site_name_en"
                            :field="{
                                label: 'Tên website (EN)',
                                name: 'general_site_name_en',
                                placeholder: 'Để trống tự động lấy Tiếng Việt',
                            }"
                        />
                        <Field
                            v-model="form.general_description"
                            :field="{
                                type: 'textarea',
                                label: 'Mô tả ngắn doanh nghiệp (Footer & SEO)',
                                name: 'general_description',
                                rows: 3,
                            }"
                        />
                        <Field
                            v-model="form.general_description_en"
                            :field="{
                                type: 'textarea',
                                label: 'Mô tả ngắn doanh nghiệp (EN)',
                                name: 'general_description_en',
                                rows: 3,
                                placeholder: 'Để trống tự động lấy Tiếng Việt',
                            }"
                        />
                        <Field
                            v-model="form.general_email"
                            :field="{
                                label: 'Email',
                                name: 'general_email',
                            }"
                        />
                        <Field
                            v-model="form.general_tax_code"
                            :field="{
                                name: 'general_tax_code',
                                label: 'Mã số thuế doanh nghiệp',
                                placeholder: 'VD: 0107621881',
                            }"
                        />
                        <Field
                            v-model="form.general_address"
                            :field="{
                                label: 'Địa chỉ',
                                name: 'general_address',
                            }"
                        />
                        <Field
                            v-model="form.general_address_en"
                            :field="{
                                label: 'Địa chỉ (EN)',
                                name: 'general_address_en',
                                placeholder: 'Để trống tự động lấy Tiếng Việt',
                            }"
                        />
                        <Field
                            v-model="form.showroom_address"
                            :field="{
                                label: 'Địa chỉ Showroom / Văn phòng giao dịch',
                                name: 'showroom_address',
                            }"
                        />
                        <Field
                            v-model="form.showroom_address_en"
                            :field="{
                                label: 'Địa chỉ Showroom / Văn phòng giao dịch (EN)',
                                name: 'showroom_address_en',
                                placeholder: 'Để trống tự động lấy Tiếng Việt',
                            }"
                        />
                        <Field
                            v-model="form.general_phone"
                            :field="{
                                label: 'Phone',
                                name: 'general_phone',
                            }"
                        />
                        <Field
                            v-model="form.general_zalo"
                            :field="{
                                label: 'Số / Link Zalo tư vấn kỹ thuật',
                                name: 'general_zalo',
                                placeholder: 'VD: https://zalo.me/42371340851284318',
                            }"
                        />
                        <Field
                            v-model="form.general_working_hours"
                            :field="{
                                label: 'Giờ làm việc',
                                name: 'general_working_hours',
                                placeholder: 'VD: Thứ 2 - Thứ 7: 08:00 - 17:30',
                            }"
                        />
                        <Field
                            v-model="form.general_working_hours_en"
                            :field="{
                                label: 'Giờ làm việc (EN)',
                                name: 'general_working_hours_en',
                                placeholder: 'VD: Mon - Sat: 08:00 - 17:30',
                            }"
                        />
                        <Field
                            v-model="form.general_facebook"
                            :field="{
                                label: 'Link Fanpage Facebook',
                                name: 'general_facebook',
                                placeholder: 'https://www.facebook.com/...',
                            }"
                        />
                        <Field
                            v-model="form.general_linkedin"
                            :field="{
                                label: 'Link LinkedIn',
                                name: 'general_linkedin',
                                placeholder: 'https://www.linkedin.com/company/...',
                            }"
                        />
                        <Field
                            v-model="form.general_tiktok"
                            :field="{
                                label: 'Link Kênh TikTok',
                                name: 'general_tiktok',
                                placeholder: 'https://tiktok.com/@...',
                            }"
                        />
                        <Field
                            v-model="form.map_iframe"
                            :field="{
                                type: 'textarea',
                                label: 'Google Maps Embed URL / Iframe',
                                name: 'map_iframe',
                                rows: 3,
                                placeholder: 'Dán URL embed hoặc nguyên thẻ <iframe src=...> Google Maps',
                            }"
                        />
                        <Field
                            v-model="form.notification_popup_mode"
                            :field="{
                                type: 'dropdown',
                                label: 'Chế độ Popup thông báo góc màn hình',
                                name: 'notification_popup_mode',
                                options: [
                                    { id: 'fake', label: 'Chỉ thông báo ảo (Dùng Message Pool)' },
                                    { id: 'real', label: 'Chỉ thông báo thật (Lượt tải tài nguyên từ hệ thống)' },
                                    { id: 'hybrid', label: 'Kết hợp cả thật và ảo (Ưu tiên dữ liệu thật)' },
                                ],
                                placeholder: 'Chọn chế độ hiển thị',
                            }"
                        />
                        <Field
                            v-show="form.notification_popup_mode !== 'fake'"
                            v-model="form.notification_popup_name_style"
                            :field="{
                                type: 'dropdown',
                                label: 'Định dạng tên người dùng trên Popup thật',
                                name: 'notification_popup_name_style',
                                options: [
                                    { id: 'masked', label: 'Viết tắt bảo mật (VD: Bảo N*** vừa tải về...)' },
                                    { id: 'anonymous', label: 'Ẩn danh chung (VD: Ai đó vừa tải về...)' },
                                    { id: 'full', label: 'Tên đầy đủ (VD: Nguyễn Văn Bảo vừa tải về...)' },
                                ],
                                placeholder: 'Chọn định dạng tên',
                            }"
                        />
                        <Field
                            v-model="form.messagePool"
                            :field="{
                                type: 'textarea',
                                label: 'Message Pool (Dữ liệu thông báo ảo)',
                                name: 'messagePool',
                                rows: 8,
                                help: 'Các câu thông báo ngăn cách bởi dấu phẩy, dùng khi ở chế độ Ảo hoặc Kết hợp.',
                            }"
                        />
                    </div>
                </div>

                <!-- Trang chủ — Phần Giới thiệu (Home About Section) -->
                <div class="card">
                    <div class="card-header font-bold text-slate-800">
                        Trang chủ — Phần Giới thiệu (Về chúng tôi)
                    </div>
                    <div class="card-body">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.home_about_eyebrow"
                                :field="{
                                    label: 'Nhãn trên tiêu đề (VI)',
                                    name: 'home_about_eyebrow',
                                }"
                            />
                            <Field
                                v-model="form.home_about_eyebrow_en"
                                :field="{
                                    label: 'Nhãn trên tiêu đề (EN)',
                                    name: 'home_about_eyebrow_en',
                                    placeholder: 'Để trống tự động lấy Tiếng Việt',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.home_about_lead_highlight"
                                :field="{
                                    label: 'Tiêu đề nổi bật (VI)',
                                    name: 'home_about_lead_highlight',
                                }"
                            />
                            <Field
                                v-model="form.home_about_lead_highlight_en"
                                :field="{
                                    label: 'Tiêu đề nổi bật (EN)',
                                    name: 'home_about_lead_highlight_en',
                                    placeholder: 'Để trống tự động lấy Tiếng Việt',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.home_about_lead_rest"
                                :field="{
                                    type: 'textarea',
                                    rows: 2,
                                    label: 'Phần tiếp theo tiêu đề (VI)',
                                    name: 'home_about_lead_rest',
                                }"
                            />
                            <Field
                                v-model="form.home_about_lead_rest_en"
                                :field="{
                                    type: 'textarea',
                                    rows: 2,
                                    label: 'Phần tiếp theo tiêu đề (EN)',
                                    name: 'home_about_lead_rest_en',
                                    placeholder: 'Để trống tự động lấy Tiếng Việt',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.home_about_paragraph_1"
                                :field="{
                                    type: 'textarea',
                                    rows: 4,
                                    label: 'Đoạn mô tả 1 (VI)',
                                    name: 'home_about_paragraph_1',
                                }"
                            />
                            <Field
                                v-model="form.home_about_paragraph_1_en"
                                :field="{
                                    type: 'textarea',
                                    rows: 4,
                                    label: 'Đoạn mô tả 1 (EN)',
                                    name: 'home_about_paragraph_1_en',
                                    placeholder: 'Để trống tự động lấy Tiếng Việt',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.home_about_paragraph_2"
                                :field="{
                                    type: 'textarea',
                                    rows: 4,
                                    label: 'Đoạn mô tả 2 (VI)',
                                    name: 'home_about_paragraph_2',
                                }"
                            />
                            <Field
                                v-model="form.home_about_paragraph_2_en"
                                :field="{
                                    type: 'textarea',
                                    rows: 4,
                                    label: 'Đoạn mô tả 2 (EN)',
                                    name: 'home_about_paragraph_2_en',
                                    placeholder: 'Để trống tự động lấy Tiếng Việt',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.home_about_commitment_quote"
                                :field="{
                                    label: 'Câu trích dẫn cam kết (VI)',
                                    name: 'home_about_commitment_quote',
                                }"
                            />
                            <Field
                                v-model="form.home_about_commitment_quote_en"
                                :field="{
                                    label: 'Câu trích dẫn cam kết (EN)',
                                    name: 'home_about_commitment_quote_en',
                                    placeholder: 'Để trống tự động lấy Tiếng Việt',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.home_about_commitment_sub"
                                :field="{
                                    label: 'Mô tả phụ cam kết (VI)',
                                    name: 'home_about_commitment_sub',
                                }"
                            />
                            <Field
                                v-model="form.home_about_commitment_sub_en"
                                :field="{
                                    label: 'Mô tả phụ cam kết (EN)',
                                    name: 'home_about_commitment_sub_en',
                                    placeholder: 'Để trống tự động lấy Tiếng Việt',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.home_about_cta_text"
                                :field="{
                                    label: 'Nút CTA — Tiêu đề (VI)',
                                    name: 'home_about_cta_text',
                                }"
                            />
                            <Field
                                v-model="form.home_about_cta_text_en"
                                :field="{
                                    label: 'Nút CTA — Tiêu đề (EN)',
                                    name: 'home_about_cta_text_en',
                                    placeholder: 'Để trống tự động lấy Tiếng Việt',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.home_about_cta_link"
                                :field="{
                                    label: 'Nút CTA — Đường dẫn (VI)',
                                    name: 'home_about_cta_link',
                                    placeholder: 'VD: /gioi-thieu',
                                }"
                            />
                            <Field
                                v-model="form.home_about_cta_link_en"
                                :field="{
                                    label: 'Nút CTA — Đường dẫn (EN)',
                                    name: 'home_about_cta_link_en',
                                    placeholder: 'VD: /en/about-us',
                                }"
                            />
                        </div>
                    </div>
                </div>

                <!-- Trang chủ — Phần Liên hệ / Báo giá (Home Contact Section) -->
                <div class="card">
                    <div class="card-header font-bold text-slate-800">
                        Trang chủ — Phần Liên hệ &amp; Yêu cầu báo giá
                    </div>
                    <div class="card-body">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.home_contact_title"
                                :field="{
                                    label: 'Tiêu đề khối Liên hệ (VI)',
                                    name: 'home_contact_title',
                                }"
                            />
                            <Field
                                v-model="form.home_contact_title_en"
                                :field="{
                                    label: 'Tiêu đề khối Liên hệ (EN)',
                                    name: 'home_contact_title_en',
                                    placeholder: 'Để trống tự động lấy Tiếng Việt',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.home_contact_description"
                                :field="{
                                    type: 'textarea',
                                    rows: 3,
                                    label: 'Mô tả khối Liên hệ (VI)',
                                    name: 'home_contact_description',
                                }"
                            />
                            <Field
                                v-model="form.home_contact_description_en"
                                :field="{
                                    type: 'textarea',
                                    rows: 3,
                                    label: 'Mô tả khối Liên hệ (EN)',
                                    name: 'home_contact_description_en',
                                    placeholder: 'Để trống tự động lấy Tiếng Việt',
                                }"
                            />
                        </div>
                    </div>
                </div>

                <!-- Trang Giới thiệu — Câu chuyện Thành Khang (About Story Section) -->
                <div class="card">
                    <div class="card-header font-bold text-slate-800">
                        Trang Giới thiệu — Câu chuyện Thành Khang (Section 2)
                    </div>
                    <div class="card-body">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.about_story_eyebrow"
                                :field="{
                                    label: 'Nhãn trên tiêu đề (VI)',
                                    name: 'about_story_eyebrow',
                                }"
                            />
                            <Field
                                v-model="form.about_story_eyebrow_en"
                                :field="{
                                    label: 'Nhãn trên tiêu đề (EN)',
                                    name: 'about_story_eyebrow_en',
                                    placeholder: 'Để trống tự động lấy Tiếng Việt',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.about_story_heading"
                                :field="{
                                    type: 'textarea',
                                    rows: 2,
                                    label: 'Tiêu đề câu chuyện (VI)',
                                    name: 'about_story_heading',
                                }"
                            />
                            <Field
                                v-model="form.about_story_heading_en"
                                :field="{
                                    type: 'textarea',
                                    rows: 2,
                                    label: 'Tiêu đề câu chuyện (EN)',
                                    name: 'about_story_heading_en',
                                    placeholder: 'Để trống tự động lấy Tiếng Việt',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.about_story_paragraph_1"
                                :field="{
                                    type: 'textarea',
                                    rows: 3,
                                    label: 'Đoạn mô tả 1 (VI)',
                                    name: 'about_story_paragraph_1',
                                }"
                            />
                            <Field
                                v-model="form.about_story_paragraph_1_en"
                                :field="{
                                    type: 'textarea',
                                    rows: 3,
                                    label: 'Đoạn mô tả 1 (EN)',
                                    name: 'about_story_paragraph_1_en',
                                    placeholder: 'Để trống tự động lấy Tiếng Việt',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.about_story_paragraph_2"
                                :field="{
                                    type: 'textarea',
                                    rows: 3,
                                    label: 'Đoạn mô tả 2 (VI)',
                                    name: 'about_story_paragraph_2',
                                }"
                            />
                            <Field
                                v-model="form.about_story_paragraph_2_en"
                                :field="{
                                    type: 'textarea',
                                    rows: 3,
                                    label: 'Đoạn mô tả 2 (EN)',
                                    name: 'about_story_paragraph_2_en',
                                    placeholder: 'Để trống tự động lấy Tiếng Việt',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.about_story_paragraph_3"
                                :field="{
                                    type: 'textarea',
                                    rows: 3,
                                    label: 'Đoạn mô tả 3 (VI)',
                                    name: 'about_story_paragraph_3',
                                }"
                            />
                            <Field
                                v-model="form.about_story_paragraph_3_en"
                                :field="{
                                    type: 'textarea',
                                    rows: 3,
                                    label: 'Đoạn mô tả 3 (EN)',
                                    name: 'about_story_paragraph_3_en',
                                    placeholder: 'Để trống tự động lấy Tiếng Việt',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.about_story_commitment"
                                :field="{
                                    label: 'Câu cam kết nhấn mạnh (VI)',
                                    name: 'about_story_commitment',
                                }"
                            />
                            <Field
                                v-model="form.about_story_commitment_en"
                                :field="{
                                    label: 'Câu cam kết nhấn mạnh (EN)',
                                    name: 'about_story_commitment_en',
                                    placeholder: 'Để trống tự động lấy Tiếng Việt',
                                }"
                            />
                        </div>
                    </div>
                </div>

                <!-- Trang Giới thiệu — Đồng hành cùng khách hàng (About Companion Section) -->
                <div class="card">
                    <div class="card-header font-bold text-slate-800">
                        Trang Giới thiệu — Đồng hành cùng khách hàng (Section 5)
                    </div>
                    <div class="card-body">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.about_companion_eyebrow"
                                :field="{
                                    label: 'Nhãn trên tiêu đề (VI)',
                                    name: 'about_companion_eyebrow',
                                }"
                            />
                            <Field
                                v-model="form.about_companion_eyebrow_en"
                                :field="{
                                    label: 'Nhãn trên tiêu đề (EN)',
                                    name: 'about_companion_eyebrow_en',
                                    placeholder: 'Để trống tự động lấy Tiếng Việt',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.about_companion_heading"
                                :field="{
                                    label: 'Tiêu đề khối Đồng hành (VI)',
                                    name: 'about_companion_heading',
                                }"
                            />
                            <Field
                                v-model="form.about_companion_heading_en"
                                :field="{
                                    label: 'Tiêu đề khối Đồng hành (EN)',
                                    name: 'about_companion_heading_en',
                                    placeholder: 'Để trống tự động lấy Tiếng Việt',
                                }"
                            />
                        </div>
                    </div>
                </div>

                <!-- Trang Chi tiết Sản phẩm — Thông số mặc định (PDP Defaults) -->
                <div class="card">
                    <div class="card-header font-bold text-slate-800">
                        Trang Chi tiết Sản phẩm — Thông số mặc định (PDP Defaults)
                    </div>
                    <div class="card-body">
                        <p class="text-xs text-slate-500 mb-4">
                            Giá trị mặc định cho hộp 6 thông số nhanh trên Trang Chi tiết Sản phẩm. Nếu từng sản phẩm có nhập riêng trong mục PDP Metadata thì hệ thống sẽ ưu tiên giá trị của sản phẩm đó.
                        </p>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.product_detail_brand"
                                :field="{
                                    label: 'Thương hiệu mặc định (VI)',
                                    name: 'product_detail_brand',
                                    placeholder: 'VD: Hàng nhập khẩu chính hãng',
                                }"
                            />
                            <Field
                                v-model="form.product_detail_brand_en"
                                :field="{
                                    label: 'Thương hiệu mặc định (EN)',
                                    name: 'product_detail_brand_en',
                                    placeholder: 'VD: Genuine Imported Products (để trống lấy Tiếng Việt)',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.product_detail_origin"
                                :field="{
                                    label: 'Xuất xứ mặc định (VI)',
                                    name: 'product_detail_origin',
                                    placeholder: 'VD: Nhập khẩu chính hãng',
                                }"
                            />
                            <Field
                                v-model="form.product_detail_origin_en"
                                :field="{
                                    label: 'Xuất xứ mặc định (EN)',
                                    name: 'product_detail_origin_en',
                                    placeholder: 'VD: Genuine Imported (để trống lấy Tiếng Việt)',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.product_detail_warranty"
                                :field="{
                                    label: 'Bảo hành mặc định (VI)',
                                    name: 'product_detail_warranty',
                                    placeholder: 'VD: 12 tháng',
                                }"
                            />
                            <Field
                                v-model="form.product_detail_warranty_en"
                                :field="{
                                    label: 'Bảo hành mặc định (EN)',
                                    name: 'product_detail_warranty_en',
                                    placeholder: 'VD: 12 months (để trống lấy Tiếng Việt)',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.product_detail_condition"
                                :field="{
                                    label: 'Tình trạng mặc định (VI)',
                                    name: 'product_detail_condition',
                                    placeholder: 'VD: Full box',
                                }"
                            />
                            <Field
                                v-model="form.product_detail_condition_en"
                                :field="{
                                    label: 'Tình trạng mặc định (EN)',
                                    name: 'product_detail_condition_en',
                                    placeholder: 'VD: Full box (để trống lấy Tiếng Việt)',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.product_detail_stock_status"
                                :field="{
                                    label: 'Trạng thái kho mặc định (VI)',
                                    name: 'product_detail_stock_status',
                                    placeholder: 'VD: Còn hàng',
                                }"
                            />
                            <Field
                                v-model="form.product_detail_stock_status_en"
                                :field="{
                                    label: 'Trạng thái kho mặc định (EN)',
                                    name: 'product_detail_stock_status_en',
                                    placeholder: 'VD: In stock (để trống lấy Tiếng Việt)',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.product_detail_support"
                                :field="{
                                    label: 'Hỗ trợ kỹ thuật mặc định (VI)',
                                    name: 'product_detail_support',
                                    placeholder: 'VD: 24/7',
                                }"
                            />
                            <Field
                                v-model="form.product_detail_support_en"
                                :field="{
                                    label: 'Hỗ trợ kỹ thuật mặc định (EN)',
                                    name: 'product_detail_support_en',
                                    placeholder: 'VD: 24/7 (để trống lấy Tiếng Việt)',
                                }"
                            />
                        </div>
                    </div>
                </div>

                <!-- T2-04: Sản phẩm — Giá & Tồn kho -->
                <div class="card">
                    <div class="card-header font-bold text-slate-800">
                        Sản phẩm — Giá &amp; Tồn kho
                    </div>
                    <div class="card-body">
                        <p class="text-xs text-slate-500 mb-4">
                            Bật/tắt hiển thị Giá bán, Số lượng tồn kho và nhãn &quot;Hàng đặt trước&quot; trên Website (Danh sách sản phẩm &amp; Chi tiết sản phẩm). Mặc định TẮT cho đến khi nhập đủ dữ liệu từng sản phẩm.
                        </p>
                        <Field
                            v-model="form.product_show_price_stock"
                            :field="{
                                type: 'checkbox',
                                label: 'Hiển thị Giá bán, Số lượng tồn kho & nhãn Hàng đặt trước trên Website',
                                name: 'product_show_price_stock',
                            }"
                        />
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-2">
                            <Field
                                v-model="form.product_preorder_badge_text"
                                :field="{
                                    label: 'Nhãn Hàng đặt trước (VI)',
                                    name: 'product_preorder_badge_text',
                                    placeholder: 'VD: Hàng đặt trước',
                                }"
                            />
                            <Field
                                v-model="form.product_preorder_badge_text_en"
                                :field="{
                                    label: 'Nhãn Hàng đặt trước (EN)',
                                    name: 'product_preorder_badge_text_en',
                                    placeholder: 'VD: Pre-order (để trống lấy Tiếng Việt)',
                                }"
                            />
                        </div>
                    </div>
                </div>

                <!-- T2-01: Trang chủ — Khối Logo Đối tác -->
                <div class="card">
                    <div class="card-header font-bold text-slate-800">
                        Trang chủ — Khối Logo Đối tác
                    </div>
                    <div class="card-body">
                        <p class="text-xs text-slate-500 mb-4">
                            Quản lý danh sách logo tại mục Banner &amp; Hero Trang chủ &rarr; vị trí <strong>Logo Đối tác (Trang chủ)</strong> (<code>HOME_PARTNERS</code>). Mặc định TẮT trên website chính thức.
                        </p>
                        <Field
                            v-model="form.home_partners_enabled"
                            :field="{
                                type: 'checkbox',
                                label: 'Hiển thị khối Logo Đối tác trên Trang chủ',
                                name: 'home_partners_enabled',
                            }"
                        />
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-2">
                            <Field
                                v-model="form.home_partners_title"
                                :field="{
                                    label: 'Tiêu đề khối Đối tác (VI)',
                                    name: 'home_partners_title',
                                    placeholder: 'VD: Đối tác & Khách hàng tiêu biểu',
                                }"
                            />
                            <Field
                                v-model="form.home_partners_title_en"
                                :field="{
                                    label: 'Tiêu đề khối Đối tác (EN)',
                                    name: 'home_partners_title_en',
                                    placeholder: 'VD: Partners & Clients (để trống lấy Tiếng Việt)',
                                }"
                            />
                        </div>
                    </div>
                </div>

                <!-- T2-02: Chân trang (Footer) -->
                <div class="card">
                    <div class="card-header font-bold text-slate-800">
                        Chân trang (Footer)
                    </div>
                    <div class="card-body">
                        <p class="text-xs text-slate-500 mb-4">
                            Tùy chỉnh mô tả chân trang, tiêu đề 3 cột, nhãn địa chỉ và dòng bản quyền. Để trống để dùng giá trị mặc định.
                        </p>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.footer_description"
                                :field="{
                                    type: 'textarea',
                                    rows: 3,
                                    label: 'Mô tả riêng chân trang (VI)',
                                    name: 'footer_description',
                                    placeholder: 'Để trống sẽ tự lấy Mô tả ngắn doanh nghiệp',
                                }"
                            />
                            <Field
                                v-model="form.footer_description_en"
                                :field="{
                                    type: 'textarea',
                                    rows: 3,
                                    label: 'Mô tả riêng chân trang (EN)',
                                    name: 'footer_description_en',
                                    placeholder: 'Để trống tự động lấy Tiếng Việt',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.footer_col1_title"
                                :field="{
                                    label: 'Tiêu đề cột 1 — Danh mục (VI)',
                                    name: 'footer_col1_title',
                                    placeholder: 'VD: Danh mục sản phẩm',
                                }"
                            />
                            <Field
                                v-model="form.footer_col1_title_en"
                                :field="{
                                    label: 'Tiêu đề cột 1 — Danh mục (EN)',
                                    name: 'footer_col1_title_en',
                                    placeholder: 'VD: Product Categories',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.footer_col2_title"
                                :field="{
                                    label: 'Tiêu đề cột 2 — Chính sách (VI)',
                                    name: 'footer_col2_title',
                                    placeholder: 'VD: Chính sách',
                                }"
                            />
                            <Field
                                v-model="form.footer_col2_title_en"
                                :field="{
                                    label: 'Tiêu đề cột 2 — Chính sách (EN)',
                                    name: 'footer_col2_title_en',
                                    placeholder: 'VD: Policies',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.footer_col3_title"
                                :field="{
                                    label: 'Tiêu đề cột 3 — Liên hệ (VI)',
                                    name: 'footer_col3_title',
                                    placeholder: 'VD: Thông tin liên hệ',
                                }"
                            />
                            <Field
                                v-model="form.footer_col3_title_en"
                                :field="{
                                    label: 'Tiêu đề cột 3 — Liên hệ (EN)',
                                    name: 'footer_col3_title_en',
                                    placeholder: 'VD: Contact Information',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.footer_address_label"
                                :field="{
                                    label: 'Nhãn địa chỉ Trụ sở (VI)',
                                    name: 'footer_address_label',
                                    placeholder: 'VD: Trụ sở',
                                }"
                            />
                            <Field
                                v-model="form.footer_address_label_en"
                                :field="{
                                    label: 'Nhãn địa chỉ Trụ sở (EN)',
                                    name: 'footer_address_label_en',
                                    placeholder: 'VD: Headquarters',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.footer_showroom_label"
                                :field="{
                                    label: 'Nhãn địa chỉ VPGD & Showroom (VI)',
                                    name: 'footer_showroom_label',
                                    placeholder: 'VD: VPGD & Showroom',
                                }"
                            />
                            <Field
                                v-model="form.footer_showroom_label_en"
                                :field="{
                                    label: 'Nhãn địa chỉ VPGD & Showroom (EN)',
                                    name: 'footer_showroom_label_en',
                                    placeholder: 'VD: Office & Showroom',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.copyright_name"
                                :field="{
                                    label: 'Tên thương hiệu bản quyền (VI)',
                                    name: 'copyright_name',
                                    placeholder: 'VD: THÀNH KHANG',
                                }"
                            />
                            <Field
                                v-model="form.copyright_name_en"
                                :field="{
                                    label: 'Tên thương hiệu bản quyền (EN)',
                                    name: 'copyright_name_en',
                                    placeholder: 'VD: THANH KHANG',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.footer_copyright_text"
                                :field="{
                                    label: 'Toàn văn dòng Copyright tùy chỉnh (VI)',
                                    name: 'footer_copyright_text',
                                    placeholder: 'VD: © 2026 Công ty TNHH Thành Khang (để trống dùng mẫu tự động)',
                                }"
                            />
                            <Field
                                v-model="form.footer_copyright_text_en"
                                :field="{
                                    label: 'Toàn văn dòng Copyright tùy chỉnh (EN)',
                                    name: 'footer_copyright_text_en',
                                    placeholder: 'Để trống tự động lấy Tiếng Việt hoặc mẫu mặc định',
                                }"
                            />
                        </div>
                    </div>
                </div>

                <!-- T2-03: Form Yêu cầu Báo giá & Nội dung xung quanh -->
                <div class="card">
                    <div class="card-header font-bold text-slate-800">
                        Form Yêu cầu Báo giá &amp; Nội dung xung quanh
                    </div>
                    <div class="card-body">
                        <p class="text-xs text-slate-500 mb-4">
                            Tùy chỉnh tiêu đề, mô tả, 4 dòng cam kết và chữ hiển thị trên Popup báo giá, Khối liên hệ Trang chủ và Trang Liên hệ. Để trống để dùng mặc định.
                        </p>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.quote_popup_title"
                                :field="{
                                    label: 'Tiêu đề Popup báo giá (VI)',
                                    name: 'quote_popup_title',
                                    placeholder: 'VD: Báo giá & tư vấn chọn vật tư',
                                }"
                            />
                            <Field
                                v-model="form.quote_popup_title_en"
                                :field="{
                                    label: 'Tiêu đề Popup báo giá (EN)',
                                    name: 'quote_popup_title_en',
                                    placeholder: 'Để trống tự động lấy Tiếng Việt',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.quote_popup_subtitle"
                                :field="{
                                    type: 'textarea',
                                    rows: 2,
                                    label: 'Mô tả ngắn Popup báo giá (VI)',
                                    name: 'quote_popup_subtitle',
                                }"
                            />
                            <Field
                                v-model="form.quote_popup_subtitle_en"
                                :field="{
                                    type: 'textarea',
                                    rows: 2,
                                    label: 'Mô tả ngắn Popup báo giá (EN)',
                                    name: 'quote_popup_subtitle_en',
                                    placeholder: 'Để trống tự động lấy Tiếng Việt',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.home_contact_commitment_1"
                                :field="{
                                    label: 'Dòng cam kết 1 (VI)',
                                    name: 'home_contact_commitment_1',
                                    placeholder: 'VD: Tư vấn chọn đúng mã & quy cách vật tư',
                                }"
                            />
                            <Field
                                v-model="form.home_contact_commitment_1_en"
                                :field="{
                                    label: 'Dòng cam kết 1 (EN)',
                                    name: 'home_contact_commitment_1_en',
                                    placeholder: 'Để trống tự động lấy Tiếng Việt',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.home_contact_commitment_2"
                                :field="{
                                    label: 'Dòng cam kết 2 (VI)',
                                    name: 'home_contact_commitment_2',
                                    placeholder: 'VD: Giao hàng tận chân công trình',
                                }"
                            />
                            <Field
                                v-model="form.home_contact_commitment_2_en"
                                :field="{
                                    label: 'Dòng cam kết 2 (EN)',
                                    name: 'home_contact_commitment_2_en',
                                    placeholder: 'Để trống tự động lấy Tiếng Việt',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.home_contact_commitment_3"
                                :field="{
                                    label: 'Dòng cam kết 3 (VI)',
                                    name: 'home_contact_commitment_3',
                                    placeholder: 'VD: Đầy đủ CO/CQ, hóa đơn VAT',
                                }"
                            />
                            <Field
                                v-model="form.home_contact_commitment_3_en"
                                :field="{
                                    label: 'Dòng cam kết 3 (EN)',
                                    name: 'home_contact_commitment_3_en',
                                    placeholder: 'Để trống tự động lấy Tiếng Việt',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.home_contact_commitment_4"
                                :field="{
                                    label: 'Dòng cam kết 4 (VI)',
                                    name: 'home_contact_commitment_4',
                                    placeholder: 'VD: Cam kết bảo hành chính hãng',
                                }"
                            />
                            <Field
                                v-model="form.home_contact_commitment_4_en"
                                :field="{
                                    label: 'Dòng cam kết 4 (EN)',
                                    name: 'home_contact_commitment_4_en',
                                    placeholder: 'Để trống tự động lấy Tiếng Việt',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.contact_form_title"
                                :field="{
                                    label: 'Tiêu đề khối Form Trang Liên hệ (VI)',
                                    name: 'contact_form_title',
                                }"
                            />
                            <Field
                                v-model="form.contact_form_title_en"
                                :field="{
                                    label: 'Tiêu đề khối Form Trang Liên hệ (EN)',
                                    name: 'contact_form_title_en',
                                    placeholder: 'Để trống tự động lấy Tiếng Việt',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.contact_form_description"
                                :field="{
                                    type: 'textarea',
                                    rows: 2,
                                    label: 'Mô tả khối Form Trang Liên hệ (VI)',
                                    name: 'contact_form_description',
                                }"
                            />
                            <Field
                                v-model="form.contact_form_description_en"
                                :field="{
                                    type: 'textarea',
                                    rows: 2,
                                    label: 'Mô tả khối Form Trang Liên hệ (EN)',
                                    name: 'contact_form_description_en',
                                    placeholder: 'Để trống tự động lấy Tiếng Việt',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.rfq_tab_quote"
                                :field="{
                                    label: 'Tên Tab 1 — Yêu cầu báo giá (VI)',
                                    name: 'rfq_tab_quote',
                                    placeholder: 'VD: Yêu cầu báo giá (<= 25 ký tự)',
                                }"
                            />
                            <Field
                                v-model="form.rfq_tab_quote_en"
                                :field="{
                                    label: 'Tên Tab 1 — Yêu cầu báo giá (EN)',
                                    name: 'rfq_tab_quote_en',
                                    placeholder: 'VD: Request a Quote',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.rfq_tab_consult"
                                :field="{
                                    label: 'Tên Tab 2 — Tư vấn kỹ thuật (VI)',
                                    name: 'rfq_tab_consult',
                                    placeholder: 'VD: Tư vấn kỹ thuật (<= 25 ký tự)',
                                }"
                            />
                            <Field
                                v-model="form.rfq_tab_consult_en"
                                :field="{
                                    label: 'Tên Tab 2 — Tư vấn kỹ thuật (EN)',
                                    name: 'rfq_tab_consult_en',
                                    placeholder: 'VD: Technical Consultation',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.rfq_submit_label"
                                :field="{
                                    label: 'Chữ nút Gửi yêu cầu (VI)',
                                    name: 'rfq_submit_label',
                                    placeholder: 'VD: Gửi yêu cầu báo giá',
                                }"
                            />
                            <Field
                                v-model="form.rfq_submit_label_en"
                                :field="{
                                    label: 'Chữ nút Gửi yêu cầu (EN)',
                                    name: 'rfq_submit_label_en',
                                    placeholder: 'VD: Submit Quote Request',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.rfq_file_label"
                                :field="{
                                    label: 'Nhãn ô đính kèm tệp (VI)',
                                    name: 'rfq_file_label',
                                    placeholder: 'VD: Đính kèm bản vẽ / danh sách vật tư',
                                }"
                            />
                            <Field
                                v-model="form.rfq_file_label_en"
                                :field="{
                                    label: 'Nhãn ô đính kèm tệp (EN)',
                                    name: 'rfq_file_label_en',
                                    placeholder: 'Để trống tự động lấy Tiếng Việt',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.rfq_file_hint"
                                :field="{
                                    type: 'textarea',
                                    rows: 2,
                                    label: 'Gợi ý định dạng tệp đính kèm (VI)',
                                    name: 'rfq_file_hint',
                                    placeholder: 'VD: Hỗ trợ PDF, Excel, Word, ảnh, CAD (tối đa 10MB)',
                                }"
                            />
                            <Field
                                v-model="form.rfq_file_hint_en"
                                :field="{
                                    type: 'textarea',
                                    rows: 2,
                                    label: 'Gợi ý định dạng tệp đính kèm (EN)',
                                    name: 'rfq_file_hint_en',
                                    placeholder: 'Để trống tự động lấy Tiếng Việt',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.rfq_success_title"
                                :field="{
                                    label: 'Tiêu đề thông báo gửi thành công (VI)',
                                    name: 'rfq_success_title',
                                }"
                            />
                            <Field
                                v-model="form.rfq_success_title_en"
                                :field="{
                                    label: 'Tiêu đề thông báo gửi thành công (EN)',
                                    name: 'rfq_success_title_en',
                                    placeholder: 'Để trống tự động lấy Tiếng Việt',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.rfq_success_message"
                                :field="{
                                    type: 'textarea',
                                    rows: 2,
                                    label: 'Nội dung thông báo gửi thành công (VI)',
                                    name: 'rfq_success_message',
                                }"
                            />
                            <Field
                                v-model="form.rfq_success_message_en"
                                :field="{
                                    type: 'textarea',
                                    rows: 2,
                                    label: 'Nội dung thông báo gửi thành công (EN)',
                                    name: 'rfq_success_message_en',
                                    placeholder: 'Để trống tự động lấy Tiếng Việt',
                                }"
                            />
                        </div>
                    </div>
                </div>

                <!-- B2 Quick Win: Trang Tin tức — Widget Tư vấn Sidebar -->
                <div class="card">
                    <div class="card-header font-bold text-slate-800">
                        Trang Tin tức — Widget Tư vấn Sidebar
                    </div>
                    <div class="card-body">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.post_sidebar_cta_title"
                                :field="{
                                    label: 'Tiêu đề Widget Tư vấn (VI)',
                                    name: 'post_sidebar_cta_title',
                                }"
                            />
                            <Field
                                v-model="form.post_sidebar_cta_title_en"
                                :field="{
                                    label: 'Tiêu đề Widget Tư vấn (EN)',
                                    name: 'post_sidebar_cta_title_en',
                                    placeholder: 'Để trống tự động lấy Tiếng Việt',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.post_sidebar_cta_desc"
                                :field="{
                                    type: 'textarea',
                                    rows: 2,
                                    label: 'Mô tả Widget Tư vấn (VI)',
                                    name: 'post_sidebar_cta_desc',
                                }"
                            />
                            <Field
                                v-model="form.post_sidebar_cta_desc_en"
                                :field="{
                                    type: 'textarea',
                                    rows: 2,
                                    label: 'Mô tả Widget Tư vấn (EN)',
                                    name: 'post_sidebar_cta_desc_en',
                                    placeholder: 'Để trống tự động lấy Tiếng Việt',
                                }"
                            />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Field
                                v-model="form.post_sidebar_cta_btn"
                                :field="{
                                    label: 'Chữ nút Widget Tư vấn (VI)',
                                    name: 'post_sidebar_cta_btn',
                                }"
                            />
                            <Field
                                v-model="form.post_sidebar_cta_btn_en"
                                :field="{
                                    label: 'Chữ nút Widget Tư vấn (EN)',
                                    name: 'post_sidebar_cta_btn_en',
                                    placeholder: 'Để trống tự động lấy Tiếng Việt',
                                }"
                            />
                        </div>
                    </div>
                </div>
                <SeoFields
                    :modelValue="form"
                    @update:modelValue="form = $event"
                    :config="{
                        hiddenFields: ['seo_slug'],
                    }"
                />
                <div class="card">
                    <div class="card-header">SEO Mặc định (Tiếng Anh - EN)</div>
                    <div class="card-body space-y-4">
                        <Field
                            v-model="form.seo_meta_title_en"
                            :field="{
                                name: 'seo_meta_title_en',
                                label: 'Meta Title (EN)',
                                placeholder: 'Thanh Khang | Industrial Equipment & Genuine Escalator Spare Parts',
                            }"
                        />
                        <Field
                            v-model="form.seo_meta_description_en"
                            :field="{
                                name: 'seo_meta_description_en',
                                label: 'Meta Description (EN)',
                                type: 'textarea',
                                placeholder: 'Default English meta description for the homepage...',
                            }"
                        />
                    </div>
                </div>
                <Field class="hidden" disabled v-model="form.id" :field="{ default: 'general' }" />
            </template>
        </Form>
    </WrapSetting>
</template>
<script>
import WrapSetting from '@Core/Components/WrapSetting.vue'

function parseJsonMedia(val) {
    if (!val) return null
    if (typeof val === 'object') return val
    if (typeof val === 'string') {
        const trimmed = val.trim()
        if (trimmed.startsWith('{') || trimmed.startsWith('[')) {
            try {
                return JSON.parse(trimmed)
            } catch (e) {
                return val
            }
        }
        return trimmed || null
    }
    return val
}

function parseBooleanSetting(val, defaultValue = false) {
    if (val === undefined || val === null || val === '') return defaultValue
    if (typeof val === 'boolean') return val
    if (typeof val === 'number') return val === 1
    if (typeof val === 'string') {
        const normalized = val.trim().toLowerCase()
        if (['1', 'true', 'yes', 'on'].includes(normalized)) return true
        if (['0', 'false', 'no', 'off'].includes(normalized)) return false
    }
    return defaultValue
}

function buildGeneralFormData(item) {
    const raw = { ...(item || {}) }
    delete raw.tax_code

    return {
        id: 'general',
        ...raw,
        general_logo: parseJsonMedia(item?.general_logo),
        general_tax_code: item?.general_tax_code || item?.tax_code || '',
        map_iframe: item?.map_iframe || item?.general_map_iframe || '',
        home_partners_enabled: parseBooleanSetting(item?.home_partners_enabled, false),
        product_show_price_stock: parseBooleanSetting(item?.product_show_price_stock, false),
    }
}

export default {
    components: { WrapSetting },
    props: ['item', 'schema'],
    data() {
        return {
            formData: buildGeneralFormData(this.item),
        }
    },
    watch: {
        item(newVal) {
            this.formData = buildGeneralFormData(newVal)
        },
    },
}
</script>
