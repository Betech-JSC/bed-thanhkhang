<?php

use App\Models\Config;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use JamstackVietnam\Slider\Models\Slider;

return new class extends Migration
{
    /**
     * Self-contained, idempotent, non-destructive migration updating the
     * /san-pham Hero Banner (BANNER_PRODUCT_HERO) VI & EN descriptions with
     * explicit 2-line breaks while preserving title, subtitle, image,
     * image_mobile, custom_fields, link, and CTAs.
     */
    public function up(): void
    {
        if (!Schema::hasTable('sliders') || !Schema::hasTable('slider_translations')) {
            return;
        }

        $now = now();
        $descriptions = [
            'vi' => "Linh kiện - thiết bị truyền động đa ngành kèm tư vấn kỹ thuật\nchọn đúng loại cho công trình của bạn",
            'en' => "Multi-industry power transmission components & equipment\nwith technical consultation to choose the right type for your project",
        ];

        DB::transaction(function () use ($descriptions, $now) {
            $sliderIds = DB::table('sliders')
                ->whereNull('deleted_at')
                ->where('position_display', 'BANNER_PRODUCT_HERO')
                ->where('status', Slider::STATUS_ACTIVE)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();

            if (empty($sliderIds)) {
                return;
            }

            DB::table('sliders')
                ->whereIn('id', $sliderIds)
                ->update(['updated_at' => $now]);

            foreach ($descriptions as $locale => $description) {
                DB::table('slider_translations')
                    ->whereIn('slider_id', $sliderIds)
                    ->where('locale', $locale)
                    ->update(['description' => $description]);
            }
        });

        try {
            if (class_exists(Slider::class)) {
                Slider::clearSliderCaches();
            }
        } catch (\Throwable $e) {
            // Safe ignore if cache store unavailable during CLI migration
        }

        try {
            if (class_exists(Config::class)) {
                Config::clearBrandCaches();
            }
        } catch (\Throwable $e) {
            // Safe ignore
        }
    }

    public function down(): void
    {
        // Non-destructive rollback to protect live CMS slider content.
    }
};
