# Proposal: Thu gọn khoảng cách dọc giữa Section tổng quan và Trust Strip trên trang Chi tiết sản phẩm (PDP)

## Why

Trên trang Chi tiết sản phẩm (`resources/Frontend/js/Pages/Product/Show.vue`), khoảng cách dọc giữa Section 1 (cụm tổng quan sản phẩm gồm `ProductGallery`, thông số nhanh và nút CTA) và Section 2 (`ProductTrustStrip.vue`) đang bị cộng dồn hai lớp padding (`pb-8 md:pb-12` của Section 1 cộng `py-6 md:py-8` của `ProductTrustStrip.vue`), tạo ra khoảng hở tổng cộng `56px` trên Mobile (`< 768px`) và `80px` trên Desktop (`>= 768px`). Trong khi đó, các section phía dưới (`ProductDetailTabs.vue`, `ProductFaqSection.vue`, `RelatedProducts.vue`, `ProductCtaBanner.vue`) đều không có padding trên (`pt-0`), khiến khoảng cách bên dưới `ProductTrustStrip.vue` chỉ là `24px` Mobile / `32px` Desktop — làm khối Trust Strip bị tách xa khỏi cụm sản phẩm phía trên và mất cân đối nhịp điệu dọc.

Thay đổi này chốt theo phương án kéo `ProductTrustStrip` sát hơn với cụm sản phẩm phía trên (`16px` Mobile / `24px` Desktop) và giữ nguyên khoảng cách phía dưới (`24px` Mobile / `32px` Desktop) để tái lập nhịp điệu thị giác đồng nhất trên toàn trang PDP.

## What Changes

- Điều chỉnh bottom padding của Section 1 trong `resources/Frontend/js/Pages/Product/Show.vue` từ `pb-8 md:pb-12` (`32px` / `48px`) xuống `pb-4 md:pb-6` (`16px` / `24px`), giữ nguyên `pt-6 md:pt-10` và toàn bộ khoảng cách nội bộ của cụm tổng quan sản phẩm.
- Loại bỏ top padding của `resources/Frontend/js/Pages/Product/Components/ProductTrustStrip.vue` bằng cách đổi `py-6 md:py-8` thành `pb-6 md:pb-8` (`pt: 0px`, giữ nguyên `pb-6` = `24px` Mobile và `md:pb-8` = `32px` Desktop trước `ProductDetailTabs.vue`).
- Giữ nguyên `100%` cấu trúc, hoạt ảnh trượt ngang và hàng thumbnail preview của `ProductGallery.vue`, cùng toàn bộ styling bên trong `ProductTrustStrip.vue`, `ProductDetailTabs.vue` và các section phía dưới.

## Capabilities

### New Capabilities

<!-- Không phát sinh capability mới -->

### Modified Capabilities

- `product-catalog`: Bổ sung requirement quy định khoảng cách dọc quanh khối `ProductTrustStrip` trên trang Chi tiết sản phẩm (PDP) — `16px` Mobile / `24px` Desktop phía trên và giữ nguyên `24px` Mobile / `32px` Desktop phía dưới, đồng thời bảo toàn nguyên vẹn `ProductGallery.vue` và các phần tử nội bộ Section 1.

## Impact

- **Affected Frontend Files**:
  - `resources/Frontend/js/Pages/Product/Show.vue` (dòng 43: class padding của `<section>` Section 1).
  - `resources/Frontend/js/Pages/Product/Components/ProductTrustStrip.vue` (dòng 2: class padding của `<section>`).
  - Xác nhận `ProductTrustStrip.vue` chỉ được import và sử dụng duy nhất tại `Product/Show.vue`, không ảnh hưởng tới các trang khác.
- **Verification**: Build lại Frontend (`yarn frontend:build`) và kiểm chứng khoảng cách thực tế bằng Playwright Visual QA trên Desktop (`1440×900`) và Mobile (`375×812` / `390×844`) cho route `/san-pham/{slug}` và `/en/products/{slug}`.
- **Phạm vi an toàn (Strict Safe Guard — KHÔNG chạm tới)**:
  - Tuyệt đối không chỉnh sửa `resources/Frontend/js/Components/Product/ProductGallery.vue` (bảo toàn `100%` slider ngang và hàng thumbnail preview bên dưới).
  - Không thay đổi `pt-6 md:pt-10`, các `gap-*` nội bộ, hộp thông số nhanh hay nút CTA trong Section 1; không sửa cấu trúc/styling bên trong `ProductTrustStrip.vue`, `ProductDetailTabs.vue`, `ProductFaqSection.vue`, `RelatedProducts.vue`, `ProductCtaBanner.vue`.
  - Không chỉnh sửa Backend PHP, Controller, Routes, CMS Admin, Database schema/migrations/seeders, hay các tệp tài nguyên tĩnh.
