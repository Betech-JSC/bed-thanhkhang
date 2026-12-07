<?php

namespace Database\Seeders;

use App\Models\Post\Post;
use App\Models\Product\ProductCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ThanhKhangProductFaqSeeder extends Seeder
{
    /**
     * Idempotent seeder for the 15 Chain Product FAQs (Tab 3: FAQ trang chi tiết sản phẩm).
     * Attaches them exclusively to Chain product categories (xich-*) so non-chain products
     * (Handrails, Escalator Wheels, BLDC Fans) do not display chain-specific FAQs.
     */
    public function run(): void
    {
        if (!Schema::hasTable('posts') || !Schema::hasTable('post_translations')) {
            return;
        }

        $now = now();
        $chainCategoryIds = $this->resolveChainCategoryIds();

        $faqs = [
            [
                'position' => 1,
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

        $hasPivotTable = Schema::hasTable('post_product_categories');

        foreach ($faqs as $faqItem) {
            $position = $faqItem['position'];
            $post = Post::updateOrCreate(
                [
                    'type' => Post::TYPE_PRODUCT_FAQ,
                    'position' => $position,
                ],
                [
                    'status' => Post::STATUS_ACTIVE,
                    'published_at' => $now,
                    'is_home' => false,
                    'is_featured' => false,
                ]
            );

            foreach (['vi', 'en'] as $faqLocale) {
                $formattedAnswer = Post::formatFaqAnswer($faqItem[$faqLocale]['answer']);
                DB::table('post_translations')->updateOrInsert(
                    [
                        'post_id' => $post->id,
                        'locale' => $faqLocale,
                    ],
                    [
                        'title' => $faqItem[$faqLocale]['question'],
                        'slug' => Str::slug('product-faq-xich-' . $position . '-' . $faqLocale),
                        'description' => $formattedAnswer,
                        'content' => $faqItem[$faqLocale]['answer'],
                    ]
                );
            }

            if ($hasPivotTable && !empty($chainCategoryIds)) {
                $post->faqProductCategories()->sync($chainCategoryIds);
            }
        }

        Post::clearPostCaches();
    }

    /**
     * Resolve top-level Chain product category IDs (e.g. xich-thang-cuon, xich-bai-do-xe,
     * xich-day-chuyen-dong-goi, xich-bang-tai-nhe, xich-bang-tai-hanh-ly-logistics).
     * Because ProductController::resolveProductFaqs() walks up parent_id ancestors,
     * linking the top-level xich-* categories automatically covers all nested chain leaves
     * while excluding non-chain siblings (tay-vin-thang-cuon, banh-xe-thang-cuon, quat-bldc).
     */
    protected function resolveChainCategoryIds(): array
    {
        if (!Schema::hasTable('product_categories') || !Schema::hasTable('product_category_translations')) {
            return [];
        }

        $matchedIds = DB::table('product_category_translations')
            ->where(function ($query) {
                $query->where('slug', 'like', 'xich-%')
                    ->orWhere('slug', 'like', '%-xich-%')
                    ->orWhere('seo_slug', 'like', 'xich-%')
                    ->orWhere('seo_slug', 'like', '%-xich-%');
            })
            ->pluck('product_category_id')
            ->map(static fn($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        if (empty($matchedIds)) {
            return [];
        }

        $categories = ProductCategory::query()
            ->whereIn('id', $matchedIds)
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
}
