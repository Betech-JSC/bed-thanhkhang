<?php

use App\Models\Product\Product;
use App\Services\ProductSearchService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Idempotent backfill of `product_translations.application_industry` (VI & EN)
     * for the 103 chain products from `DANH MỤC SẢN PHẨM - TỔNG HỢP (UPDATE 9.12.26).xlsx`.
     *
     * Safe guards:
     * - ONLY fills rows where `application_industry` is NULL or blank (never overwrites manual CMS edits).
     * - Leaves `CSM`, `SBR`, `Hybrid` (3 Semperit handrails, blank sheet in Excel) untouched (NULL).
     */
    public function up(): void
    {
        if (
            !Schema::hasTable('products')
            || !Schema::hasTable('product_translations')
            || !Schema::hasColumn('product_translations', 'application_industry')
        ) {
            return;
        }

        $mappings = [
            'LT40-1' => [
                'alt_skus' => [],
                'slugs' => ['xich-bai-do-xe-lap-the-lt40-1', 'multi-level-car-parking-chain-lt40-1'],
                'vi' => 'Xích thang nâng ô tô',
                'en' => 'Car Parking Lift Chains',
            ],
            'LT80-1' => [
                'alt_skus' => [],
                'slugs' => ['xich-bai-do-xe-lap-the-lt80-1', 'multi-level-car-parking-chain-lt80-1'],
                'vi' => 'Xích thang nâng ô tô',
                'en' => 'Car Parking Lift Chains',
            ],
            'LT80-2' => [
                'alt_skus' => [],
                'slugs' => ['xich-bai-do-xe-lap-the-lt80-2', 'multi-level-car-parking-chain-lt80-2'],
                'vi' => 'Xích thang nâng ô tô',
                'en' => 'Car Parking Lift Chains',
            ],
            'LT100-1' => [
                'alt_skus' => [],
                'slugs' => ['xich-bai-do-xe-lap-the-lt100-1', 'multi-level-car-parking-chain-lt100-1'],
                'vi' => 'Xích thang nâng ô tô',
                'en' => 'Car Parking Lift Chains',
            ],
            'LT100-2' => [
                'alt_skus' => [],
                'slugs' => ['xich-bai-do-xe-lap-the-lt100-2', 'multi-level-car-parking-chain-lt100-2'],
                'vi' => 'Xích thang nâng ô tô',
                'en' => 'Car Parking Lift Chains',
            ],
            'LT100-3' => [
                'alt_skus' => [],
                'slugs' => ['xich-bai-do-xe-lap-the-lt100-3', 'multi-level-car-parking-chain-lt100-3'],
                'vi' => 'Xích thang nâng ô tô',
                'en' => 'Car Parking Lift Chains',
            ],
            'LT120-1' => [
                'alt_skus' => [],
                'slugs' => ['xich-bai-do-xe-lap-the-lt120-1', 'multi-level-car-parking-chain-lt120-1'],
                'vi' => 'Xích thang nâng ô tô',
                'en' => 'Car Parking Lift Chains',
            ],
            'LTAL666' => [
                'alt_skus' => [],
                'slugs' => ['xich-bai-do-xe-tuan-hoan-dung-ltal666', 'vertical-circulation-parking-chain-ltal666'],
                'vi' => 'Xích thang nâng ô tô',
                'en' => 'Car Parking Lift Chains',
            ],
            '40SB' => [
                'alt_skus' => [],
                'slugs' => ['xich-cong-40sb', 'side-bow-conveyor-chain-40sb'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            '43SB' => [
                'alt_skus' => [],
                'slugs' => ['xich-cong-43sb', 'side-bow-conveyor-chain-43sb'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            '50SB' => [
                'alt_skus' => [],
                'slugs' => ['xich-cong-50sb', 'side-bow-conveyor-chain-50sb'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            '60SB' => [
                'alt_skus' => [],
                'slugs' => ['xich-cong-60sb', 'side-bow-conveyor-chain-60sb'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            '63SB' => [
                'alt_skus' => [],
                'slugs' => ['xich-cong-63sb', 'side-bow-conveyor-chain-63sb'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            '80SB' => [
                'alt_skus' => [],
                'slugs' => ['xich-cong-80sb', 'side-bow-conveyor-chain-80sb'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            '08BSB' => [
                'alt_skus' => [],
                'slugs' => ['xich-cong-08bsb', 'side-bow-conveyor-chain-08bsb'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            '08BSBF1' => [
                'alt_skus' => [],
                'slugs' => ['xich-cong-08bsbf1', 'side-bow-conveyor-chain-08bsbf1'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            '10BSB' => [
                'alt_skus' => [],
                'slugs' => ['xich-cong-10bsb', 'side-bow-conveyor-chain-10bsb'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            '12BSB' => [
                'alt_skus' => [],
                'slugs' => ['xich-cong-12bsb', 'side-bow-conveyor-chain-12bsb'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            '16BSB' => [
                'alt_skus' => [],
                'slugs' => ['xich-cong-16bsb', 'side-bow-conveyor-chain-16bsb'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            'C2050SB' => [
                'alt_skus' => [],
                'slugs' => ['xich-cong-c2050sb', 'side-bow-conveyor-chain-c2050sb'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            'SPC9.525' => [
                'alt_skus' => [],
                'slugs' => ['xich-chong-cong-spc9-525', 'anti-side-bow-conveyor-chain-spc9-525'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            'SPC12.65' => [
                'alt_skus' => [],
                'slugs' => ['xich-day-cua-so-spc12-65-thep-khong-gi', 'anti-side-bow-window-push-chain-spc12-65-stainless-steel'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            'SPC12.65a' => [
                'alt_skus' => [],
                'slugs' => ['xich-day-cua-so-spc12-65a', 'anti-side-bow-window-push-chain-spc12-65a'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            '40HP' => [
                'alt_skus' => [],
                'slugs' => ['xich-chot-rong-40hp', 'hollow-pin-conveyor-chain-40hp'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            '50HP' => [
                'alt_skus' => [],
                'slugs' => ['xich-chot-rong-50hp', 'hollow-pin-conveyor-chain-50hp'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            '60HP' => [
                'alt_skus' => [],
                'slugs' => ['xich-chot-rong-60hp', 'hollow-pin-conveyor-chain-60hp'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            '80HP' => [
                'alt_skus' => [],
                'slugs' => ['xich-chot-rong-80hp', 'hollow-pin-conveyor-chain-80hp'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            '40-SR' => [
                'alt_skus' => ['40SR'],
                'slugs' => ['xich-con-lan-canh-40-sr', 'side-roller-conveyor-chain-40-sr'],
                'vi' => 'Xích băng tải hành lý',
                'en' => 'Baggage Conveyor Chains',
            ],
            '50-SR' => [
                'alt_skus' => ['50SR'],
                'slugs' => ['xich-con-lan-canh-50-sr', 'side-roller-conveyor-chain-50-sr'],
                'vi' => 'Xích băng tải hành lý',
                'en' => 'Baggage Conveyor Chains',
            ],
            '60-SR' => [
                'alt_skus' => ['60SR'],
                'slugs' => ['xich-con-lan-canh-60-sr', 'side-roller-conveyor-chain-60-sr'],
                'vi' => 'Xích băng tải hành lý',
                'en' => 'Baggage Conveyor Chains',
            ],
            '80-SR' => [
                'alt_skus' => ['80SR'],
                'slugs' => ['xich-con-lan-canh-80-sr', 'side-roller-conveyor-chain-80-sr'],
                'vi' => 'Xích băng tải hành lý',
                'en' => 'Baggage Conveyor Chains',
            ],
            '100-SR' => [
                'alt_skus' => ['100SR'],
                'slugs' => ['xich-con-lan-canh-100-sr', 'side-roller-conveyor-chain-100-sr'],
                'vi' => 'Xích băng tải hành lý',
                'en' => 'Baggage Conveyor Chains',
            ],
            '40-TR' => [
                'alt_skus' => ['40TR'],
                'slugs' => ['xich-con-lan-tren-40-tr', 'top-roller-conveyor-chain-40-tr'],
                'vi' => 'Xích dây chuyền đóng gói, Xích băng tải hành lý',
                'en' => 'Packaging Line Chains, Baggage Conveyor Chains',
            ],
            '50-TR' => [
                'alt_skus' => ['50TR'],
                'slugs' => ['xich-con-lan-tren-50-tr', 'top-roller-conveyor-chain-50-tr'],
                'vi' => 'Xích dây chuyền đóng gói, Xích băng tải hành lý',
                'en' => 'Packaging Line Chains, Baggage Conveyor Chains',
            ],
            '60-TR' => [
                'alt_skus' => ['60TR'],
                'slugs' => ['xich-con-lan-tren-60-tr', 'top-roller-conveyor-chain-60-tr'],
                'vi' => 'Xích dây chuyền đóng gói, Xích băng tải hành lý',
                'en' => 'Packaging Line Chains, Baggage Conveyor Chains',
            ],
            '80-TR' => [
                'alt_skus' => ['80TR'],
                'slugs' => ['xich-con-lan-tren-80-tr', 'top-roller-conveyor-chain-80-tr'],
                'vi' => 'Xích dây chuyền đóng gói, Xích băng tải hành lý',
                'en' => 'Packaging Line Chains, Baggage Conveyor Chains',
            ],
            '100-TR' => [
                'alt_skus' => ['100TR'],
                'slugs' => ['xich-con-lan-tren-100-tr', 'top-roller-conveyor-chain-100-tr'],
                'vi' => 'Xích băng tải hành lý',
                'en' => 'Baggage Conveyor Chains',
            ],
            'M20' => [
                'alt_skus' => [],
                'slugs' => ['xich-tai-dong-m-m20', 'm-series-metric-conveyor-chain-m20'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            'M28' => [
                'alt_skus' => [],
                'slugs' => ['xich-tai-dong-m-m28', 'm-series-metric-conveyor-chain-m28'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            'M40' => [
                'alt_skus' => [],
                'slugs' => ['xich-tai-dong-m-m40', 'm-series-metric-conveyor-chain-m40'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            'M56' => [
                'alt_skus' => [],
                'slugs' => ['xich-tai-dong-m-m56', 'm-series-metric-conveyor-chain-m56'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            'M80' => [
                'alt_skus' => [],
                'slugs' => ['xich-tai-dong-m-m80', 'm-series-metric-conveyor-chain-m80'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            'M112' => [
                'alt_skus' => [],
                'slugs' => ['xich-tai-dong-m-m112', 'm-series-metric-conveyor-chain-m112'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            'M224' => [
                'alt_skus' => [],
                'slugs' => ['xich-tai-dong-m-m224', 'm-series-metric-conveyor-chain-m224'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            'M315' => [
                'alt_skus' => [],
                'slugs' => ['xich-tai-dong-m-m315', 'm-series-metric-conveyor-chain-m315'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            'M450' => [
                'alt_skus' => [],
                'slugs' => ['xich-tai-dong-m-m450', 'm-series-metric-conveyor-chain-m450'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            'M630' => [
                'alt_skus' => [],
                'slugs' => ['xich-tai-dong-m-m630', 'm-series-metric-conveyor-chain-m630'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            'M900' => [
                'alt_skus' => [],
                'slugs' => ['xich-tai-dong-m-m900', 'm-series-metric-conveyor-chain-m900'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            'FV40' => [
                'alt_skus' => [],
                'slugs' => ['xich-tai-dong-fv-fv40', 'fv-series-metric-conveyor-chain-fv40'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            'FV63' => [
                'alt_skus' => [],
                'slugs' => ['xich-tai-dong-fv-fv63', 'fv-series-metric-conveyor-chain-fv63'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            'FV90' => [
                'alt_skus' => [],
                'slugs' => ['xich-tai-dong-fv-fv90', 'fv-series-metric-conveyor-chain-fv90'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            'FV112' => [
                'alt_skus' => [],
                'slugs' => ['xich-tai-dong-fv-fv112', 'fv-series-metric-conveyor-chain-fv112'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            'FV140' => [
                'alt_skus' => [],
                'slugs' => ['xich-tai-dong-fv-fv140', 'fv-series-metric-conveyor-chain-fv140'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            'FV180' => [
                'alt_skus' => [],
                'slugs' => ['xich-tai-dong-fv-fv180', 'fv-series-metric-conveyor-chain-fv180'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            'FV250' => [
                'alt_skus' => [],
                'slugs' => ['xich-tai-dong-fv-fv250', 'fv-series-metric-conveyor-chain-fv250'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            'FV315' => [
                'alt_skus' => [],
                'slugs' => ['xich-tai-dong-fv-fv315', 'fv-series-metric-conveyor-chain-fv315'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            'FV400' => [
                'alt_skus' => [],
                'slugs' => ['xich-tai-dong-fv-fv400', 'fv-series-metric-conveyor-chain-fv400'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            'FV500' => [
                'alt_skus' => [],
                'slugs' => ['xich-tai-dong-fv-fv500', 'fv-series-metric-conveyor-chain-fv500'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            'FV630' => [
                'alt_skus' => [],
                'slugs' => ['xich-tai-dong-fv-fv630', 'fv-series-metric-conveyor-chain-fv630'],
                'vi' => 'Xích dây chuyền đóng gói',
                'en' => 'Packaging Line Chains',
            ],
            'TL133' => [
                'alt_skus' => [],
                'slugs' => ['xich-bac-thang-cuon-thuong-mai-tl133', 'commercial-escalator-step-chain-tl133'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            'TL133H' => [
                'alt_skus' => [],
                'slugs' => ['xich-bac-thang-cuon-thuong-mai-tl133h', 'commercial-escalator-step-chain-tl133h'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            'TL135' => [
                'alt_skus' => [],
                'slugs' => ['xich-bac-thang-cuon-thuong-mai-tl135', 'commercial-escalator-step-chain-tl135'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            'TL135Hx' => [
                'alt_skus' => [],
                'slugs' => ['xich-bac-thang-cuon-thuong-mai-tl135hx', 'commercial-escalator-step-chain-tl135hx'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            'TL135Hx1' => [
                'alt_skus' => [],
                'slugs' => ['xich-bac-thang-cuon-thuong-mai-tl135hx1', 'commercial-escalator-step-chain-tl135hx1'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            'TL135Ha' => [
                'alt_skus' => [],
                'slugs' => ['xich-bac-thang-cuon-cong-cong-tl135ha', 'public-transport-escalator-step-chain-tl135ha'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            'TL135Hb' => [
                'alt_skus' => [],
                'slugs' => ['xich-bac-thang-cuon-cong-cong-tl135hb', 'public-transport-escalator-step-chain-tl135hb'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            'TL135Hc' => [
                'alt_skus' => [],
                'slugs' => ['xich-bac-thang-cuon-cong-cong-tl135hc', 'public-transport-escalator-step-chain-tl135hc'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            'TL135Hd' => [
                'alt_skus' => [],
                'slugs' => ['xich-bac-thang-cuon-cong-cong-tl135hd', 'public-transport-escalator-step-chain-tl135hd'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            'TL133Hqb3' => [
                'alt_skus' => [],
                'slugs' => ['xich-bac-thang-cuon-cong-cong-tl133hqb3', 'public-transport-escalator-step-chain-tl133hqb3'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            'TL133Hqb16' => [
                'alt_skus' => [],
                'slugs' => ['xich-bac-thang-cuon-cong-cong-tl133hqb16', 'public-transport-escalator-step-chain-tl133hqb16'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            'TL133Hqc1b' => [
                'alt_skus' => [],
                'slugs' => ['xich-bac-thang-cuon-cong-cong-tl133hqc1b', 'public-transport-escalator-step-chain-tl133hqc1b'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            'TL133Hqc1e' => [
                'alt_skus' => [],
                'slugs' => ['xich-bac-thang-cuon-cong-cong-tl133hqc1e', 'public-transport-escalator-step-chain-tl133hqc1e'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            'TL133Hqc1d' => [
                'alt_skus' => [],
                'slugs' => ['xich-bac-thang-cuon-cong-cong-tl133hqc1d', 'public-transport-escalator-step-chain-tl133hqc1d'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            'TL133Hqd9a' => [
                'alt_skus' => [],
                'slugs' => ['xich-bac-thang-cuon-cong-cong-tl133hqd9a', 'public-transport-escalator-step-chain-tl133hqd9a'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            'TL133Hqd6a' => [
                'alt_skus' => [],
                'slugs' => ['xich-bac-thang-cuon-cong-cong-tl133hqd6a', 'public-transport-escalator-step-chain-tl133hqd6a'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            'TL133c' => [
                'alt_skus' => [],
                'slugs' => ['xich-khong-can-bao-tri-tl133c', 'maintenance-free-escalator-step-chain-tl133c'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            'TL133Hg' => [
                'alt_skus' => [],
                'slugs' => ['xich-khong-can-bao-tri-tl133hg', 'maintenance-free-escalator-step-chain-tl133hg'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            'RL133' => [
                'alt_skus' => [],
                'slugs' => ['xich-bang-tai-hanh-khach-rl133', 'moving-walkway-passenger-chain-rl133'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            'RL133H' => [
                'alt_skus' => [],
                'slugs' => ['xich-bang-tai-hanh-khach-rl133h', 'moving-walkway-passenger-chain-rl133h'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            'RL135' => [
                'alt_skus' => [],
                'slugs' => ['xich-bang-tai-hanh-khach-rl135', 'moving-walkway-passenger-chain-rl135'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            'HR-16B-1' => [
                'alt_skus' => [],
                'slugs' => ['xich-tay-vin-16b-1', 'handrail-driving-chain-16b-1'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            'HR-16B-2' => [
                'alt_skus' => [],
                'slugs' => ['xich-tay-vin-16b-2', 'handrail-driving-chain-16b-2'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            'HR-16A-2' => [
                'alt_skus' => [],
                'slugs' => ['xich-tay-vin-16a-2', 'handrail-driving-chain-16a-2'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            'HR-16AFT-2' => [
                'alt_skus' => [],
                'slugs' => ['xich-tay-vin-16aft-2', 'handrail-driving-chain-16aft-2'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            '16A-2F' => [
                'alt_skus' => [],
                'slugs' => ['xich-dan-dong-chinh-16a-2f', 'escalator-main-drive-chain-16a-2f'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            '16B-2F' => [
                'alt_skus' => [],
                'slugs' => ['xich-dan-dong-chinh-16b-2f', 'escalator-main-drive-chain-16b-2f'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            '20A-2F' => [
                'alt_skus' => [],
                'slugs' => ['xich-dan-dong-chinh-20a-2f', 'escalator-main-drive-chain-20a-2f'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            '20A-3' => [
                'alt_skus' => [],
                'slugs' => ['xich-dan-dong-chinh-20a-3', 'escalator-main-drive-chain-20a-3'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            '20B-3' => [
                'alt_skus' => [],
                'slugs' => ['xich-dan-dong-chinh-20b-3', 'escalator-main-drive-chain-20b-3'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            '20AFT-2' => [
                'alt_skus' => [],
                'slugs' => ['xich-dan-dong-chinh-20aft-2', 'escalator-main-drive-chain-20aft-2'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            '20AFT-3' => [
                'alt_skus' => [],
                'slugs' => ['xich-dan-dong-chinh-20aft-3', 'escalator-main-drive-chain-20aft-3'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            '20B-2F' => [
                'alt_skus' => [],
                'slugs' => ['xich-dan-dong-chinh-20b-2f', 'escalator-main-drive-chain-20b-2f'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            '24A-2' => [
                'alt_skus' => [],
                'slugs' => ['xich-dan-dong-chinh-24a-2', 'escalator-main-drive-chain-24a-2'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            '24B-2' => [
                'alt_skus' => [],
                'slugs' => ['xich-dan-dong-chinh-24b-2', 'escalator-main-drive-chain-24b-2'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            '16A-1' => [
                'alt_skus' => [],
                'slugs' => ['xich-con-lan-buoc-ngan-chinh-xac-16a-1', 'short-pitch-precision-roller-chain-16a-1'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            '16A-2' => [
                'alt_skus' => [],
                'slugs' => ['xich-con-lan-buoc-ngan-chinh-xac-16a-2', 'short-pitch-precision-roller-chain-16a-2'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            '20A-1' => [
                'alt_skus' => [],
                'slugs' => ['xich-con-lan-buoc-ngan-chinh-xac-20a-1', 'short-pitch-precision-roller-chain-20a-1'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            '20A-2' => [
                'alt_skus' => [],
                'slugs' => ['xich-con-lan-buoc-ngan-chinh-xac-20a-2', 'short-pitch-precision-roller-chain-20a-2'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            '16B-1' => [
                'alt_skus' => [],
                'slugs' => ['xich-con-lan-buoc-ngan-chinh-xac-16b-1', 'short-pitch-precision-roller-chain-16b-1'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            '16B-2' => [
                'alt_skus' => [],
                'slugs' => ['xich-con-lan-buoc-ngan-chinh-xac-16b-2', 'short-pitch-precision-roller-chain-16b-2'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            '20B-1' => [
                'alt_skus' => [],
                'slugs' => ['xich-con-lan-buoc-ngan-chinh-xac-20b-1', 'short-pitch-precision-roller-chain-20b-1'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            '20B-2' => [
                'alt_skus' => [],
                'slugs' => ['xich-con-lan-buoc-ngan-chinh-xac-20b-2', 'short-pitch-precision-roller-chain-20b-2'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
            '40B-1' => [
                'alt_skus' => [],
                'slugs' => ['xich-con-lan-buoc-ngan-chinh-xac-40b-1', 'short-pitch-precision-roller-chain-40b-1'],
                'vi' => 'Xích thang cuốn',
                'en' => 'Escalator Chains',
            ],
        ];

        DB::transaction(function () use ($mappings) {
            foreach ($mappings as $sku => $entry) {
                $productId = $this->resolveProductId((string) $sku, $entry['alt_skus'], $entry['slugs']);
                if (!$productId) {
                    continue;
                }

                foreach (['vi', 'en'] as $locale) {
                    $value = trim((string) ($entry[$locale] ?? ''));
                    if ($value === '') {
                        continue;
                    }

                    $translation = DB::table('product_translations')
                        ->where('product_id', $productId)
                        ->where('locale', $locale)
                        ->first(['id', 'application_industry']);

                    if (!$translation) {
                        continue;
                    }

                    $current = $translation->application_industry;
                    if ($current === null || trim((string) $current) === '') {
                        DB::table('product_translations')
                            ->where('id', $translation->id)
                            ->update(['application_industry' => $value]);
                    }
                }
            }
        });

        try {
            if (class_exists(Product::class)) {
                Product::clearProductCaches();
            }
            if (class_exists(ProductSearchService::class)) {
                ProductSearchService::clearCache();
            }
        } catch (\Throwable $e) {
            // Ignore cache errors during CLI migration if cache store is unavailable
        }
    }

    public function down(): void
    {
        // Non-destructive rollback to preserve CMS-managed application_industry values.
    }

    protected function resolveProductId(string $sku, array $altSkus, array $slugs): ?int
    {
        // 1. Exact primary SKU match (protects HR-16B-1 vs 16B-1 collision)
        $bySku = DB::table('products')
            ->whereNull('deleted_at')
            ->where('sku', $sku)
            ->first(['id']);

        if ($bySku) {
            return (int) $bySku->id;
        }

        // 2. Alternate SKU match (e.g. 40SR -> 40-SR)
        if (!empty($altSkus)) {
            $byAltSku = DB::table('products')
                ->whereNull('deleted_at')
                ->whereIn('sku', $altSkus)
                ->first(['id']);

            if ($byAltSku) {
                return (int) $byAltSku->id;
            }
        }

        // 3. Fallback by exact VI/EN slug
        if (!empty($slugs)) {
            $bySlug = DB::table('product_translations')
                ->join('products', 'products.id', '=', 'product_translations.product_id')
                ->whereNull('products.deleted_at')
                ->whereIn('product_translations.slug', $slugs)
                ->select('product_translations.product_id')
                ->first();

            if ($bySlug) {
                return (int) $bySlug->product_id;
            }
        }

        return null;
    }
};
