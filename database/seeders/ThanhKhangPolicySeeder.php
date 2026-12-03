<?php

namespace Database\Seeders;

use App\Models\Policy\Policy;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ThanhKhangPolicySeeder extends Seeder
{
    /**
     * Canonical Thành Khang policy definitions aligned with the official Google Doc brief (VI & EN).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function policiesData(): array
    {
        return [
            [
                'position' => 1,
                'status' => Policy::STATUS_ACTIVE,
                'alt_en_slugs' => [],
                'vi' => [
                    'title' => 'Chính sách bán hàng',
                    'slug' => 'chinh-sach-ban-hang',
                    'seo_slug' => 'chinh-sach-ban-hang',
                    'seo_meta_title' => 'Chính sách bán hàng - Thành Khang',
                    'seo_meta_description' => 'Chính sách bán hàng Thành Khang: 100% sản phẩm chính hãng đầy đủ CO, CQ, Test Report, hóa đơn VAT, giao hàng toàn quốc và báo giá nhanh 24/7.',
                    'content' => <<<'HTML'
<h3>Sản phẩm chính hãng – Đầy đủ chứng từ</h3>
<p>Toàn bộ sản phẩm do Thành Khang phân phối là <strong>hàng chính hãng 100%</strong>, được nhập khẩu trực tiếp từ nhà sản xuất. Mỗi đơn hàng đều có đầy đủ:</p>
<ul>
    <li><strong>CO (Certificate of Origin)</strong> – Chứng nhận xuất xứ</li>
    <li><strong>CQ (Certificate of Quality)</strong> – Chứng nhận chất lượng</li>
    <li><strong>Test Report</strong> – Báo cáo đánh giá kiểm tra sản phẩm trước xuất xưởng</li>
    <li>Hóa đơn VAT hợp lệ theo quy định</li>
</ul>
<p>Các sản phẩm xích truyền động do Thành Khang phân phối đều được dán nhãn truy xuất chứng từ nhập khẩu tương ứng.</p>

<h3>Giao hàng toàn quốc – Đúng tiến độ dự án</h3>
<ul>
    <li>Giao hàng đến <strong>chân công trình, nhà máy, kho</strong> trên toàn quốc</li>
    <li>Thời gian giao hàng: trong ngày hoặc từ 1-5 ngày làm việc (dao động tuỳ khu vực địa lý) đối với hàng sẵn trong kho; đối với hàng đặt trước – thời gian giao hàng đảm bảo theo tiến độ được thống nhất với khách hàng.</li>
    <li>Sản phẩm được đóng gói theo tiêu chuẩn xuất khẩu, đảm bảo vận chuyển an toàn tới tận tay khách hàng</li>
</ul>

<h3>Tư vấn kỹ thuật – Trước và sau khi mua hàng</h3>
<ul>
    <li>Thành Khang luôn sẵn sàng <strong>tư vấn lựa chọn đúng chủng loại, kích thước, thông số</strong> theo từng ứng dụng cụ thể</li>
    <li>Hỗ trợ kiểm tra tương thích sản phẩm theo thiết bị thực tế của khách hàng</li>
</ul>

<h3>Báo giá &amp; Đặt hàng</h3>
<ul>
    <li>Báo giá nhanh 24/7 ngay sau khi nhận được yêu cầu</li>
    <li>Đặt hàng qua email, điện thoại hoặc trực tiếp tại văn phòng/showroom</li>
    <li>Đơn đặt hàng rõ ràng, minh bạch cho tất cả các đơn hàng.</li>
</ul>
HTML,
                ],
                'en' => [
                    'title' => 'Sales Policy',
                    'slug' => 'sales-policy',
                    'seo_slug' => 'sales-policy',
                    'seo_meta_title' => 'Sales Policy - Thanh Khang',
                    'seo_meta_description' => 'Thanh Khang Sales Policy: 100% genuine imported products with full CO, CQ, Test Report, VAT invoices, nationwide delivery, and 24/7 fast quotations.',
                    'content' => <<<'HTML'
<h3>Genuine Products – Complete Documentation</h3>
<p>All products distributed by Thanh Khang are <strong>100% genuine</strong>, imported directly from manufacturers. Every order is accompanied by complete documentation:</p>
<ul>
    <li><strong>CO (Certificate of Origin)</strong> – Proof of product origin</li>
    <li><strong>CQ (Certificate of Quality)</strong> – Proof of product quality</li>
    <li><strong>Test Report</strong> – Pre-shipment factory inspection and evaluation report</li>
    <li>Valid VAT invoice in accordance with applicable regulations</li>
</ul>
<p>All drive and transmission chains distributed by Thanh Khang carry traceability labels linked to their corresponding import documentation.</p>

<h3>Nationwide Delivery – On Project Schedule</h3>
<ul>
    <li>Delivery directly to <strong>project sites, factories, and warehouses</strong> nationwide</li>
    <li>Delivery time: same day or within 1–5 business days (depending on geographic region) for in-stock items; for pre-order items, delivery timelines are guaranteed according to the schedule agreed upon with the customer.</li>
    <li>Products are packed to export standards to ensure safe transit directly to customers</li>
</ul>

<h3>Technical Consultation – Before and After Purchase</h3>
<ul>
    <li>Thanh Khang is always ready to <strong>advise on selecting the right product type, dimensions, and specifications</strong> for each specific application</li>
    <li>Support for verifying product compatibility with the customer's actual equipment</li>
</ul>

<h3>Quotation &amp; Ordering</h3>
<ul>
    <li>Fast 24/7 quotations immediately upon receiving inquiries</li>
    <li>Ordering via email, phone, or directly at our office/showroom</li>
    <li>Clear and transparent purchase orders for every transaction.</li>
</ul>
HTML,
                ],
            ],
            [
                'position' => 2,
                'status' => Policy::STATUS_ACTIVE,
                'alt_en_slugs' => [],
                'vi' => [
                    'title' => 'Chính sách bảo hành',
                    'slug' => 'chinh-sach-bao-hanh',
                    'seo_slug' => 'chinh-sach-bao-hanh',
                    'seo_meta_title' => 'Chính sách bảo hành - Thành Khang',
                    'seo_meta_description' => 'Chính sách bảo hành chính hãng 12 tháng tại Thành Khang, điều kiện áp dụng và quy trình tiếp nhận xử lý bảo hành trong vòng 24 giờ.',
                    'content' => <<<'HTML'
<p><strong>Bảo hành chính hãng – Yên tâm vận hành</strong></p>

<h3>Thời gian bảo hành</h3>
<ul>
    <li><strong>12 tháng</strong> kể từ ngày xuất hóa đơn (hoặc theo điều kiện bảo hành của nhà sản xuất, tùy điều kiện nào đến trước)</li>
    <li>Áp dụng cho toàn bộ sản phẩm chính hãng do Thành Khang phân phối</li>
</ul>

<h3>Điều kiện được bảo hành</h3>
<ul>
    <li>Sản phẩm bị lỗi do <strong>lỗi nhà sản xuất</strong>: vật liệu, gia công, kết cấu</li>
    <li>Còn trong thời hạn bảo hành và có đầy đủ chứng từ mua hàng (hóa đơn, phiếu xuất kho)</li>
    <li>Sản phẩm không bị tác động bởi các yếu tố ngoại cảnh: lắp đặt sai kỹ thuật, vận hành sai thông số, tai nạn, hóa chất ăn mòn ngoài tiêu chuẩn</li>
</ul>

<h3>Quy trình xử lý bảo hành</h3>
<ol>
    <li>Khách hàng thông báo lỗi → Thành Khang tiếp nhận trong vòng <strong>24 giờ</strong></li>
    <li>Kiểm tra &amp; xác nhận lỗi (tại công trình hoặc tại kho kỹ thuật)</li>
    <li><strong>Đổi sản phẩm mới</strong> hoặc xử lý kỹ thuật – hoàn thành trong thời gian thỏa thuận</li>
</ol>

<h3>Các trường hợp không áp dụng bảo hành</h3>
<ul>
    <li>Hao mòn tự nhiên trong quá trình sử dụng</li>
    <li>Lắp đặt không đúng hướng dẫn kỹ thuật</li>
    <li>Tự ý sửa chữa, thay đổi kết cấu sản phẩm</li>
    <li>Sản phẩm bị hư hại do thiên tai, tai nạn</li>
</ul>

<p><strong>Hotline hỗ trợ bảo hành:</strong> <a href="tel:0967732665">0967732665</a> | <strong>Email:</strong> <a href="mailto:info@dvktthanhkhang.vn">info@dvktthanhkhang.vn</a></p>
HTML,
                ],
                'en' => [
                    'title' => 'Warranty Policy',
                    'slug' => 'warranty-policy',
                    'seo_slug' => 'warranty-policy',
                    'seo_meta_title' => 'Warranty Policy - Thanh Khang',
                    'seo_meta_description' => 'Official 12-month warranty policy at Thanh Khang covering manufacturer defects with 24-hour intake and transparent technical resolution.',
                    'content' => <<<'HTML'
<p><strong>Official Manufacturer Warranty – Peace of Mind in Operation</strong></p>

<h3>Warranty Period</h3>
<ul>
    <li><strong>12 months</strong> from the invoice issue date (or according to the manufacturer's warranty terms, whichever comes first)</li>
    <li>Applies to all genuine products distributed by Thanh Khang</li>
</ul>

<h3>Warranty Eligibility Conditions</h3>
<ul>
    <li>Products defective due to <strong>manufacturing faults</strong>: materials, machining, or structural defects</li>
    <li>Within the valid warranty period with complete purchase documentation (invoice, warehouse delivery note)</li>
    <li>Products not affected by external factors: improper installation, operation outside rated specifications, accidents, or exposure to corrosive chemicals beyond standard limits</li>
</ul>

<h3>Warranty Claim Process</h3>
<ol>
    <li>Customer reports the defect → Thanh Khang acknowledges receipt within <strong>24 hours</strong></li>
    <li>Inspection and defect verification (on-site at the project or at our technical warehouse)</li>
    <li><strong>Replacement with a new product</strong> or technical remediation – completed within the agreed timeframe</li>
</ol>

<h3>Warranty Exclusions</h3>
<ul>
    <li>Normal wear and tear during operation</li>
    <li>Installation not in accordance with technical instructions</li>
    <li>Unauthorized repair or structural modification of the product</li>
    <li>Product damage caused by natural disasters or accidents</li>
</ul>

<p><strong>Warranty Support Hotline:</strong> <a href="tel:0967732665">0967732665</a> | <strong>Email:</strong> <a href="mailto:info@dvktthanhkhang.vn">info@dvktthanhkhang.vn</a></p>
HTML,
                ],
            ],
            [
                'position' => 3,
                'status' => Policy::STATUS_ACTIVE,
                'alt_en_slugs' => [],
                'vi' => [
                    'title' => 'Chính sách thanh toán',
                    'slug' => 'chinh-sach-thanh-toan',
                    'seo_slug' => 'chinh-sach-thanh-toan',
                    'seo_meta_title' => 'Chính sách thanh toán - Thành Khang',
                    'seo_meta_description' => 'Chính sách thanh toán chuyển khoản ngân hàng, xuất hóa đơn VAT và điều khoản đặt cọc theo từng loại đơn hàng tại Thành Khang.',
                    'content' => <<<'HTML'
<h3>Hình thức thanh toán</h3>
<ul>
    <li><strong>Chuyển khoản ngân hàng</strong> – áp dụng cho tất cả đơn hàng</li>
    <li>Hóa đơn VAT xuất ngay sau khi xác nhận thanh toán</li>
</ul>

<h3>Điều khoản thanh toán theo từng loại đơn hàng</h3>
<p><strong>Đơn hàng có sẵn trong kho:</strong></p>
<ul>
    <li>Thanh toán <strong>100% trước khi giao hàng</strong> – áp dụng cho khách hàng mới</li>
    <li>Khách hàng có hợp đồng dài hạn: thanh toán theo điều khoản hợp đồng đã ký</li>
</ul>

<p><strong>Đơn hàng đặt trước (nhập theo yêu cầu):</strong></p>
<ul>
    <li>Đặt cọc <strong>30–50%</strong> giá trị đơn hàng khi xác nhận đặt hàng</li>
    <li>Thanh toán phần còn lại trước khi giao hàng.</li>
</ul>

<p><strong>Đơn hàng giá trị lớn / dự án:</strong></p>
<ul>
    <li>Điều khoản thanh toán theo thỏa thuận trong hợp đồng kinh tế</li>
    <li>Xuất hóa đơn theo tiến độ nghiệm thu</li>
</ul>

<h3>Lưu ý quan trọng</h3>
<ul>
    <li>Đơn hàng chỉ được xử lý và sắp xếp giao hàng sau khi xác nhận thanh toán</li>
    <li>Mọi thay đổi về điều khoản thanh toán sẽ được thỏa thuận bằng văn bản trước khi đặt hàng</li>
</ul>
HTML,
                ],
                'en' => [
                    'title' => 'Payment Policy',
                    'slug' => 'payment-policy',
                    'seo_slug' => 'payment-policy',
                    'seo_meta_title' => 'Payment Policy - Thanh Khang',
                    'seo_meta_description' => 'Thanh Khang Payment Policy covering bank transfers, VAT invoice issuance, and payment terms for in-stock, pre-order, and project orders.',
                    'content' => <<<'HTML'
<h3>Payment Methods</h3>
<ul>
    <li><strong>Bank transfer</strong> – applicable to all orders</li>
    <li>VAT invoices are issued promptly upon payment confirmation</li>
</ul>

<h3>Payment Terms by Order Type</h3>
<p><strong>In-stock orders:</strong></p>
<ul>
    <li><strong>100% payment prior to delivery</strong> – applicable to new customers</li>
    <li>Customers with long-term contracts: payment according to the signed contract terms</li>
</ul>

<p><strong>Pre-orders (imported on request):</strong></p>
<ul>
    <li><strong>30–50% deposit</strong> of the order value upon order confirmation</li>
    <li>Remaining balance paid prior to delivery.</li>
</ul>

<p><strong>High-value / project orders:</strong></p>
<ul>
    <li>Payment terms as agreed in the commercial contract</li>
    <li>Invoices issued according to acceptance milestones</li>
</ul>

<h3>Important Notes</h3>
<ul>
    <li>Orders are processed and scheduled for delivery only after payment confirmation</li>
    <li>Any modifications to payment terms must be agreed upon in writing prior to placing the order</li>
</ul>
HTML,
                ],
            ],
            [
                'position' => 4,
                'status' => Policy::STATUS_ACTIVE,
                'alt_en_slugs' => [],
                'vi' => [
                    'title' => 'Chính sách vận chuyển',
                    'slug' => 'chinh-sach-van-chuyen',
                    'seo_slug' => 'chinh-sach-van-chuyen',
                    'seo_meta_title' => 'Chính sách vận chuyển - Thành Khang',
                    'seo_meta_description' => 'Chính sách vận chuyển toàn quốc của Thành Khang: bảng thời gian giao hàng theo khu vực, phí vận chuyển, quy chuẩn đóng gói và trách nhiệm giao nhận.',
                    'content' => <<<'HTML'
<h3>Phạm vi giao hàng</h3>
<ul>
    <li>Toàn quốc</li>
    <li>Giao đến <strong>tận công trình, nhà máy, kho bãi</strong> theo yêu cầu khách hàng</li>
</ul>

<h3>Thời gian giao hàng</h3>
<table>
    <thead>
        <tr>
            <th>Khu vực</th>
            <th>Hàng có sẵn</th>
            <th>Hàng đặt trước</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>Hà Nội &amp; lân cận</td>
            <td>1–2 ngày làm việc</td>
            <td>Theo lịch nhập hàng</td>
        </tr>
        <tr>
            <td>Các tỉnh miền Bắc</td>
            <td>2–4 ngày làm việc</td>
            <td>Theo lịch nhập hàng</td>
        </tr>
        <tr>
            <td>Miền Trung &amp; Miền Nam</td>
            <td>3–5 ngày làm việc</td>
            <td>Theo lịch nhập hàng</td>
        </tr>
    </tbody>
</table>

<h3>Phí vận chuyển</h3>
<ul>
    <li><strong>Miễn phí vận chuyển</strong> cho đơn hàng đạt giá trị tối thiểu theo thỏa thuận</li>
    <li>Đơn hàng dưới mức tối thiểu: phí vận chuyển tính theo thực tế (cước vận chuyển + đóng gói)</li>
    <li>Hàng cồng kềnh, hàng kỹ thuật đặc biệt: báo phí vận chuyển riêng trước khi xác nhận đơn</li>
</ul>

<h3>Đóng gói &amp; Bảo quản hàng hóa</h3>
<ul>
    <li>Hàng được đóng gói <strong>theo tiêu chuẩn xuất xưởng</strong> của nhà sản xuất</li>
    <li>Sản phẩm nhạy cảm (tay vịn cao su, linh kiện điện tử) được gia cố thêm để tránh va đập và ảnh hưởng nhiệt độ trong quá trình vận chuyển</li>
    <li>Có biên bản bàn giao hàng hóa kèm theo mỗi lô hàng</li>
</ul>

<h3>Trách nhiệm trong vận chuyển</h3>
<ul>
    <li>Thành Khang chịu trách nhiệm với hàng hóa đến thời điểm <strong>bàn giao cho đơn vị vận chuyển</strong></li>
    <li>Khách hàng kiểm tra hàng ngay khi nhận; khiếu nại về hư hỏng/thiếu hàng trong quá trình vận chuyển cần được báo trong vòng <strong>24 giờ</strong> kể từ khi nhận hàng</li>
</ul>
HTML,
                ],
                'en' => [
                    'title' => 'Shipping Policy',
                    'slug' => 'shipping-policy',
                    'seo_slug' => 'shipping-policy',
                    'seo_meta_title' => 'Shipping Policy - Thanh Khang',
                    'seo_meta_description' => 'Thanh Khang Shipping Policy: nationwide delivery coverage, regional lead-time table, shipping fees, export packaging, and transit responsibilities.',
                    'content' => <<<'HTML'
<h3>Delivery Coverage</h3>
<ul>
    <li>Nationwide</li>
    <li>Direct delivery to <strong>project sites, factories, and warehouses</strong> as requested by customers</li>
</ul>

<h3>Delivery Timeframes</h3>
<table>
    <thead>
        <tr>
            <th>Region</th>
            <th>In-Stock Items</th>
            <th>Pre-Order Items</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>Hanoi &amp; Surrounding Areas</td>
            <td>1–2 business days</td>
            <td>According to import schedule</td>
        </tr>
        <tr>
            <td>Northern Provinces</td>
            <td>2–4 business days</td>
            <td>According to import schedule</td>
        </tr>
        <tr>
            <td>Central &amp; Southern Vietnam</td>
            <td>3–5 business days</td>
            <td>According to import schedule</td>
        </tr>
    </tbody>
</table>

<h3>Shipping Fees</h3>
<ul>
    <li><strong>Free shipping</strong> for orders meeting the agreed minimum order value</li>
    <li>Orders below the minimum threshold: shipping fee charged at actual cost (freight + packaging)</li>
    <li>Oversized or specialized technical cargo: shipping fees quoted separately prior to order confirmation</li>
</ul>

<h3>Packaging &amp; Cargo Protection</h3>
<ul>
    <li>Goods are packed according to the manufacturer's <strong>factory-export standards</strong></li>
    <li>Sensitive products (rubber handrails, electronic components) receive additional reinforcement to prevent impact damage and temperature effects during transit</li>
    <li>Each shipment is accompanied by a formal goods handover receipt</li>
</ul>

<h3>Transit Responsibility</h3>
<ul>
    <li>Thanh Khang is responsible for the goods up to the moment of <strong>handover to the shipping carrier</strong></li>
    <li>Customers should inspect goods immediately upon receipt; any claims regarding transit damage or shortages must be reported within <strong>24 hours</strong> of delivery</li>
</ul>
HTML,
                ],
            ],
            [
                'position' => 5,
                'status' => Policy::STATUS_ACTIVE,
                'alt_en_slugs' => ['return-exchange-policy'],
                'vi' => [
                    'title' => 'Chính sách đổi trả hàng',
                    'slug' => 'chinh-sach-doi-tra',
                    'seo_slug' => 'chinh-sach-doi-tra',
                    'seo_meta_title' => 'Chính sách đổi trả hàng - Thành Khang',
                    'seo_meta_description' => 'Điều kiện đổi trả, thời hạn yêu cầu, quy trình thực hiện trong 5–7 ngày làm việc và các trường hợp không áp dụng đổi trả tại Thành Khang.',
                    'content' => <<<'HTML'
<h3>Điều kiện đổi trả</h3>
<p>Thành Khang chấp nhận đổi/trả hàng trong các trường hợp sau:</p>
<ul>
    <li><strong>Hàng giao sai chủng loại, sai quy cách</strong> so với đơn hàng đã xác nhận</li>
    <li><strong>Hàng bị hư hỏng trong quá trình vận chuyển</strong> – có biên bản xác nhận khi nhận hàng</li>
    <li><strong>Hàng có lỗi nhà sản xuất</strong> – xác định trong quá trình kiểm tra nhập kho hoặc trong thời gian bảo hành</li>
</ul>

<h3>Thời hạn yêu cầu đổi trả</h3>
<ul>
    <li>Đổi/trả do giao sai, hư hỏng vận chuyển: trong vòng <strong>24 giờ</strong> kể từ khi nhận hàng</li>
    <li>Đổi/trả do lỗi nhà sản xuất: trong thời hạn bảo hành (12 tháng)</li>
</ul>

<h3>Quy trình thực hiện</h3>
<ol>
    <li>Khách hàng thông báo qua hotline hoặc email, kèm <strong>ảnh/video mô tả lỗi</strong> và chứng từ mua hàng</li>
    <li>Thành Khang xác nhận tiếp nhận trong vòng <strong>24 giờ</strong> và thống nhất phương án xử lý</li>
    <li>Khách hàng hoàn trả hàng (nguyên đai, nguyên kiện, đầy đủ phụ kiện kèm theo)</li>
    <li>Thành Khang <strong>đổi hàng mới</strong> hoặc <strong>hoàn tiền</strong> theo thỏa thuận trong vòng 5–7 ngày làm việc</li>
</ol>

<h3>Các trường hợp không áp dụng đổi trả</h3>
<ul>
    <li>Hàng đã được lắp đặt, sử dụng hoặc tác động kỹ thuật</li>
    <li>Hàng không còn nguyên vẹn bao bì gốc do lỗi của khách hàng</li>
    <li>Khách hàng tự ý đặt hàng sai thông số, sai model – không đúng với tư vấn kỹ thuật đã xác nhận</li>
    <li>Yêu cầu đổi trả vượt quá thời hạn quy định</li>
</ul>
HTML,
                ],
                'en' => [
                    'title' => 'Return & Exchange Policy',
                    'slug' => 'return-refund-policy',
                    'seo_slug' => 'return-refund-policy',
                    'seo_meta_title' => 'Return & Exchange Policy - Thanh Khang',
                    'seo_meta_description' => 'Thanh Khang Return & Exchange Policy: eligibility conditions, claim deadlines, 5–7 business day resolution workflow, and exclusions.',
                    'content' => <<<'HTML'
<h3>Return &amp; Exchange Eligibility</h3>
<p>Thanh Khang accepts returns or exchanges under the following circumstances:</p>
<ul>
    <li><strong>Wrong product type or incorrect specifications delivered</strong> compared to the confirmed purchase order</li>
    <li><strong>Goods damaged during transit</strong> – supported by a signed delivery inspection record upon receipt</li>
    <li><strong>Manufacturing defects</strong> – identified during incoming warehouse inspection or within the warranty period</li>
</ul>

<h3>Return Request Deadlines</h3>
<ul>
    <li>Returns/exchanges due to wrong delivery or transit damage: within <strong>24 hours</strong> of receipt</li>
    <li>Returns/exchanges due to manufacturing defects: within the warranty period (12 months)</li>
</ul>

<h3>Return Procedure</h3>
<ol>
    <li>Customer notifies Thanh Khang via hotline or email, attaching <strong>photos/videos of the defect</strong> and purchase documents</li>
    <li>Thanh Khang confirms receipt within <strong>24 hours</strong> and agrees on the resolution plan</li>
    <li>Customer returns the goods (intact seals, original packaging, and all accompanying accessories)</li>
    <li>Thanh Khang provides a <strong>new replacement</strong> or <strong>refund</strong> as agreed within 5–7 business days</li>
</ol>

<h3>Non-Returnable Cases</h3>
<ul>
    <li>Goods that have been installed, used, or technically altered</li>
    <li>Goods whose original packaging is damaged due to customer fault</li>
    <li>Orders placed independently by the customer with incorrect specifications or model numbers contrary to confirmed technical advice</li>
    <li>Return requests submitted past the prescribed deadline</li>
</ul>
HTML,
                ],
            ],
            [
                'position' => 6,
                'status' => Policy::STATUS_ACTIVE,
                'alt_en_slugs' => [],
                'vi' => [
                    'title' => 'Chính sách bảo mật thông tin',
                    'slug' => 'chinh-sach-bao-mat',
                    'seo_slug' => 'chinh-sach-bao-mat',
                    'seo_meta_title' => 'Chính sách bảo mật thông tin - Thành Khang',
                    'seo_meta_description' => 'Cam kết bảo vệ thông tin cá nhân và thông tin kinh doanh của khách hàng theo quy định pháp luật Việt Nam tại Thành Khang.',
                    'content' => <<<'HTML'
<p>Thành Khang cam kết bảo vệ thông tin cá nhân và thông tin kinh doanh của khách hàng theo đúng quy định pháp luật Việt Nam về bảo vệ dữ liệu cá nhân.</p>

<h3>Thông tin chúng tôi thu thập</h3>
<p>Chúng tôi chỉ thu thập các thông tin cần thiết cho việc cung cấp dịch vụ, bao gồm:</p>
<ul>
    <li>Thông tin liên hệ: họ tên, số điện thoại, email, địa chỉ doanh nghiệp</li>
    <li>Thông tin giao dịch: lịch sử đặt hàng, yêu cầu báo giá, hợp đồng</li>
    <li>Thông tin kỹ thuật: thông số thiết bị, yêu cầu kỹ thuật liên quan đến đơn hàng</li>
</ul>

<h3>Mục đích sử dụng thông tin</h3>
<p>Thông tin khách hàng được sử dụng <strong>chỉ</strong> cho các mục đích sau:</p>
<ul>
    <li>Xử lý đơn hàng, báo giá và cung cấp dịch vụ hỗ trợ kỹ thuật</li>
    <li>Liên hệ xác nhận đơn hàng, thông báo tiến độ giao hàng</li>
    <li>Cung cấp thông tin sản phẩm mới, chương trình hợp tác theo yêu cầu</li>
    <li>Tuân thủ nghĩa vụ pháp lý (kế toán, thuế, hải quan)</li>
</ul>

<h3>Cam kết bảo mật</h3>
<ul>
    <li><strong>Không bán, cho thuê hoặc chia sẻ</strong> thông tin khách hàng với bên thứ ba vì mục đích thương mại</li>
    <li>Thông tin chỉ được chia sẻ với đối tác vận chuyển, nhà máy sản xuất trong phạm vi cần thiết để thực hiện đơn hàng</li>
    <li>Hệ thống lưu trữ dữ liệu được bảo mật và kiểm soát truy cập nội bộ chặt chẽ</li>
</ul>

<h3>Quyền của khách hàng</h3>
<p>Khách hàng có quyền:</p>
<ul>
    <li><strong>Yêu cầu xem, chỉnh sửa</strong> thông tin cá nhân đang được lưu trữ</li>
    <li><strong>Yêu cầu xóa</strong> thông tin khi không còn nhu cầu giao dịch</li>
    <li><strong>Từ chối nhận</strong> thông tin tiếp thị bất kỳ lúc nào</li>
</ul>
<p>Để thực hiện các quyền trên, vui lòng liên hệ trực tiếp qua email hoặc hotline của công ty.</p>
<p><strong>Liên hệ về bảo mật thông tin:</strong> Email: <a href="mailto:info@dvktthanhkhang.vn">info@dvktthanhkhang.vn</a> | Hotline: <a href="tel:0967732665">0967732665</a></p>
HTML,
                ],
                'en' => [
                    'title' => 'Privacy Policy',
                    'slug' => 'privacy-policy',
                    'seo_slug' => 'privacy-policy',
                    'seo_meta_title' => 'Privacy Policy - Thanh Khang',
                    'seo_meta_description' => 'Thanh Khang Privacy Policy detailing our commitment to protecting customer personal and business data under Vietnamese data protection law.',
                    'content' => <<<'HTML'
<p>Thanh Khang is committed to protecting customers' personal and business information in full compliance with Vietnamese laws on personal data protection.</p>

<h3>Information We Collect</h3>
<p>We collect only the information necessary to provide our services, including:</p>
<ul>
    <li>Contact information: full name, phone number, email address, and business address</li>
    <li>Transaction information: order history, quotation requests, and contracts</li>
    <li>Technical information: equipment specifications and technical requirements related to orders</li>
</ul>

<h3>Purpose of Information Use</h3>
<p>Customer information is used <strong>solely</strong> for the following purposes:</p>
<ul>
    <li>Processing orders, preparing quotations, and providing technical support services</li>
    <li>Contacting customers to confirm orders and provide delivery progress updates</li>
    <li>Sharing information on new products and partnership programs upon request</li>
    <li>Complying with legal obligations (accounting, taxation, and customs)</li>
</ul>

<h3>Confidentiality Commitments</h3>
<ul>
    <li>We <strong>do not sell, lease, or share</strong> customer information with third parties for commercial purposes</li>
    <li>Information is shared only with logistics partners and manufacturing plants strictly as required to fulfill orders</li>
    <li>Our data storage systems are secured with strict internal access controls</li>
</ul>

<h3>Customer Rights</h3>
<p>Customers have the right to:</p>
<ul>
    <li><strong>Request access to or correction of</strong> stored personal information</li>
    <li><strong>Request deletion</strong> of information when no longer conducting transactions</li>
    <li><strong>Opt out of receiving</strong> marketing communications at any time</li>
</ul>
<p>To exercise these rights, please contact us directly via our company email or hotline.</p>
<p><strong>Privacy Contact:</strong> Email: <a href="mailto:info@dvktthanhkhang.vn">info@dvktthanhkhang.vn</a> | Hotline: <a href="tel:0967732665">0967732665</a></p>
HTML,
                ],
            ],
        ];
    }

    /**
     * Run the database seeds.
     * Safe, idempotent seeder matching existing records by slug (preserving policy IDs & slugs).
     *
     * @return void
     */
    public function run()
    {
        error_reporting(E_ALL & ~E_DEPRECATED);

        if (!Schema::hasTable('policies') || !Schema::hasTable('policy_translations')) {
            return;
        }

        $now = now();

        foreach (self::policiesData() as $data) {
            $slugVi = $data['vi']['slug'];
            $slugEn = $data['en']['slug'];
            $enSlugs = array_values(array_unique(array_merge([$slugEn], $data['alt_en_slugs'] ?? [])));

            // Match existing policy by VI slug first, then fallback to EN/legacy slugs.
            $existingTrans = DB::table('policy_translations')
                ->where('locale', 'vi')
                ->where('slug', $slugVi)
                ->first();

            if (!$existingTrans) {
                $existingTrans = DB::table('policy_translations')
                    ->where('locale', 'en')
                    ->whereIn('slug', $enSlugs)
                    ->first();
            }

            if ($existingTrans) {
                $policyId = $existingTrans->policy_id;
                DB::table('policies')->where('id', $policyId)->update([
                    'position' => $data['position'],
                    'status' => $data['status'],
                    'deleted_at' => null,
                    'updated_at' => $now,
                ]);
            } else {
                $policyId = DB::table('policies')->insertGetId([
                    'position' => $data['position'],
                    'status' => $data['status'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            // Upsert VI translation
            DB::table('policy_translations')->updateOrInsert(
                ['policy_id' => $policyId, 'locale' => 'vi'],
                [
                    'title' => $data['vi']['title'],
                    'slug' => $slugVi,
                    'seo_slug' => $data['vi']['seo_slug'],
                    'seo_meta_title' => $data['vi']['seo_meta_title'],
                    'seo_meta_description' => $data['vi']['seo_meta_description'],
                    'content' => $data['vi']['content'],
                ]
            );

            // Upsert EN translation
            DB::table('policy_translations')->updateOrInsert(
                ['policy_id' => $policyId, 'locale' => 'en'],
                [
                    'title' => $data['en']['title'],
                    'slug' => $slugEn,
                    'seo_slug' => $data['en']['seo_slug'],
                    'seo_meta_title' => $data['en']['seo_meta_title'],
                    'seo_meta_description' => $data['en']['seo_meta_description'],
                    'content' => $data['en']['content'],
                ]
            );
        }

        if (class_exists(Policy::class)) {
            Policy::clearPolicyCaches();
        } else {
            foreach (config('app.locales', ['vi', 'en']) as $locale) {
                Cache::forget('inertia_layout_shared_data_' . $locale);
                Cache::forget('policies_index_' . $locale);
            }
        }
    }
}
