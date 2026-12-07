<?php

use App\Models\Post\Post;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Self-contained, idempotent data migration syncing:
     * - Part A: 6 Contact & Process FAQs (Tab 2, type = FAQ, VI + EN) with anti-duplicate
     *   in-place matching against existing Production rows (new/old slugs, new/old VI & EN titles, position).
     * - Part B: 15 Chain Product FAQs (Tab 3, type = PRODUCT_FAQ, VI + EN) linked exclusively
     *   to Chain product categories (xich-*, excluding handrails/wheels/BLDC fans).
     * - Part C: Safe cache invalidation.
     */
    public function up(): void
    {
        if (!Schema::hasTable('posts') || !Schema::hasTable('post_translations')) {
            return;
        }

        $now = now();
        $today = $now->toDateString();

        DB::transaction(function () use ($now, $today) {
            $this->syncContactFaqs($now, $today);
            $this->syncChainProductFaqs($now, $today);
        });

        $this->clearRelatedCaches();
    }

    /**
     * Safe no-op: never destructively delete CMS content on rollback.
     */
    public function down(): void
    {
        // Intentionally left empty to protect live CMS FAQ content.
    }

    protected function syncContactFaqs($now, string $today): void
    {
        $contactFaqs = [
            [
                'position' => 1,
                'slug_base' => 'faq-b2b-1',
                'legacy_titles_vi' => [
                    'Tôi chưa có mã phụ tùng hoặc bản vẽ chính xác, Thành Khang có hỗ trợ khảo sát tại hiện trường không?',
                ],
                'legacy_titles_en' => [
                    'I do not have the exact part number or drawing yet, does Thanh Khang provide on-site technical surveys?',
                ],
                'vi' => [
                    'question' => 'Tôi chưa có mã phụ tùng hoặc bản vẽ chính xác, Thành Khang có hỗ trợ khảo sát tại hiện trường không?',
                    'answer' => '<p>Khi chưa có mã chính xác, quý khách có thể gửi ảnh thực tế của linh kiện cũ, thông số kích thước, điều kiện vận hành hoặc tên/model thiết bị qua form tư vấn, email hoặc Zalo để đội ngũ Thành Khang đối chiếu và đề xuất dòng vật tư tương thích.</p>',
                ],
                'en' => [
                    'question' => 'I do not have the exact part number or drawing yet. Can Thanh Khang assist with part identification or on-site assessment?',
                    'answer' => '<p>If you do not have the exact part number, you can send real photos of the existing component, dimensional measurements, operating conditions, or equipment brand/model via our consultation form, email, or Zalo so the Thanh Khang team can cross-reference and recommend compatible replacement parts.</p>',
                ],
            ],
            [
                'position' => 2,
                'slug_base' => 'faq-b2b-2',
                'legacy_titles_vi' => [
                    'Để nhận được bảng báo giá kỹ thuật (RFQ) nhanh và chính xác nhất, tôi cần cung cấp những thông tin gì?',
                ],
                'legacy_titles_en' => [
                    'What information should I provide to get the fastest and most accurate RFQ quotation?',
                ],
                'vi' => [
                    'question' => 'Để nhận được bảng báo giá kỹ thuật (RFQ) nhanh và chính xác nhất, tôi cần cung cấp những thông tin gì?',
                    'answer' => '<p>Để nhận báo giá nhanh và chuẩn xác cho tay vịn Semperit, xích thang cuốn, xích công nghiệp hoặc quạt công nghiệp, quý khách nên cung cấp:</p><ul><li>Tên/mã sản phẩm hoặc quy cách kích thước cần mua (hoặc thông số/ảnh/bản vẽ nếu cần đối chiếu mã thay thế)</li><li>Số lượng dự kiến và thời gian giao hàng mong muốn</li><li>Ngành/ứng dụng sử dụng (thang cuốn tại nhà ga, sân bay, trung tâm thương mại; dây chuyền sản xuất/đóng gói; đơn vị chế tạo máy hoặc công ty lắp đặt/bảo trì)</li><li>Thông tin liên hệ của doanh nghiệp</li></ul>',
                ],
                'en' => [
                    'question' => 'What information should I provide to receive a fast and accurate technical quotation (RFQ)?',
                    'answer' => '<p>To receive a fast and accurate quotation for Semperit handrails, escalator chains, industrial chains, or industrial fans, please provide:</p><ul><li>Product name/code or required dimensions and specifications (or technical parameters, photos, or drawings if replacement cross-referencing is needed)</li><li>Estimated quantity and desired delivery schedule</li><li>Industry/application (escalators in stations, airports, or shopping malls; production/packaging lines; machinery manufacturers; or installation/maintenance contractors)</li><li>Your company contact information</li></ul>',
                ],
            ],
            [
                'position' => 3,
                'slug_base' => 'faq-b2b-3',
                'legacy_titles_vi' => [
                    'Thành Khang có cung cấp phụ tùng thang cuốn, xích tải theo quy cách phi tiêu chuẩn hoặc custom không?',
                ],
                'legacy_titles_en' => [
                    'Does Thanh Khang supply non-standard or custom attachment chains and sprockets?',
                ],
                'vi' => [
                    'question' => 'Thành Khang có cung cấp phụ tùng thang cuốn, xích tải theo quy cách phi tiêu chuẩn hoặc custom không?',
                    'answer' => '<p>Với các quy cách đặc thù hoặc nhu cầu đặt hàng theo yêu cầu riêng, Thành Khang sẽ tiếp nhận thông số kỹ thuật, bản vẽ hoặc quy cách cụ thể để làm việc với nguồn cung chính hãng và báo rõ khả năng đáp ứng, tiến độ nhập khẩu cũng như điều kiện đặt hàng trước khi chốt đơn. Các dòng linh kiện thang cuốn (bao gồm tay vịn thang cuốn Semperit phân phối độc quyền tại Việt Nam), xích thang cuốn, xích công nghiệp và quạt công nghiệp đều được tư vấn quy cách rõ ràng ngay từ bước báo giá.</p>',
                ],
                'en' => [
                    'question' => 'Does Thanh Khang supply escalator spare parts and conveyor chains in non-standard or custom specifications?',
                    'answer' => '<p>For special specifications or custom-made requirements, Thanh Khang receives your technical parameters, drawings, or specific dimensions to coordinate directly with genuine manufacturers and clearly advise on feasibility, import lead times, and ordering terms prior to order confirmation. Escalator components (including Semperit escalator handrails exclusively distributed in Vietnam), escalator chains, industrial chains, and industrial fans are all clearly specified from the quotation stage.</p>',
                ],
            ],
            [
                'position' => 4,
                'slug_base' => 'faq-b2b-4',
                'legacy_titles_vi' => [
                    'Thời gian giao hàng và tiến độ cung ứng phụ tùng thường mất bao lâu?',
                ],
                'legacy_titles_en' => [
                    'What is the standard delivery timeline for industrial components and spare parts?',
                ],
                'vi' => [
                    'question' => 'Thời gian giao hàng và tiến độ cung ứng phụ tùng thường mất bao lâu?',
                    'answer' => '<p>Tiến độ giao hàng phụ thuộc vào từng mã vật tư và tình trạng kho tại thời điểm đặt hàng:</p><ul><li>Với các quy cách có sẵn trong kho, Thành Khang tiến hành xuất kho và giao hàng theo lịch thống nhất sau khi xác nhận đơn</li><li>Với các mặt hàng đặt nhập khẩu hoặc quy cách đặt trước, thời gian giao hàng được báo cụ thể theo từng lô hàng và tiến độ dự án trước khi đặt cọc/chốt PO</li></ul>',
                ],
                'en' => [
                    'question' => 'How long does spare parts delivery and supply lead time typically take?',
                    'answer' => '<p>Delivery lead time depends on the specific part code and warehouse availability at the time of ordering:</p><ul><li>For in-stock specifications, Thanh Khang dispatches and delivers according to the agreed schedule after order confirmation</li><li>For imported items or made-to-order specifications, delivery lead times are quoted specifically per shipment batch and project schedule prior to deposit/PO confirmation</li></ul>',
                ],
            ],
            [
                'position' => 5,
                'slug_base' => 'faq-b2b-5',
                'legacy_titles_vi' => [
                    'Sản phẩm do Thành Khang cung ứng có đầy đủ chứng chỉ CO/CQ và hóa đơn VAT không?',
                ],
                'legacy_titles_en' => [
                    'Do products supplied by Thanh Khang include complete CO/CQ certifications and VAT invoices?',
                ],
                'vi' => [
                    'question' => 'Sản phẩm do Thành Khang cung ứng có đầy đủ chứng chỉ CO/CQ và hóa đơn VAT không?',
                    'answer' => '<p>Có. Thành Khang cung cấp đầy đủ hóa đơn VAT và hồ sơ chứng từ CO/CQ tương ứng với từng lô hàng/đơn hàng theo thỏa thuận, hỗ trợ khách hàng hoàn tất thủ tục pháp lý, kiểm soát chất lượng và nghiệm thu thuận lợi.</p>',
                ],
                'en' => [
                    'question' => 'Do products supplied by Thanh Khang come with full CO/CQ certificates and VAT invoices?',
                    'answer' => '<p>Yes. Thanh Khang provides full VAT invoices and CO/CQ certification documents corresponding to each shipment or order as agreed, supporting customers with legal compliance, quality control, and smooth project handover.</p>',
                ],
            ],
            [
                'position' => 6,
                'slug_base' => 'faq-b2b-6',
                'legacy_titles_vi' => [
                    'Chính sách bảo hành và hỗ trợ kỹ thuật sau bàn giao như thế nào?',
                    'Chính sách bảo hành sau bàn giao như thế nào?',
                ],
                'legacy_titles_en' => [
                    'What is the warranty policy and technical support after delivery?',
                    'What is the warranty policy after delivery?',
                ],
                'vi' => [
                    'question' => 'Chính sách bảo hành sau bàn giao như thế nào?',
                    'answer' => '<p>Thành Khang áp dụng chính sách bảo hành vật tư theo tiêu chuẩn của nhà sản xuất/hãng cung cấp cho các lỗi thuộc về sản phẩm trong điều kiện sử dụng đúng quy cách.</p>',
                ],
                'en' => [
                    'question' => 'What is the warranty policy after delivery?',
                    'answer' => '<p>Thanh Khang applies a component warranty policy in accordance with the manufacturer/supplier\'s standards for product defects under proper operating and specification conditions.</p>',
                ],
            ],
        ];

        $claimedPostIds = [];
        $resolvedIdsByPosition = [];

        // Pass 1: Match existing Production Contact FAQ posts by slugs or exact VI/EN titles first
        // so rows with legacy slugs/titles (including Q6's old title) are updated in-place cleanly.
        foreach ($contactFaqs as $item) {
            $pos = $item['position'];
            $candidateSlugs = $this->buildContactCandidateSlugs($item);
            $candidateTitles = $this->buildCandidateTitles(
                $pos,
                array_merge([$item['vi']['question']], $item['legacy_titles_vi']),
                array_merge([$item['en']['question']], $item['legacy_titles_en'])
            );

            $postId = $this->findExistingPostBySlugsOrTitles(
                Post::TYPE_FAQ,
                $candidateSlugs,
                $candidateTitles,
                $claimedPostIds
            );

            if ($postId !== null) {
                $claimedPostIds[] = $postId;
                $resolvedIdsByPosition[$pos] = $postId;
            }
        }

        // Pass 2: For any item not matched by slug/title, fall back to unclaimed type=FAQ with same position;
        // otherwise create a new row. Then update/upsert posts & translations in-place.
        foreach ($contactFaqs as $item) {
            $pos = $item['position'];
            $postId = $resolvedIdsByPosition[$pos] ?? null;

            if ($postId === null) {
                $postId = $this->findExistingPostByPosition(Post::TYPE_FAQ, $pos, $claimedPostIds);
                if ($postId !== null) {
                    $claimedPostIds[] = $postId;
                }
            }

            if ($postId !== null) {
                $existingPost = DB::table('posts')->where('id', $postId)->first();
                DB::table('posts')
                    ->where('id', $postId)
                    ->update([
                        'type' => Post::TYPE_FAQ,
                        'status' => Post::STATUS_ACTIVE,
                        'position' => $pos,
                        'published_at' => $existingPost?->published_at ?: $today,
                        'is_home' => true,
                        'updated_at' => $now,
                    ]);
            } else {
                $postId = DB::table('posts')->insertGetId([
                    'type' => Post::TYPE_FAQ,
                    'status' => Post::STATUS_ACTIVE,
                    'position' => $pos,
                    'published_at' => $today,
                    'is_home' => true,
                    'is_featured' => false,
                    'view_count' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $claimedPostIds[] = $postId;
            }

            foreach (['vi', 'en'] as $locale) {
                $this->upsertTranslation(
                    $postId,
                    $locale,
                    $item[$locale]['question'],
                    $item['slug_base'] . '-' . $locale,
                    $item[$locale]['answer']
                );
            }
        }
    }

    protected function syncChainProductFaqs($now, string $today): void
    {
        $productFaqs = [
            [
                'position' => 1,
                'slug_key' => 'series-a-va-series-b',
                'vi' => [
                    'question' => 'Sự khác biệt giữa xích Series A và Series B là gì?',
                    'answer' => '<ul><li>Series A (tiêu chuẩn ANSI): Sử dụng phổ biến toàn cầu, kích thước các bộ phận tỷ lệ theo bước xích (ví dụ đường kính con lăn ≈ 5/8 bước xích), phù hợp cho xích bước lớn, nhiều dãy.</li><li>Series B (tiêu chuẩn BS): Phổ biến tại châu Âu và thị trường phụ tùng thay thế, kích thước con lăn/chốt lớn hơn, lực kéo đứt thường cao hơn. Ví dụ: 08B có lực kéo đứt cao hơn 08A.</li><li>Hai dòng không thể dùng thay thế cho nhau do kết cấu bánh răng xích (sprocket) khác nhau: bánh răng Series A phẳng, bánh răng Series B có phần lồi trên moay-ơ.</li></ul>',
                ],
                'en' => [
                    'question' => 'What is the difference between Series A and Series B chains?',
                    'answer' => '<ul><li>Series A (ANSI standard): Widely used worldwide, with component dimensions proportional to chain pitch (e.g., roller diameter ≈ 5/8 of pitch), well suited for large-pitch and multi-strand chains.</li><li>Series B (BS standard): Popular in Europe and the replacement parts market, featuring larger roller and pin dimensions and typically higher tensile strength. For example, 08B has a higher ultimate tensile strength than 08A.</li><li>The two series are not interchangeable due to different sprocket geometries: Series A sprockets have a flat profile, whereas Series B sprockets feature a raised hub/boss.</li></ul>',
                ],
            ],
            [
                'position' => 2,
                'slug_key' => 'chon-giua-series-a-va-series-b',
                'vi' => [
                    'question' => 'Cần cân nhắc yếu tố nào khi chọn giữa Series A và Series B?',
                    'answer' => '<p>Series A có độ bền má xích cao hơn, trong khi Series B có khả năng chống mài mòn tốt hơn. Nên lựa chọn dựa trên điều kiện vận hành thực tế.</p>',
                ],
                'en' => [
                    'question' => 'What factors should be considered when choosing between Series A and Series B?',
                    'answer' => '<p>Series A offers higher link plate strength, while Series B provides superior wear resistance. Selection should be based on actual operating conditions.</p>',
                ],
            ],
            [
                'position' => 3,
                'slug_key' => 'ma-xich-ansi-40-va-50-tuong-duong',
                'vi' => [
                    'question' => 'Mã xích ANSI 40 và 50 tương đương với mã nào theo hệ còn lại?',
                    'answer' => '<ul><li>ANSI 40 = 08A</li><li>ANSI 50 = 10A</li></ul>',
                ],
                'en' => [
                    'question' => 'What are the equivalent designations for ANSI 40 and 50 chains in the metric/ISO system?',
                    'answer' => '<ul><li>ANSI 40 = 08A</li><li>ANSI 50 = 10A</li></ul>',
                ],
            ],
            [
                'position' => 4,
                'slug_key' => 'cac-loai-mat-xich-pho-bien-va-ung-dung',
                'vi' => [
                    'question' => 'Các loại mắt xích phổ biến và ứng dụng?',
                    'answer' => '<ul><li>CL: Mắt xích tiêu chuẩn (không ký hiệu đặc biệt)</li><li>GL: Mắt xích chốt chẻ (tháo lắp được)</li><li>OL: Mắt xích lệch/mắt xích lẻ (dùng cho xích có số mắt lẻ)</li><li>OFD: Mắt xích chuyển tiếp đặc biệt (không tháo lắp, dùng cho mối nối chịu lực cao)</li></ul>',
                ],
                'en' => [
                    'question' => 'What are the common types of connecting links and their applications?',
                    'answer' => '<ul><li>CL: Standard connecting link (no special suffix)</li><li>GL: Cotter pin connecting link (detachable for assembly/disassembly)</li><li>OL: Offset link / half link (used for chains with an odd number of pitches)</li><li>OFD: Special heavy-duty offset/transition link (non-detachable, designed for high-load joints)</li></ul>',
                ],
            ],
            [
                'position' => 5,
                'slug_key' => 'vat-lieu-thuong-dung-cho-ma-xich',
                'vi' => [
                    'question' => 'Vật liệu thường dùng cho má xích (chain plate) là gì?',
                    'answer' => '<p>Thép 45, 40Mn, 45Mn, 40Cr, 42CrMo, 35CrMn, 50CrMo, 50CrV và thép không gỉ (inox).</p>',
                ],
                'en' => [
                    'question' => 'What materials are commonly used for chain plates?',
                    'answer' => '<p>45 steel, 40Mn, 45Mn, 40Cr, 42CrMo, 35CrMn, 50CrMo, 50CrV, and stainless steel.</p>',
                ],
            ],
            [
                'position' => 6,
                'slug_key' => 'cac-dang-phoi-ma-xich-pho-bien',
                'vi' => [
                    'question' => 'Các dạng phôi má xích phổ biến?',
                    'answer' => '<p>Thép tấm cán nóng, thép dải cán nguội, thép dẹt cán nóng, thép dẹt kéo nguội và thép tròn.</p>',
                ],
                'en' => [
                    'question' => 'What are the common raw material stock forms for chain plates?',
                    'answer' => '<p>Hot-rolled steel sheet, cold-rolled steel strip, hot-rolled flat steel, cold-drawn flat steel, and round steel bar.</p>',
                ],
            ],
            [
                'position' => 7,
                'slug_key' => 'phan-loai-hinh-dang-ma-xich',
                'vi' => [
                    'question' => 'Phân loại hình dạng má xích?',
                    'answer' => '<p>Loại phẳng, loại uốn (ví dụ: hình chữ L, hình chữ U, loại OL).</p>',
                ],
                'en' => [
                    'question' => 'How are chain plate shapes classified?',
                    'answer' => '<p>Flat type and bent/formed type (e.g., L-shaped, U-shaped, and offset link OL plates).</p>',
                ],
            ],
            [
                'position' => 8,
                'slug_key' => 'do-chinh-xac-gia-cong-va-dung-sai-chieu-dai-xich',
                'vi' => [
                    'question' => 'Độ chính xác gia công má xích ảnh hưởng thế nào đến hiệu năng? Dung sai chiều dài xích cho phép là bao nhiêu?',
                    'answer' => '<p>Độ chính xác ảnh hưởng đến sai số bước xích và chiều dài xích. Dung sai chiều dài xích cho phép là 0–0,15% hoặc 0–0,3%. Các yếu tố ảnh hưởng chính: khoảng cách lỗ trên má xích, đường kính chốt, kích thước bạc (bushing) và độ đồng tâm của con lăn.</p>',
                ],
                'en' => [
                    'question' => 'How does chain plate machining precision affect performance? What is the allowable chain length tolerance?',
                    'answer' => '<p>Machining precision directly affects pitch accuracy and overall chain length deviation. The allowable chain length tolerance is 0–0.15% or 0–0.3%. Key influencing factors include link plate hole center distance, pin diameter, bushing dimensions, and roller concentricity.</p>',
                ],
            ],
            [
                'position' => 9,
                'slug_key' => 'phuong-phap-gia-cong-nguoi-duc-va-ren-ma-xich',
                'vi' => [
                    'question' => 'Các phương pháp gia công nguội cho má xích? Có giới hạn gì với đúc và rèn không?',
                    'answer' => '<p>Gia công nguội gồm: dập (uốn nguội hoặc uốn nóng), cắt laser và gia công cơ khí. Phương pháp đúc thường không được chấp nhận; rèn được xem xét theo từng trường hợp cụ thể.</p>',
                ],
                'en' => [
                    'question' => 'What cold-working methods are used for chain plates? Are there limitations on casting and forging?',
                    'answer' => '<p>Cold-working methods include stamping (cold bending or hot bending), laser cutting, and mechanical machining. Casting is generally not accepted; forging is evaluated on a case-by-case basis.</p>',
                ],
            ],
            [
                'position' => 10,
                'slug_key' => 'xu-ly-be-mat-ma-xich-ma-kem-va-niken-hoa-hoc',
                'vi' => [
                    'question' => 'Các phương pháp xử lý bề mặt cho má xích? Ưu nhược điểm giữa mạ kẽm và mạ niken hoá học?',
                    'answer' => '<ul><li>Các phương pháp gồm: phun bi, oxit đen (black oxide), Dacromet, mạ kẽm nhúng nóng, mạ crôm cứng, mạ niken hoá học, phosphat hoá và sơn epoxy.</li><li>Mạ kẽm có thể gây giòn hoá vật liệu.</li><li>Mạ niken hoá học chống bong tróc tốt nhưng độ bóng thấp.</li></ul>',
                ],
                'en' => [
                    'question' => 'What surface treatments are available for chain plates? What are the pros and cons of zinc plating versus electroless nickel plating?',
                    'answer' => '<ul><li>Common treatments include shot blasting/peening, black oxide, Dacromet, hot-dip galvanizing, hard chrome plating, electroless nickel plating, phosphating, and epoxy coating.</li><li>Zinc plating can cause hydrogen embrittlement of the material.</li><li>Electroless nickel plating offers strong peeling resistance but has a lower surface gloss.</li></ul>',
                ],
            ],
            [
                'position' => 11,
                'slug_key' => 'vat-lieu-va-phoi-bac-bushing',
                'vi' => [
                    'question' => 'Vật liệu và phôi dùng cho bạc (bushing) khi lựa chọn/tuỳ chỉnh xích?',
                    'answer' => '<p>Vật liệu: thép carbon thấp (10/20/20Mn), thép 35 và 40Cr (cho xích tải nặng). Phôi: dây dẹt kéo nguội (cán) hoặc ống ép đùn nguội.</p>',
                ],
                'en' => [
                    'question' => 'What materials and stock forms are used for bushings when selecting or customizing chains?',
                    'answer' => '<p>Materials: low-carbon steel (10/20/20Mn), 35 steel, and 40Cr (for heavy-duty chains). Stock forms: cold-drawn (rolled) flat wire or cold-extruded seamless tubing.</p>',
                ],
            ],
            [
                'position' => 12,
                'slug_key' => 'hinh-dang-va-xu-ly-be-mat-bac-bushing',
                'vi' => [
                    'question' => 'Hình dạng và xử lý bề mặt của bạc (bushing)?',
                    'answer' => '<p>Hình dạng: thường là hình trụ. Bề mặt: thường chỉ phun bi; các xử lý khác ít được áp dụng.</p>',
                ],
                'en' => [
                    'question' => 'What are the typical shape and surface treatment of bushings?',
                    'answer' => '<p>Shape: typically cylindrical. Surface treatment: usually shot blasting only; other surface treatments are rarely applied.</p>',
                ],
            ],
            [
                'position' => 13,
                'slug_key' => 'vat-lieu-con-lan-roller-xich-co-lon',
                'vi' => [
                    'question' => 'Vật liệu dùng cho con lăn (roller) của xích cỡ lớn?',
                    'answer' => '<p>Thường được làm từ thép carbon thấp.</p>',
                ],
                'en' => [
                    'question' => 'What material is used for rollers in large-size chains?',
                    'answer' => '<p>They are typically made from low-carbon steel.</p>',
                ],
            ],
            [
                'position' => 14,
                'slug_key' => 'vat-lieu-khuyen-nghi-cho-chot-pin-xich',
                'vi' => [
                    'question' => 'Vật liệu khuyến nghị cho chốt (pin) khi tuỳ chỉnh xích?',
                    'answer' => '<p>Thép 55CrSi được ưu tiên nhờ đặc tính tổng hợp vượt trội.</p>',
                ],
                'en' => [
                    'question' => 'What is the recommended pin material for custom chains?',
                    'answer' => '<p>55CrSi alloy steel is preferred for its superior overall mechanical properties.</p>',
                ],
            ],
            [
                'position' => 15,
                'slug_key' => 'bo-phan-xich-bat-buoc-xu-ly-nhiet',
                'vi' => [
                    'question' => 'Những bộ phận nào của xích bắt buộc phải qua xử lý nhiệt? Khi nào má xích có thể bỏ qua công đoạn này?',
                    'answer' => '<p>Chốt, bạc và con lăn bắt buộc phải qua xử lý nhiệt. Má xích có thể bỏ qua xử lý nhiệt nếu đáp ứng đủ yêu cầu về độ bền — thường áp dụng cho xích băng tải cỡ lớn và xích thang cuốn.</p>',
                ],
                'en' => [
                    'question' => 'Which chain components must undergo heat treatment? When can chain plates omit heat treatment?',
                    'answer' => '<p>Pins, bushings, and rollers must undergo heat treatment. Chain plates may omit heat treatment if they already meet strength requirements — typically applicable to large-size conveyor chains and escalator chains.</p>',
                ],
            ],
        ];

        $chainCategoryIds = $this->resolveChainCategoryIds();
        $hasPivotTable = Schema::hasTable('post_product_categories');
        $claimedPostIds = [];

        foreach ($productFaqs as $item) {
            $pos = $item['position'];
            $slugVi = 'faq-xich-' . $pos . '-' . $item['slug_key'];
            $slugEn = 'faq-xich-' . $pos . '-' . $item['slug_key'] . '-en';

            $candidateSlugs = array_values(array_unique(array_filter([
                $slugVi,
                $slugEn,
                'faq-xich-' . $pos . '-vi',
                'faq-xich-' . $pos . '-en',
                'product-faq-xich-' . $pos . '-vi',
                'product-faq-xich-' . $pos . '-en',
                Str::slug($item['vi']['question']),
                Str::slug($item['en']['question']),
            ])));

            $candidateTitles = $this->buildCandidateTitles(
                $pos,
                [$item['vi']['question']],
                [$item['en']['question']]
            );

            $postId = $this->findExistingPostBySlugsOrTitles(
                Post::TYPE_PRODUCT_FAQ,
                $candidateSlugs,
                $candidateTitles,
                $claimedPostIds
            );

            if ($postId === null) {
                $postId = $this->findExistingPostByPosition(Post::TYPE_PRODUCT_FAQ, $pos, $claimedPostIds);
            }

            if ($postId !== null) {
                $existingPost = DB::table('posts')->where('id', $postId)->first();
                DB::table('posts')
                    ->where('id', $postId)
                    ->update([
                        'type' => Post::TYPE_PRODUCT_FAQ,
                        'status' => Post::STATUS_ACTIVE,
                        'position' => $pos,
                        'published_at' => $existingPost?->published_at ?: $today,
                        'is_home' => false,
                        'updated_at' => $now,
                    ]);
            } else {
                $postId = DB::table('posts')->insertGetId([
                    'type' => Post::TYPE_PRODUCT_FAQ,
                    'status' => Post::STATUS_ACTIVE,
                    'position' => $pos,
                    'published_at' => $today,
                    'is_home' => false,
                    'is_featured' => false,
                    'view_count' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $claimedPostIds[] = $postId;

            $this->upsertTranslation(
                $postId,
                'vi',
                $item['vi']['question'],
                $slugVi,
                $item['vi']['answer']
            );
            $this->upsertTranslation(
                $postId,
                'en',
                $item['en']['question'],
                $slugEn,
                $item['en']['answer']
            );

            if ($hasPivotTable && !empty($chainCategoryIds)) {
                foreach ($chainCategoryIds as $catId) {
                    DB::table('post_product_categories')->updateOrInsert(
                        [
                            'post_id' => $postId,
                            'product_category_id' => $catId,
                        ],
                        []
                    );
                }
            }
        }
    }

    protected function buildContactCandidateSlugs(array $item): array
    {
        $pos = $item['position'];
        $slugs = [
            $item['slug_base'] . '-vi',
            $item['slug_base'] . '-en',
            Str::slug('faq-b2b-' . $pos . '-' . $item['vi']['question']),
            Str::slug('faq-b2b-' . $pos . '-' . $item['en']['question']),
            Str::slug($item['vi']['question']),
            Str::slug($item['en']['question']),
        ];

        foreach ($item['legacy_titles_vi'] as $legacyVi) {
            $slugs[] = Str::slug('faq-b2b-' . $pos . '-' . $legacyVi);
            $slugs[] = Str::slug($legacyVi);
        }

        foreach ($item['legacy_titles_en'] as $legacyEn) {
            $slugs[] = Str::slug('faq-b2b-' . $pos . '-' . $legacyEn);
            $slugs[] = Str::slug($legacyEn);
        }

        return array_values(array_unique(array_filter($slugs)));
    }

    protected function buildCandidateTitles(int $position, array $viTitles, array $enTitles): array
    {
        $titles = [];
        foreach (array_merge($viTitles, $enTitles) as $title) {
            $trimmed = trim($title);
            if ($trimmed === '') {
                continue;
            }
            $titles[] = $trimmed;
            $titles[] = $position . '. ' . $trimmed;
        }

        return array_values(array_unique($titles));
    }

    protected function findExistingPostBySlugsOrTitles(
        string $type,
        array $candidateSlugs,
        array $candidateTitles,
        array $excludePostIds
    ): ?int {
        if (!empty($candidateSlugs)) {
            $bySlug = DB::table('post_translations as pt')
                ->join('posts as p', 'p.id', '=', 'pt.post_id')
                ->where('p.type', $type)
                ->whereNull('p.deleted_at')
                ->when(!empty($excludePostIds), fn($q) => $q->whereNotIn('p.id', $excludePostIds))
                ->where(function ($q) use ($candidateSlugs) {
                    $q->whereIn('pt.slug', $candidateSlugs)
                        ->orWhereIn('pt.seo_slug', $candidateSlugs);
                })
                ->orderBy('p.id', 'asc')
                ->value('p.id');

            if ($bySlug !== null) {
                return (int) $bySlug;
            }
        }

        if (!empty($candidateTitles)) {
            $byTitle = DB::table('post_translations as pt')
                ->join('posts as p', 'p.id', '=', 'pt.post_id')
                ->where('p.type', $type)
                ->whereNull('p.deleted_at')
                ->when(!empty($excludePostIds), fn($q) => $q->whereNotIn('p.id', $excludePostIds))
                ->whereIn('pt.title', $candidateTitles)
                ->orderBy('p.id', 'asc')
                ->value('p.id');

            if ($byTitle !== null) {
                return (int) $byTitle;
            }
        }

        return null;
    }

    protected function findExistingPostByPosition(string $type, int $position, array $excludePostIds): ?int
    {
        $postId = DB::table('posts')
            ->where('type', $type)
            ->where('position', $position)
            ->whereNull('deleted_at')
            ->when(!empty($excludePostIds), fn($q) => $q->whereNotIn('id', $excludePostIds))
            ->orderBy('id', 'asc')
            ->value('id');

        return $postId !== null ? (int) $postId : null;
    }

    protected function upsertTranslation(
        int $postId,
        string $locale,
        string $title,
        string $preferredSlug,
        string $htmlAnswer
    ): void {
        $existing = DB::table('post_translations')
            ->where('post_id', $postId)
            ->where('locale', $locale)
            ->first();

        $resolvedSlug = $preferredSlug;
        $slugCollision = DB::table('post_translations')
            ->where('locale', $locale)
            ->where('slug', $preferredSlug)
            ->where('post_id', '!=', $postId)
            ->exists();

        if ($slugCollision) {
            if ($existing && !empty($existing->slug)) {
                $resolvedSlug = $existing->slug;
            } else {
                $resolvedSlug = $preferredSlug . '-' . $postId;
            }
        }

        $plainAnswer = Post::formatFaqAnswer($htmlAnswer);

        DB::table('post_translations')->updateOrInsert(
            [
                'post_id' => $postId,
                'locale' => $locale,
            ],
            [
                'title' => $title,
                'slug' => $resolvedSlug,
                'description' => $plainAnswer,
                'content' => $htmlAnswer,
            ]
        );
    }

    protected function resolveChainCategoryIds(): array
    {
        if (
            !Schema::hasTable('product_categories')
            || !Schema::hasTable('product_category_translations')
        ) {
            return [];
        }

        $excludedSlugs = [
            'tay-vin-thang-cuon',
            'banh-xe-thang-cuon',
            'quat-bldc',
            'giai-phap-tiet-kiem-dien',
            'escalator-handrails',
            'escalator-rollers-and-wheels',
            'bldc-industrial-fans',
            'energy-saving-solutions',
        ];

        $excludedCategoryIds = DB::table('product_category_translations')
            ->where(function ($q) use ($excludedSlugs) {
                $q->whereIn('slug', $excludedSlugs)
                    ->orWhereIn('seo_slug', $excludedSlugs);
            })
            ->pluck('product_category_id')
            ->map(static fn($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $matchedIds = DB::table('product_category_translations as pct')
            ->join('product_categories as pc', 'pc.id', '=', 'pct.product_category_id')
            ->whereNull('pc.deleted_at')
            ->when(!empty($excludedCategoryIds), fn($q) => $q->whereNotIn('pc.id', $excludedCategoryIds))
            ->where(function ($q) {
                $q->where('pct.slug', 'like', 'xich-%')
                    ->orWhere('pct.slug', 'like', '%-xich-%')
                    ->orWhere('pct.seo_slug', 'like', 'xich-%')
                    ->orWhere('pct.seo_slug', 'like', '%-xich-%');
            })
            ->pluck('pc.id')
            ->map(static fn($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        if (empty($matchedIds)) {
            return [];
        }

        $categories = DB::table('product_categories')
            ->whereIn('id', $matchedIds)
            ->whereNull('deleted_at')
            ->get(['id', 'parent_id']);

        $matchedLookup = array_fill_keys($matchedIds, true);
        $topChainIds = [];

        foreach ($categories as $cat) {
            $parentId = (int) ($cat->parent_id ?? 0);
            if ($parentId <= 0 || !isset($matchedLookup[$parentId])) {
                $topChainIds[] = (int) $cat->id;
            }
        }

        return array_values(array_unique(!empty($topChainIds) ? $topChainIds : $matchedIds));
    }

    protected function clearRelatedCaches(): void
    {
        try {
            Post::clearPostCaches();
        } catch (\Throwable $e) {
            // Safe ignore if cache store is unavailable during migration
        }

        try {
            $locales = config('app.locales', ['vi', 'en']);
            foreach ($locales as $locale) {
                Cache::forget('agencies_index_' . $locale);
                Cache::forget('contact_index_' . $locale);
                Cache::forget('process_index_' . $locale);
                Cache::forget('frontend_faqs_' . $locale);
                Cache::forget('inertia_layout_shared_data_' . $locale);
                Cache::forget('products_index_' . $locale);
            }
        } catch (\Throwable $e) {
            // Safe ignore
        }
    }
};
