# Spec Delta: product-catalog

## ADDED Requirements

### Requirement: Khoảng cách dọc quanh dải cam kết Trust Strip trên trang Chi tiết sản phẩm
Trên trang Chi tiết sản phẩm (PDP), hệ thống SHALL bố trí dải cam kết dịch vụ (Trust Strip) liền sát cụm tổng quan sản phẩm phía trên với khoảng hở dọc tổng cộng là `16px` trên Mobile (`< 768px`) và `24px` trên Desktop (`>= 768px`), đồng thời giữ nguyên khoảng cách phía dưới trước khối tab chi tiết sản phẩm ở mức `24px` trên Mobile và `32px` trên Desktop.

#### Scenario: Khoảng cách phía trên Trust Strip trên Mobile (< 768px)
- **WHEN** người dùng truy cập trang Chi tiết sản phẩm (`/san-pham/{slug}` hoặc `/en/products/{slug}`) ở viewport Mobile (`375×812` hoặc `390×844`)
- **THEN** khoảng cách dọc từ cạnh dưới nội dung cụm tổng quan sản phẩm tới cạnh trên khung nền dải cam kết Trust Strip đo được đúng `16px` (không cộng dồn padding hai tầng), và cụm tổng quan phía trên không bị cắt xén hay chồng lấn.

#### Scenario: Khoảng cách phía trên Trust Strip trên Desktop (>= 768px)
- **WHEN** người dùng truy cập trang Chi tiết sản phẩm ở viewport Desktop (`1440×900`)
- **THEN** khoảng cách dọc từ cạnh dưới nội dung cụm tổng quan sản phẩm tới cạnh trên khung nền dải cam kết Trust Strip đo được đúng `24px`, giúp khối Trust Strip gắn kết thị giác với cụm sản phẩm phía trên.

#### Scenario: Giữ nguyên khoảng cách phía dưới Trust Strip trước thanh tab chi tiết
- **WHEN** người dùng quan sát vùng chuyển tiếp giữa dải cam kết Trust Strip và thanh điều hướng tab chi tiết sản phẩm trên cả Mobile (`< 768px`) và Desktop (`>= 768px`)
- **THEN** khoảng cách dọc phía dưới dải cam kết Trust Strip trước khối tab chi tiết vẫn giữ nguyên `24px` trên Mobile và `32px` trên Desktop mà không bị thu hẹp hoặc giãn rộng thêm.

### Requirement: Bảo toàn nguyên vẹn cụm tổng quan sản phẩm và thư viện ảnh khi điều chỉnh nhịp điệu Trust Strip
Việc thu gọn khoảng cách phía trên dải cam kết Trust Strip MUST không làm thay đổi khoảng đệm đầu trang, khoảng cách nội bộ các thông số và nút CTA trong cụm tổng quan sản phẩm, thanh tab chi tiết, cấu trúc 4 mục cam kết hay thư viện ảnh sản phẩm kèm hàng ảnh thu nhỏ xem trước bên dưới.

#### Scenario: Thư viện ảnh sản phẩm và hàng ảnh thu nhỏ giữ nguyên cấu trúc trượt ngang
- **WHEN** người dùng xem trang Chi tiết sản phẩm trên Desktop (`1440×900`) và Mobile (`390×844`) sau khi cập nhật khoảng cách Trust Strip
- **THEN** thư viện ảnh sản phẩm vẫn hiển thị đầy đủ khung ảnh chính trượt ngang theo chiều X và hàng ảnh thu nhỏ xem trước phía dưới, không bị thay đổi kích thước hay che khuất.

#### Scenario: Không phát sinh tràn ngang hoặc ảnh hưởng các trang khác
- **WHEN** kiểm tra toàn bộ trang Chi tiết sản phẩm trên Mobile (`375×812`, `390×844`) và Desktop (`1440×900`)
- **THEN** trang không xuất hiện thanh cuộn ngang (`scrollWidth <= innerWidth`) và khoảng cách đầu cụm tổng quan sản phẩm cùng nội dung bên trong Trust Strip giữ nguyên trạng thái trước thay đổi.
