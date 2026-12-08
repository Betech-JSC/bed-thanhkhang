<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use JamstackVietnam\Slider\Models\Slider;

return new class extends Migration
{
    /**
     * Self-contained, idempotent data migration updating the 3rd Homepage "Về chúng tôi"
     * gallery image (HOME_ABOUT_GALLERY wideImage, index 2 / position_sort DESC, id DESC)
     * to /assets/images/homepage/hero-banner-1.webp in both VI and EN while leaving
     * images 0 and 1 untouched and preserving existing slider_translations.custom_fields.
     */
    public function up(): void
    {
        if (!Schema::hasTable('sliders') || !Schema::hasTable('slider_translations')) {
            return;
        }

        $now = now();
        $targetImagePath = '/assets/images/homepage/hero-banner-1.webp';
        $alts = [
            'vi' => 'Linh kiện thang máy và thang cuốn chính hãng - Thành Khang',
            'en' => 'Genuine Elevator and Escalator Components - Thanh Khang',
        ];

        DB::transaction(function () use ($now, $targetImagePath, $alts) {
            $activeGallery = DB::table('sliders')
                ->whereNull('deleted_at')
                ->where('position_display', 'HOME_ABOUT_GALLERY')
                ->where('status', 'ACTIVE')
                ->orderByDesc('position_sort')
                ->orderByDesc('id')
                ->get()
                ->values();

            $targetSlider = $activeGallery->get(2);
            if (!$targetSlider) {
                return;
            }

            $sliderId = (int) $targetSlider->id;

            DB::table('sliders')
                ->where('id', $sliderId)
                ->update([
                    'updated_at' => $now,
                ]);

            foreach (['vi', 'en'] as $locale) {
                $alt = $alts[$locale];
                $imageJson = json_encode([
                    'path' => $targetImagePath,
                    'alt' => $alt,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

                $existingTrans = DB::table('slider_translations')
                    ->where('slider_id', $sliderId)
                    ->where('locale', $locale)
                    ->first();

                if ($existingTrans) {
                    $updatePayload = [
                        'title' => $alt,
                        'image' => $imageJson,
                    ];

                    if ($existingTrans->image_mobile !== null) {
                        $updatePayload['image_mobile'] = $imageJson;
                    }

                    DB::table('slider_translations')
                        ->where('id', $existingTrans->id)
                        ->update($updatePayload);
                } else {
                    DB::table('slider_translations')->insert([
                        'slider_id' => $sliderId,
                        'locale' => $locale,
                        'title' => $alt,
                        'subtitle' => null,
                        'description' => null,
                        'primary_cta_text' => null,
                        'primary_cta_link' => null,
                        'secondary_cta_text' => null,
                        'secondary_cta_link' => null,
                        'link' => null,
                        'target' => '_self',
                        'image' => $imageJson,
                        'image_mobile' => $imageJson,
                        'custom_fields' => null,
                    ]);
                }
            }
        });

        $this->clearRelatedCaches();
    }

    /**
     * Safe no-op: never destructively delete or revert live CMS gallery content on rollback.
     */
    public function down(): void
    {
        // Intentionally left empty to protect live CMS gallery content.
    }

    protected function clearRelatedCaches(): void
    {
        try {
            if (class_exists(Slider::class)) {
                Slider::clearSliderCaches();
            }
        } catch (\Throwable $e) {
            // Safe ignore if cache store is unavailable during migration
        }

        try {
            $locales = config('app.locales', ['vi', 'en']);
            foreach ($locales as $locale) {
                Cache::forget('home_page_data_' . $locale);
                Cache::forget('inertia_layout_shared_data_' . $locale);
            }
        } catch (\Throwable $e) {
            // Safe ignore
        }
    }
};
