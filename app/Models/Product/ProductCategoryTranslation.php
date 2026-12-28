<?php

namespace App\Models\Product;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use JamstackVietnam\Core\Models\BaseModel;
use JamstackVietnam\Core\Traits\Sluggable;

class ProductCategoryTranslation extends BaseModel
{
    use HasFactory, Sluggable;

    public $timestamps = false;
    public $slugAttribute = 'title';

    protected static function booted()
    {
        static::saved(function () {
            ProductCategory::clearCategoryCaches();
        });

        static::deleted(function () {
            ProductCategory::clearCategoryCaches();
        });
    }

    public $fillable = [
        'locale',
        'title',
        'slug',
        'banner',
        'banner_mobile',
        'description',
        'faqs',

        'seo_meta_title',
        'seo_slug',
        'seo_meta_description',
        'seo_meta_keywords',
        'seo_meta_robots',
        'seo_canonical',
        'seo_image',
        'seo_schemas',
    ];

    protected $casts = [
        'banner' => 'array',
        'banner_mobile' => 'array',
        'faqs' => 'array',
    ];

    public function productCategory()
    {
        return $this->belongsTo(ProductCategory::class);
    }
}
