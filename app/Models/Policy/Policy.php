<?php

namespace App\Models\Policy;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\BaseModel;
use App\Traits\Searchable;
use App\Traits\Translatable;
use \Illuminate\Support\Facades\Route;

class Policy extends BaseModel
{
    use HasFactory, SoftDeletes, Translatable, Searchable;

    public const STATUS_ACTIVE = 'ACTIVE';
    public const STATUS_INACTIVE = 'INACTIVE';

    public const STATUS_LIST = [
        self::STATUS_ACTIVE => 'Kích hoạt',
        self::STATUS_INACTIVE => 'Tắt',
    ];

    public $with = ['translations'];

    public $fillable = [
        'position',
        'icon',
        'status',
    ];

    public $translatedAttributes = [
        'slug',
        'locale',
        'title',
        'content',

        'seo_meta_title',
        'seo_slug',
        'seo_meta_description',
        'seo_meta_keywords',
        'seo_meta_robots',
        'seo_canonical',
        'seo_image',
        'seo_schemas',
    ];

    public function rules()
    {
        return [
            'title' => 'required|string|max:255',
            'content' => 'required',
            'position' => 'nullable|integer|min:0',
        ];
    }

    protected $searchable = [
        'columns' => [
            'policy_translations.title' => 10,
            'policy_translations.id' => 5,
            'policy_translations.slug' => 2,
        ],
        'joins' => [
            'policy_translations' => ['policy_translations.policy_id', 'policies.id'],
        ],
    ];

    protected $appends = ['url'];

    public function getUrlAttribute()
    {
        $urls = [];
        $default_locale = config('app.locale');
        if ($this->is_active) {
            if (Route::has($default_locale . ".policies.show")) {
                foreach ($this->translations as $translation) {
                    $routeName = "$translation->locale.policies.show";
                    $slug = trim((string) ($translation->seo_slug ?: $translation->slug ?: ''));
                    if ($slug !== '' && Route::has($routeName)) {
                        $urls[strtoupper($translation->locale)] = route($routeName, [
                            'slug' => $slug,
                        ]);
                    }
                }
            }
        }
        return $urls;
    }

    public function scopeActive($query)
    {
        return $query->whereLocaleActive()->where('status', self::STATUS_ACTIVE);
    }

    public function getIsActiveAttribute()
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function transformNav(): array
    {
        $locale = current_locale();
        $slug = $this->seo_slug ?? $this->slug;
        $routeName = $locale . '.policies.show';
        $relativeUrl = (!empty($slug) && Route::has($routeName))
            ? route($routeName, ['slug' => $slug], false)
            : ($this->current_url ?: null);

        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $slug,
            'url' => $relativeUrl,
        ];
    }

    public function transform()
    {
        $transVi = $this->translate('vi');
        $transEn = $this->translate('en');
        $locale = current_locale();
        $slug = $this->seo_slug ?? $this->slug;
        $routeName = $locale . '.policies.show';
        $relativeUrl = (!empty($slug) && Route::has($routeName))
            ? route($routeName, ['slug' => $slug], false)
            : ($this->current_url ?: null);

        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $slug,
            'slug_vi' => $transVi ? ($transVi->seo_slug ?? $transVi->slug) : null,
            'slug_en' => $transEn ? ($transEn->seo_slug ?? $transEn->slug) : null,
            'content' => transform_richtext($this->content),
            'formatted_updated_at' => $this->formatted_updated_at,
            'icon' => $this->icon,
            'url' => $relativeUrl
        ];
    }

    public function transformSeo()
    {
        return transform_seo($this);
    }

    public function scopeSortByPosition($query)
    {
        return $query->orderByRaw('CASE WHEN position IS NULL OR position = 0 THEN 1 ELSE 0 END, position ASC')
            ->orderBy('id', 'desc');
    }

    protected static function booted()
    {
        static::saved(function (self $model) {
            static::clearPolicyCaches();
        });

        static::deleted(function (self $model) {
            static::clearPolicyCaches();
        });
    }

    public static function clearPolicyCaches(): void
    {
        $locales = config('app.locales', ['vi', 'en']);
        foreach ($locales as $locale) {
            \Illuminate\Support\Facades\Cache::forget('inertia_layout_shared_data_' . $locale);
            \Illuminate\Support\Facades\Cache::forget('policies_index_' . $locale);
        }
    }
}
