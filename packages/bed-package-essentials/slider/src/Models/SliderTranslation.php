<?php

namespace JamstackVietnam\Slider\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use JamstackVietnam\Core\Models\BaseModel;

class SliderTranslation extends BaseModel
{
    use HasFactory;

    public const TYPOGRAPHY_KEYS = [
        'title_font_size',
        'subtitle_font_size',
        'description_font_size',
    ];

    public const ALIGNMENT_KEYS = [
        'text_align',
    ];

    public const ALLOWED_TEXT_ALIGNS = [
        'left',
        'center',
        'right',
        'justify',
    ];

    public $timestamps = false;

    public $fillable = [
        'slider_id',
        'locale',
        'title',
        'subtitle',
        'description',
        'primary_cta_text',
        'primary_cta_link',
        'secondary_cta_text',
        'secondary_cta_link',
        'link',
        'target',
        'image',
        'image_mobile',
        'custom_fields'
    ];

    public $casts = [
        'image_mobile' => 'array',
        'image' => 'array',
        'custom_fields' => 'array'
    ];

    protected static function booted()
    {
        static::saving(function (self $model) {
            $model->custom_fields = self::cleanCustomFields($model->custom_fields);
        });

        static::saved(function () {
            Slider::clearSliderCaches();
        });

        static::deleted(function () {
            Slider::clearSliderCaches();
        });
    }

    public static function cleanCustomFields($raw): ?array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = json_last_error() === JSON_ERROR_NONE ? $decoded : null;
        }

        if (!is_array($raw)) {
            return null;
        }

        $cleaned = $raw;
        foreach (self::TYPOGRAPHY_KEYS as $key) {
            if (!array_key_exists($key, $cleaned)) {
                continue;
            }
            $value = $cleaned[$key];
            if ($value === null || (is_string($value) && trim($value) === '')) {
                unset($cleaned[$key]);
            } elseif (is_int($value) || (is_string($value) && preg_match('/^\d+$/', trim($value)))) {
                $cleaned[$key] = (int) $value;
            }
        }

        foreach (self::ALIGNMENT_KEYS as $key) {
            if (!array_key_exists($key, $cleaned)) {
                continue;
            }
            $value = $cleaned[$key];
            if ($value === null || (is_string($value) && trim($value) === '')) {
                unset($cleaned[$key]);
            } elseif (is_string($value)) {
                $normalizedAlign = strtolower(trim($value));
                if (in_array($normalizedAlign, self::ALLOWED_TEXT_ALIGNS, true)) {
                    $cleaned[$key] = $normalizedAlign;
                } else {
                    unset($cleaned[$key]);
                }
            } else {
                unset($cleaned[$key]);
            }
        }

        return empty($cleaned) ? null : $cleaned;
    }

    public function slider()
    {
        return $this->belongsTo(Slider::class);
    }
}
