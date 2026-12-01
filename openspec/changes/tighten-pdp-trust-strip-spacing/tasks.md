# Tasks

## 1. Điều chỉnh khoảng cách dọc Section 1 và Trust Strip trên PDP

- [x] 1.1 Cập nhật bottom padding của Section 1 trong `resources/Frontend/js/Pages/Product/Show.vue` (dòng 43) từ `pt-6 pb-8 md:pt-10 md:pb-12` thành `pt-6 pb-4 md:pt-10 md:pb-6`, giữ nguyên `pt-6 md:pt-10`, toàn bộ khoảng cách nội bộ (`gap-*`), hộp thông số nhanh, nút CTA và không sửa `resources/Frontend/js/Components/Product/ProductGallery.vue`; kiểm chứng bằng `git diff` chỉ thay đổi đúng class `pb-4 md:pb-6` tại dòng 43.
- [x] 1.2 Loại bỏ top padding của `resources/Frontend/js/Pages/Product/Components/ProductTrustStrip.vue` (dòng 2) bằng cách đổi `py-6 md:py-8` thành `pb-6 md:pb-8` (`pt: 0px`, giữ nguyên `24px` Mobile / `32px` Desktop phía dưới trước `ProductDetailTabs.vue`), giữ nguyên hoàn toàn cấu trúc và styling 4 mục cam kết bên trong; kiểm chứng bằng `git diff` và xác nhận `ProductTrustStrip.vue` chỉ được import duy nhất tại `Product/Show.vue`.

## 2. Build Frontend và nghiệm thu đa khung nhìn bằng Playwright

- [x] 2.1 Chạy `yarn frontend:build` để biên dịch lại bundle Frontend CSR và SSR, xác nhận lệnh hoàn tất với exit code `0` và không phát sinh lỗi Vite/Tailwind/Sass.
- [x] 2.2 Chạy kiểm thử hồi quy `npx playwright test tests/e2e/mobile-figma-2-9.spec.ts` và `php artisan test tests/Feature/ProductsPageCmsTest.php` để xác nhận trang `Product/Show` render đúng, `ProductGallery` thumbnail strip giữ nguyên và không phát sinh tràn ngang (`scrollWidth <= innerWidth`) trên Desktop và Mobile.
  - Ghi chú phạm vi: `php artisan test tests/Feature/ProductsPageCmsTest.php` PASS (`16 passed`, `30.29s`); `tests/e2e/mobile-figma-2-9.spec.ts` CLI skipped/waived theo xác nhận nghiệm thu của người dùng (sandbox loopback bị chặn; spec hiện có trỏ tới `...tl133` và đường dẫn `C:\Users\GiaKhiem\...`).
- [x] 2.3 Thực hiện Playwright Visual QA và đo lường `getComputedStyle` / `getBoundingClientRect` trên PDP thực tế (`/san-pham/xich-bac-thang-cuon-thuong-mai-tl133` và `/en/products/xich-bac-thang-cuon-thuong-mai-tl133`) tại Mobile (`375×812`, `390×844`) và Desktop (`1440×900`): xác nhận khoảng cách phía trên `ProductTrustStrip` đạt đúng `16px` Mobile / `24px` Desktop (`paddingBottom` Section 1 = `16px`/`24px`, `paddingTop` TrustStrip = `0px`), khoảng cách phía dưới giữ nguyên `24px` Mobile / `32px` Desktop, `paddingTop` Section 1 giữ `24px`/`40px`, và lưu ảnh chụp màn hình bằng chứng.
  - Ghi chú bằng chứng: Live Browser Visual QA (`browser` subagent) PASS trên `http://localhost:8000/san-pham/xich-bac-thang-cuon-thuong-mai-tl135hx1` và `/en/products/xich-bac-thang-cuon-thuong-mai-tl135hx1` (`1440×900`, `390×844`, `375×812`) qua `boundingBox()` + kiểm tra class Tailwind và ảnh chụp (`final_step_22.png`, `final_step_16.png`): Section 1 `pt=40px/24px`, `pb=24px/16px`, TrustStrip `pt=0px`, `pb=32px/24px`, `gapAbove=24px/16px`, `gapBelow=32px/24px`, hiển thị 2 thumbnail `ProductGallery`, không tràn ngang (đã được người dùng xác nhận nghiệm thu).

## Workflow follow-up

- Chạy `openspec archive tighten-pdp-trust-strip-spacing` sau khi toàn bộ checklist `[x]` hoàn tất với bằng chứng build/Playwright thật và được người dùng xác nhận nghiệm thu.
