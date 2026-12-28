<?php

use App\Http\Middleware\HandleDynamicRedirects;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('redirects')) {
            return;
        }

        $now = now();

        $rules = [
            [
                'old_url' => '/bao-tri-xich-thang-cuon-lich-kiem-tra-boi-tron-va-tieu-chi-thay-the',
                'new_url' => '/tin-tuc/bao-tri-xich-thang-cuon-lich-kiem-tra-boi-tron-va-tieu-chi-thay-the',
                'status_code' => 301,
            ],
            [
                'old_url' => '/xich-con-lan-tieu-chuan-ansi-la-gi-kien-thuc-co-ban-cho-nguoi-moi-tim-hieu',
                'new_url' => '/tin-tuc/xich-con-lan-tieu-chuan-ansi-la-gi',
                'status_code' => 301,
            ],
            [
                'old_url' => '/cam-nang-ung-dung-xich-tai-cong-nghiep-chon-dung-loai-cho-tung-day-chuyen',
                'new_url' => '/tin-tuc/ung-dung-xich-tai-cong-nghiep-chon-dung-loai-cho-tung-day-chuyen',
                'status_code' => 301,
            ],
            [
                'old_url' => '/product-category/xich-bai-do-xe-thong-minh-2',
                'new_url' => '/san-pham/xich-bai-do-xe',
                'status_code' => 301,
            ],
        ];

        DB::transaction(function () use ($rules, $now) {
            foreach ($rules as $rule) {
                $existing = DB::table('redirects')
                    ->whereIn('old_url', [
                        $rule['old_url'],
                        ltrim($rule['old_url'], '/'),
                        $rule['old_url'] . '/',
                    ])
                    ->first();

                if ($existing) {
                    DB::table('redirects')
                        ->where('id', $existing->id)
                        ->update([
                            'old_url' => $rule['old_url'],
                            'new_url' => $rule['new_url'],
                            'status_code' => $rule['status_code'],
                            'is_active' => 1,
                            'updated_at' => $now,
                        ]);
                } else {
                    DB::table('redirects')->insert([
                        'old_url' => $rule['old_url'],
                        'new_url' => $rule['new_url'],
                        'status_code' => $rule['status_code'],
                        'is_active' => 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        });

        HandleDynamicRedirects::clearCache();
    }

    public function down(): void
    {
        // Non-destructive rollback to preserve SEO redirects.
    }
};
