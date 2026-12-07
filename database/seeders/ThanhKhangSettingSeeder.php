<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Config;

class ThanhKhangSettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Safe, idempotent seeder using updateOrInsert for B2B Thanh Khang settings.
     *
     * @return void
     */
    public function run()
    {
        error_reporting(E_ALL & ~E_DEPRECATED);

        $now = now();

        $businessSectors = [
            [
                'id' => 1,
                'title_vi' => 'Linh kiện & Phụ tùng Thang cuốn - Thang máy',
                'title_en' => 'Escalator & Elevator Spare Parts',
                'description_vi' => 'Cung cấp toàn diện tay vịn cao su/kháng khuẩn, xích bậc thang cuốn tải nặng, bánh xe, con lăn dẫn hướng và phụ tùng cơ khí thang cuốn chính hãng.',
                'description_en' => 'Comprehensive supply of rubber/antimicrobial handrails, heavy-duty escalator step chains, rollers, guide wheels, and OEM mechanical components.',
            ],
            [
                'id' => 2,
                'title_vi' => 'Hệ thống Băng tải & Xích tải Công nghiệp',
                'title_en' => 'Industrial Conveyor & Chain Systems',
                'description_vi' => 'Xích tải hành lý sân bay, hệ thống logistics kho vận thông minh, xích kẹp màng dây chuyền đóng gói, xích tấm inox và xích con lăn chịu lực cao.',
                'description_en' => 'Airport baggage handling chains, smart warehousing logistics systems, packaging line gripper chains, stainless tabletop and heavy roller chains.',
            ],
            [
                'id' => 3,
                'title_vi' => 'Giải pháp Tiết kiệm Điện & Quạt trần Công nghiệp BLDC',
                'title_en' => 'Industrial Energy-Saving Solutions & BLDC HVLS Fans',
                'description_vi' => 'Tư vấn và lắp đặt hệ thống quạt trần công nghiệp HVLS động cơ BLDC siêu tiết kiệm điện năng cho nhà xưởng, kho bãi và trung tâm thương mại.',
                'description_en' => 'Consulting and installation of energy-efficient BLDC motor HVLS industrial ceiling fans for manufacturing plants, warehouses, and commercial spaces.',
            ],
        ];

        $stepsVi = [
            [
                'number' => '01',
                'title' => 'Tiếp nhận yêu cầu',
                'title_en' => 'Technical Intake',
                'subtitle' => 'Tiếp nhận thông số & mã phụ tùng',
                'subtitle_en' => 'Part Number & Specs Survey',
                'description' => 'Khách hàng gửi mã phụ tùng, bản vẽ kỹ thuật hoặc thông số chi tiết cần thay thế. Kỹ sư Thành Khang tiếp nhận và phân tích yêu cầu kỹ thuật.',
                'description_en' => 'Clients provide part numbers, technical drawings, or physical dimensions. Our engineers review and verify technical specifications.',
                'client_prep' => 'Cung cấp mã phụ tùng, thông số kỹ thuật (bước xích, tải trọng, kích thước) hoặc hình ảnh linh kiện thực tế.',
                'client_prep_en' => 'Provide part numbers, dimensional drawings, pitch/tensile specs, or photos of existing components.',
                'clientPrep' => 'Cung cấp mã phụ tùng, thông số kỹ thuật (bước xích, tải trọng, kích thước) hoặc hình ảnh linh kiện thực tế.',
                'maker_action' => 'Kỹ sư kỹ thuật Thành Khang đối chiếu bản vẽ tiêu chuẩn công nghiệp, kiểm tra khả năng lắp ghép và tư vấn giải pháp tối ưu.',
                'maker_action_en' => 'Thanh Khang engineers cross-check industrial standards, verify dimensional fitment, and advise optimal part specifications.',
                'makerAction' => 'Kỹ sư kỹ thuật Thành Khang đối chiếu bản vẽ tiêu chuẩn công nghiệp, kiểm tra khả năng lắp ghép và tư vấn giải pháp tối ưu.',
                'deliverables' => 'Bản xác nhận thông số kỹ thuật & giải pháp phụ tùng phù hợp',
                'deliverables_en' => 'Technical verification datasheet & optimal part selection',
                'quality_standard' => 'Phản hồi trong 2-4 giờ làm việc, chính xác 100% theo tiêu chuẩn lắp ráp',
                'quality_standard_en' => 'Response within 2-4 hours, 100% dimensional accuracy',
                'isLast' => false,
            ],
            [
                'number' => '02',
                'title' => 'Báo giá kỹ thuật',
                'title_en' => 'Technical RFQ Quotation',
                'subtitle' => 'Báo giá minh bạch & tiến độ cung ứng',
                'subtitle_en' => 'Transparent Pricing & Lead Time',
                'description' => 'Thống nhất chủng loại vật liệu, tiêu chuẩn cơ khí và phương án giao nhận trước khi triển khai đơn hàng.',
                'description_en' => 'Align on metallurgy, industrial standards, and logistics options prior to commercial confirmation.',
                'client_prep' => 'Xác nhận số lượng đặt hàng, địa điểm công trình/nhà máy nhận hàng và yêu cầu hồ sơ CO/CQ nếu có.',
                'client_prep_en' => 'Confirm required quantities, delivery site, and compliance documentation requirements (CO/CQ).',
                'clientPrep' => 'Xác nhận số lượng đặt hàng, địa điểm công trình/nhà máy nhận hàng và yêu cầu hồ sơ CO/CQ nếu có.',
                'maker_action' => 'Lập bảng báo giá chi tiết, dự toán chi phí tối ưu theo số lượng B2B và cam kết tiến độ giao hàng chuẩn xác.',
                'maker_action_en' => 'Prepare detailed commercial quotation, tiered volume pricing, and committed delivery schedules.',
                'makerAction' => 'Lập bảng báo giá chi tiết, dự toán chi phí tối ưu theo số lượng B2B và cam kết tiến độ giao hàng chuẩn xác.',
                'deliverables' => 'Bảng báo giá RFQ chính thức & tiến độ cung ứng dự kiến',
                'deliverables_en' => 'Official B2B quotation & committed fulfillment schedule',
                'quality_standard' => 'Giá gốc nhà máy cạnh tranh nhất, minh bạch chi phí vận chuyển & thuế VAT',
                'quality_standard_en' => 'Competitive factory pricing, transparent freight & VAT terms',
                'isLast' => false,
            ],
            [
                'number' => '03',
                'title' => 'Ký kết hợp đồng',
                'title_en' => 'Contract & Order Confirmation',
                'subtitle' => 'Xác nhận đơn hàng & bảo lãnh cung ứng',
                'subtitle_en' => 'Formal Agreement & Procurement',
                'description' => 'Hoàn thiện thủ tục hợp đồng kinh tế, cam kết pháp lý về tiêu chuẩn chất lượng sản phẩm và bảo hành.',
                'description_en' => 'Finalize commercial sales contract with strict legal warranties on quality and delivery milestones.',
                'client_prep' => 'Cung cấp thông tin pháp nhân công ty, ký kết hợp đồng mua bán và thực hiện tạm ứng theo thỏa thuận.',
                'client_prep_en' => 'Provide legal corporate profile, execute purchase contract, and process initial deposit.',
                'clientPrep' => 'Cung cấp thông tin pháp nhân công ty, ký kết hợp đồng mua bán và thực hiện tạm ứng theo thỏa thuận.',
                'maker_action' => 'Phát hành hợp đồng mua bán B2B, lên lệnh xuất kho hoặc điều phối sản xuất theo đúng thông số đã chốt.',
                'maker_action_en' => 'Issue sales agreement, place warehouse dispatch orders or initiate specialized manufacturing.',
                'makerAction' => 'Phát hành hợp đồng mua bán B2B, lên lệnh xuất kho hoặc điều phối sản xuất theo đúng thông số đã chốt.',
                'deliverables' => 'Hợp đồng kinh tế B2B & kế hoạch giao hàng chi tiết',
                'deliverables_en' => 'Executed purchase contract & dispatch milestone schedule',
                'quality_standard' => 'Hợp đồng pháp lý rõ ràng, bảo vệ tối đa quyền lợi khách hàng doanh nghiệp',
                'quality_standard_en' => 'Transparent legal terms safeguarding customer interests',
                'isLast' => false,
            ],
            [
                'number' => '04',
                'title' => 'Kiểm định & Đóng gói',
                'title_en' => 'QC & Industrial Packaging',
                'subtitle' => 'Kiểm định QC nghiêm ngặt & đóng kiện công nghiệp',
                'subtitle_en' => 'Rigorous Inspection & Industrial Crating',
                'description' => 'Toàn bộ linh kiện được kiểm tra kích thước, tải trọng thử nghiệm, tra dầu bảo quản và đóng thùng kiện gỗ an toàn.',
                'description_en' => 'All components undergo dimensional verification, proof-load testing, anti-rust oiling, and heavy-duty wooden crating.',
                'client_prep' => 'Sắp xếp nhân sự hoặc kỹ thuật viên tiếp nhận hàng hóa tại công trình/nhà xưởng.',
                'client_prep_en' => 'Arrange receiving personnel or engineering staff at the job site or warehouse.',
                'clientPrep' => 'Sắp xếp nhân sự hoặc kỹ thuật viên tiếp nhận hàng hóa tại công trình/nhà xưởng.',
                'maker_action' => 'Kiểm tra chất lượng (QC) từng chi tiết, đóng gói chống sốc chống ẩm và hoàn thiện bộ chứng chỉ chất lượng CO/CQ.',
                'maker_action_en' => 'Perform QC checks, pack with moisture and shock protection, and prepare CO/CQ certificates.',
                'makerAction' => 'Kiểm tra chất lượng (QC) từng chi tiết, đóng gói chống sốc chống ẩm và hoàn thiện bộ chứng chỉ chất lượng CO/CQ.',
                'deliverables' => 'Kiện hàng nguyên đai nguyên kiện & bộ hồ sơ CO/CQ xuất xưởng',
                'deliverables_en' => 'Factory-sealed crates & complete certification dossier',
                'quality_standard' => 'Đạt 100% tiêu chuẩn xuất xưởng, bảo vệ hoàn hảo trong vận chuyển',
                'quality_standard_en' => '100% factory inspection pass rate, zero transit damage',
                'isLast' => false,
            ],
            [
                'number' => '05',
                'title' => 'Bàn giao & Bảo hành',
                'title_en' => 'Handover & Warranty Support',
                'subtitle' => 'Giao nhận tại chân công trình & hỗ trợ kỹ thuật',
                'subtitle_en' => 'Site Delivery & Technical Support',
                'description' => 'Bàn giao vật tư tại hiện trường, hướng dẫn lắp đặt căn chỉnh và kích hoạt chính sách bảo hành kỹ thuật chính hãng.',
                'description_en' => 'Site delivery, alignment and installation guidance, and activation of genuine technical warranty.',
                'client_prep' => 'Kiểm tra niêm phong, đối chiếu danh mục hàng hóa theo phiếu xuất kho và ký biên bản giao nhận.',
                'client_prep_en' => 'Inspect seals, verify packing list against delivery docket, and sign handover acceptance report.',
                'clientPrep' => 'Kiểm tra niêm phong, đối chiếu danh mục hàng hóa theo phiếu xuất kho và ký biên bản giao nhận.',
                'maker_action' => 'Giao hàng đúng hẹn, hướng dẫn kỹ thuật bảo trì định kỳ và sẵn sàng hỗ trợ kỹ thuật 24/7 khi vận hành.',
                'maker_action_en' => 'Deliver on schedule, provide preventive maintenance instructions, and deliver 24/7 engineering support.',
                'makerAction' => 'Giao hàng đúng hẹn, hướng dẫn kỹ thuật bảo trì định kỳ và sẵn sàng hỗ trợ kỹ thuật 24/7 khi vận hành.',
                'deliverables' => 'Biên bản nghiệm thu bàn giao & phiếu bảo hành chính hãng',
                'deliverables_en' => 'Acceptance handover protocol & official warranty certificate',
                'quality_standard' => 'Bảo hành 12 - 24 tháng chính hãng, hỗ trợ kỹ thuật trọn vòng đời sản phẩm',
                'quality_standard_en' => '12 to 24-month warranty, lifetime technical advisory',
                'isLast' => true,
            ],
        ];

        $stepsEn = array_map(function ($step) {
            return [
                'number' => $step['number'],
                'title' => $step['title_en'],
                'subtitle' => $step['subtitle_en'],
                'description' => $step['description_en'],
                'client_prep' => $step['client_prep_en'],
                'clientPrep' => $step['client_prep_en'],
                'maker_action' => $step['maker_action_en'],
                'makerAction' => $step['maker_action_en'],
                'deliverables' => $step['deliverables_en'],
                'quality_standard' => $step['quality_standard_en'],
                'isLast' => $step['isLast'],
            ];
        }, $stepsVi);

        $generalSettings = [
            'general_business_name' => 'Công ty TNHH Dịch vụ Kỹ thuật Thành Khang',
            'general_business_name_vi' => 'Công ty TNHH Dịch vụ Kỹ thuật Thành Khang',
            'general_business_name_en' => 'Thanh Khang Technical Services Co., Ltd',
            'company_name' => 'Công ty TNHH Dịch vụ Kỹ thuật Thành Khang',
            'company_name_en' => 'Thanh Khang Technical Services Co., Ltd',

            'general_site_name' => 'Thành Khang - Thiết bị công nghiệp & Phụ tùng thang cuốn',
            'general_site_name_vi' => 'Thành Khang - Thiết bị công nghiệp & Phụ tùng thang cuốn',
            'general_site_name_en' => 'Thanh Khang - Industrial Equipment & Escalator Spare Parts',
            'site_name' => 'Thành Khang - Thiết bị công nghiệp & Phụ tùng thang cuốn',
            'site_name_en' => 'Thanh Khang - Industrial Equipment & Escalator Spare Parts',

            'tax_code' => '0107621881',
            'general_tax_code' => '0107621881',

            'general_phone' => '0967732665',
            'phone' => '0967732665',
            'hotline' => '0967732665',

            'general_email' => 'info@dvktthanhkhang.vn',
            'email' => 'info@dvktthanhkhang.vn',

            'general_zalo' => 'https://zalo.me/42371340851284318',
            'zalo' => 'https://zalo.me/42371340851284318',
            'social_zalo' => 'https://zalo.me/42371340851284318',

            'general_address' => 'Tầng 25, Tòa nhà TNR, 54A Nguyễn Chí Thanh, Phường Láng Thượng, Quận Đống Đa, Hà Nội',
            'general_address_vi' => 'Tầng 25, Tòa nhà TNR, 54A Nguyễn Chí Thanh, Phường Láng Thượng, Quận Đống Đa, Hà Nội',
            'general_address_en' => '25th Floor, TNR Tower, 54A Nguyen Chi Thanh, Lang Thuong Ward, Dong Da District, Hanoi',
            'address' => 'Tầng 25, Tòa nhà TNR, 54A Nguyễn Chí Thanh, Phường Láng Thượng, Quận Đống Đa, Hà Nội',
            'address_en' => '25th Floor, TNR Tower, 54A Nguyen Chi Thanh, Lang Thuong Ward, Dong Da District, Hanoi',
            'headquarters_address' => 'Tầng 25, Tòa nhà TNR, 54A Nguyễn Chí Thanh, Phường Láng Thượng, Quận Đống Đa, Hà Nội',
            'headquarters_address_en' => '25th Floor, TNR Tower, 54A Nguyen Chi Thanh, Lang Thuong Ward, Dong Da District, Hanoi',

            'showroom_address' => 'NTT23, Khu Đô Thị Thống Nhất Complex, 82 Nguyễn Tuân, Phường Thanh Xuân Trung, Quận Thanh Xuân, Hà Nội',
            'showroom_address_en' => 'NTT23, Thong Nhat Complex, 82 Nguyen Tuan, Thanh Xuan Trung Ward, Thanh Xuan District, Hanoi',
            'office_address' => 'NTT23, Khu Đô Thị Thống Nhất Complex, 82 Nguyễn Tuân, Phường Thanh Xuân Trung, Quận Thanh Xuân, Hà Nội',
            'office_address_en' => 'NTT23, Thong Nhat Complex, 82 Nguyen Tuan, Thanh Xuan Trung Ward, Thanh Xuan District, Hanoi',

            'general_working_hours' => '08:00 - 17:30 (T2 - T6)',
            'general_working_hours_vi' => '08:00 - 17:30 (T2 - T6)',
            'general_working_hours_en' => '08:00 - 17:30 (Mon - Sat)',
            'working_hours' => '08:00 - 17:30 (T2 - T6)',
            'working_hours_en' => '08:00 - 17:30 (Mon - Sat)',

            'general_facebook' => 'https://www.facebook.com/thanhkhangtecsat',
            'facebook' => 'https://www.facebook.com/thanhkhangtecsat',
            'social_facebook' => 'https://www.facebook.com/thanhkhangtecsat',

            'process_steps' => json_encode($stepsVi, JSON_UNESCAPED_UNICODE),
            'process_steps_en' => json_encode($stepsEn, JSON_UNESCAPED_UNICODE),
            'steps' => json_encode($stepsVi, JSON_UNESCAPED_UNICODE),
            'steps_en' => json_encode($stepsEn, JSON_UNESCAPED_UNICODE),

            'business_sectors' => json_encode($businessSectors, JSON_UNESCAPED_UNICODE),
        ];

        $logoDefaults = [
            'general_logo' => '/assets/images/logo/logo-thanhkhang.png',
            'logo' => '/assets/images/logo/logo-thanhkhang.png',
        ];

        foreach ($logoDefaults as $logoKey => $defaultLogoPath) {
            $existingLogo = DB::table('settings')
                ->where('group', 'general')
                ->where('name', $logoKey)
                ->first();

            if (!$existingLogo || trim((string) ($existingLogo->val ?? '')) === '') {
                DB::table('settings')->updateOrInsert(
                    ['group' => 'general', 'name' => $logoKey],
                    [
                        'val' => $defaultLogoPath,
                        'updated_at' => $now,
                        'created_at' => $existingLogo->created_at ?? $now,
                    ]
                );
            }
        }

        foreach ($generalSettings as $name => $val) {
            $existing = DB::table('settings')
                ->where('group', 'general')
                ->where('name', $name)
                ->first();

            if (!$existing || trim((string) ($existing->val ?? '')) === '') {
                DB::table('settings')->updateOrInsert(
                    ['group' => 'general', 'name' => $name],
                    [
                        'val' => $val,
                        'updated_at' => $now,
                        'created_at' => $existing->created_at ?? $now,
                    ]
                );
            }
        }

        // Seed / Update 6 B2B Contact & Process FAQs into posts & post_translations (Tab 2)
        $faqs = [
            [
                'position' => 1,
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

        foreach ($faqs as $faqItem) {
            $position = $faqItem['position'];
            $post = \App\Models\Post\Post::updateOrCreate(
                [
                    'type' => \App\Models\Post\Post::TYPE_FAQ,
                    'position' => $position,
                ],
                [
                    'status' => \App\Models\Post\Post::STATUS_ACTIVE,
                    'published_at' => $now,
                    'is_home' => true,
                    'is_featured' => false,
                ]
            );

            foreach (['vi', 'en'] as $faqLocale) {
                $formattedAnswer = \App\Models\Post\Post::formatFaqAnswer($faqItem[$faqLocale]['answer']);
                DB::table('post_translations')->updateOrInsert(
                    [
                        'post_id' => $post->id,
                        'locale' => $faqLocale,
                    ],
                    [
                        'title' => $faqItem[$faqLocale]['question'],
                        'slug' => \Illuminate\Support\Str::slug('faq-b2b-' . $position . '-' . $faqLocale),
                        'description' => $formattedAnswer,
                        'content' => $faqItem[$faqLocale]['answer'],
                    ]
                );
            }
        }

        \App\Models\Post\Post::clearPostCaches();
        Config::clearBrandCaches();
    }
}
