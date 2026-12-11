<?php

namespace App\Models\Product;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\BaseModel;
use App\Traits\Searchable;
use App\Traits\Translatable;
use JamstackVietnam\Option\Models\Option;

class ProductCategory extends BaseModel
{
    use HasFactory, Translatable, SoftDeletes, Searchable;

    public const STATUS_ACTIVE = 'ACTIVE';
    public const STATUS_INACTIVE = 'INACTIVE';

    public const STATUS_LIST = [
        self::STATUS_ACTIVE => 'Kích hoạt',
        self::STATUS_INACTIVE => 'Tắt',
    ];

    public $with = ['translations', 'parent'];

    public $appends = ['url'];

    public $fillable = [
        'parent_id',
        'status',

        'image',
        'image_mobile',
        'position',
        'menu_position',
        'footer_position',
        'featured_position',
        'homepage_position',
        'view_count',

        'inject_head',
        'inject_body_start',
        'inject_body_end',

        'created_by',
        'updated_by',
        'deleted_by',
    ];

    public $translatedAttributes = [
        'locale',
        'title',
        'slug',
        'banner',
        'description',

        'seo_meta_title',
        'seo_slug',
        'seo_meta_description',
        'seo_meta_keywords',
        'seo_meta_robots',
        'seo_canonical',
        'seo_image',
        'seo_schemas',
    ];

    protected $searchable = [
        'columns' => [
            'product_category_translations.title' => 10,
            'product_category_translations.id' => 5,
        ],
        'joins' => [
            'product_category_translations' => ['product_category_translations.product_category_id', 'product_categories.id'],
        ],
    ];

    protected $casts = [
        'image' => 'array',
        'image_mobile' => 'array'
    ];

    public function rules(): array
    {
        $id = request()->route('id') ?? request()->input('id');
        $locale = function_exists('current_locale') ? current_locale() : app()->getLocale();

        return [
            'store' => [
                'title' => 'required|string|max:255',
                'slug' => [
                    'nullable',
                    'string',
                    'max:255',
                    \Illuminate\Validation\Rule::unique('product_category_translations', 'slug')
                        ->where(fn($query) => $query->where('locale', $locale))
                        ->ignore($id, 'product_category_id'),
                ],
                'seo_slug' => [
                    'nullable',
                    'string',
                    'max:255',
                    \Illuminate\Validation\Rule::unique('product_category_translations', 'seo_slug')
                        ->where(fn($query) => $query->where('locale', $locale))
                        ->ignore($id, 'product_category_id'),
                ],
                'position' => 'nullable|integer|min:0',
                'status' => 'nullable|string|in:ACTIVE,INACTIVE',
            ],
        ];
    }

    protected static function booted()
    {
        static::saving(function (self $model) {
            if (strpos(request()->getRequestUri(), '/product-categories') !== false) {
                $model->view_count = request()->input('view_count') ?? 0;
            }
        });

        static::saved(function (self $model) {
            if (strpos(request()->getRequestUri(), '/product-categories') !== false) {
                $model->saveProducts($model);
            }
            static::clearCategoryCaches();
        });

        static::deleted(function (self $model) {
            static::clearCategoryCaches();
        });
    }

    public static function clearCategoryCaches(): void
    {
        Product::clearProductCaches();
        \App\Services\ProductSearchService::clearCache();
        $locales = config('app.locales', ['vi', 'en']);
        foreach ($locales as $locale) {
            \Illuminate\Support\Facades\Cache::forget('inertia_layout_shared_data_' . $locale);
            \Illuminate\Support\Facades\Cache::forget('products_index_' . $locale);
            \Illuminate\Support\Facades\Cache::forget('documents_index_' . $locale);
            \Illuminate\Support\Facades\Cache::forget('home_page_data_' . $locale);
        }
    }

    public function saveProducts($model)
    {
        if (!request()->has('products')) {
            return;
        }

        $products = array_column(request()->input('products', []), 'id');
        $model->products()->sync($products, 'id');

        foreach ($products as $product) {
            ProductRefCategory::firstOrCreate([
                'product_id' => $product,
                'product_category_id' => $model->id,
            ]);
        }
    }

    public function products()
    {
        return $this->belongsToMany(
            Product::class,
            'product_ref_categories',
            'product_category_id',
            'product_id',
        );
    }

    public function allChildrenId($ids = [], $parentId = null)
    {
        $childrenIds = self::where('parent_id', $parentId)
            ->whereNotIn('id', $ids)
            ->pluck('id')
            ->toArray();

        if (count($childrenIds) == 0) {
            return [];
        } else {
            if (count($ids) > 0) {
                foreach ($childrenIds as $id) {
                    $childrenIds = array_merge($childrenIds, $this->allChildrenId($childrenIds, $id));
                }
                return array_unique(array_merge($ids, $childrenIds));
            } else {
                foreach ($childrenIds as $id) {
                    $childrenIds = array_merge($childrenIds, $this->allChildrenId($childrenIds, $id));
                }
                return array_unique($childrenIds);
            }
        }
    }

    public function saveOptions($model)
    {
        $options = array_column(request()->input('options', []), 'id');
        $model->options()->sync($options, 'id');
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id', 'id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id', 'id');
    }

    public function nodes()
    {
        return $this->children()
            ->with('nodes')
            ->orderBy('parent_id')
            ->sortByPosition();
    }

    public function options()
    {
        return $this->belongsToMany(
            Option::class,
            'option_ref_categories',
            'product_category_id',
            'option_id'
        )->sortByPosition();
    }

    public static function getRoot()
    {
        $data = static::query()
            ->sortByPosition()
            ->with('nodes')
            ->orderBy('parent_id')
            ->whereParent()
            ->get();

        return $data;
    }

    public static function getFlattenCategories()
    {
        $data = static::getRoot();
        return ProductCategory::pluckAndFlatten(collect($data)->toArray());
    }

    public static function pluckAndFlatten($element)
    {
        $flatArray = array();
        foreach ($element as $key => $node) {
            if (array_key_exists('nodes', $node)) {
                $flatArray = array_merge($flatArray, ProductCategory::pluckAndFlatten(collect($node['nodes'])->toArray()));
                unset($node['nodes']);
                $flatArray[] = $node;
            } else {
                $flatArray[] = $node;
            }
        }


        return $flatArray;
    }

    public static function getRootProduct()
    {
        return static::orderBy('parent_id')
            ->get();
    }

    public function getCategories()
    {
        return static::query()
            ->active()
            ->orderBy('parent_id')
            ->get()
            ->map(fn($item) => [
                'id' => (string) $item->id,
                'title' => $item->title,
            ]);
    }

    public static function getDataDetail()
    {
        if (request()->has('id')) {
            return static::with('options', 'products')->find(request()->input('id'));
        }

        return null;
    }

    public static function getNested()
    {
        $items = static::orderBy('parent_id')
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'title' => $item->title,
                    'parent_id' => $item->parent_id,
                ];
            })
            ->values()->toArray();

        return collect(self::buildCategoryTree($items));
    }


    public static function buildCategoryTree(array $categories): array
    {
        $categoryMap = [];

        // Group categories by parent_id
        foreach ($categories as $category) {
            $categoryId = $category['id'];
            $parentId = $category['parent_id'];

            if (!isset($categoryMap[$parentId])) {
                $categoryMap[$parentId] = [];
            }

            $categoryMap[$parentId][$categoryId] = $category;
        }

        // Build category tree recursively
        $result = [];

        $buildTree = function ($parentId, $parentTitle = '', $level = 0) use (&$categoryMap, &$result, &$buildTree) {
            if (isset($categoryMap[$parentId])) {
                foreach ($categoryMap[$parentId] as $categoryId => $category) {
                    $categoryTitle = ($parentTitle ? $parentTitle . ' >> ' : '') . $category['title'];
                    $category['title'] = $categoryTitle;
                    $result[] = $category;
                    $buildTree($categoryId, $categoryTitle, $level + 1);
                }
            }
        };

        $buildTree(0);

        return $result;
    }


    public static function getRootWithChildren()
    {
        return static::orderBy('parent_id')
            ->with('children.children.children.children')
            ->whereParent()
            ->get();
    }

    public static function transformAsBreadcrumb($category)
    {
        if ($category) {
            return collect(self::flatAncestors($category))
                ->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'title' => $item->title,
                        'slug' => $item->seo_slug ?? $item->slug,
                        'url' => $item->url,
                    ];
                })
                ->reverse()->values();
        }
        return [];
    }

    public static function flatAncestors($model, array $visited = []): array
    {
        if (!$model || in_array($model->id, $visited, true)) {
            return [];
        }

        $visited[] = $model->id;
        $result = [$model];
        if (!empty($model->parent)) {
            $result = array_merge($result, self::flatAncestors($model->parent, $visited));
        }

        return $result;
    }

    public static function flatDescendants($model): array
    {
        if (!$model) return [];

        $result[] = $model;
        foreach ($model->activeNodes as $child) {
            $result[] = $child;
            if (!empty($child->activeNodes)) {
                $result = array_merge($result, self::flatDescendants($child));
            }
        }

        return $result;
    }

    public static function transformNested($parents, $children)
    {
        return $parents->map(function ($parent) use ($children) {
            $nodes = $children
                ->filter(fn($item) => $item['parent_id'] === $parent->id)
                ->map(fn($item) => $item->transformNode())
                ->unique()
                ->values();

            return [
                'id' => $parent->id,
                'title' => $parent->title,
                'slug' => $parent->seo_slug ?? $parent->slug,
                'nodes' => $nodes,
                'image' => $parent->getImageDetail($parent->image),
                'image_mobile' => $parent->getImageDetail($parent->image_mobile),
                'default_parent' => $parent->default_parent
            ];
        });
    }

    public function transformNode($conditions = ['options' => []]): array
    {
        $data = [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->seo_slug ?? $this->slug,
            'image' => $this->getImageDetail($this->image),
            'image_mobile' => $this->getImageDetail($this->image_mobile),
            'default_parent' => $this->default_parent
        ];

        if ($conditions['options'] && count($conditions['options']) > 0) {
            $data['active'] = in_array($this->id, $conditions['options']);
        }

        if ($this->parent_id === 0) {
            $nodes = $this->nodes->where('is_filter', true)
                ->sortBy('position')
                ->values();
            $data['nodes'] = $nodes->map(function ($item) use ($conditions) {
                $optionIds = $conditions['options'] ?? [];
                return $item->transformNode(['options' => $optionIds]);
            });
        }

        return $data;
    }

    public function transform()
    {
        $parentId = (int) ($this->parent_id ?? 0);
        $children = [];

        if ($parentId === 0) {
            $rawChildren = $this->relationLoaded('nodes')
                ? $this->nodes
                : ($this->relationLoaded('children')
                    ? $this->children
                    : $this->children()->active()->sortByPosition()->get());

            $children = collect($rawChildren)
                ->where('status', self::STATUS_ACTIVE)
                ->sortBy(fn($item) => ($item->position === null || $item->position === 0) ? PHP_INT_MAX : $item->position)
                ->values()
                ->map(function ($child) {
                    $rawGrandChildren = $child->relationLoaded('nodes')
                        ? $child->nodes
                        : ($child->relationLoaded('children')
                            ? $child->children
                            : $child->children()->active()->sortByPosition()->get());

                    $grandChildren = collect($rawGrandChildren)
                        ->where('status', self::STATUS_ACTIVE)
                        ->sortBy(fn($item) => ($item->position === null || $item->position === 0) ? PHP_INT_MAX : $item->position)
                        ->values()
                        ->map(fn($grandChild) => [
                            'id' => $grandChild->id,
                            'parent_id' => (int) ($grandChild->parent_id ?? $child->id),
                            'slug' => $grandChild->seo_slug ?: $grandChild->slug,
                            'title' => $grandChild->title,
                            'name' => $grandChild->title,
                            'description' => $grandChild->description,
                            'position' => $grandChild->position,
                            'image' => $grandChild->getImageDetail($grandChild->image),
                            'image_mobile' => $grandChild->getImageDetail($grandChild->image_mobile),
                            'children' => [],
                            'nodes' => [],
                            'subcategories' => [],
                        ])
                        ->all();

                    return [
                        'id' => $child->id,
                        'parent_id' => (int) ($child->parent_id ?? $this->id),
                        'slug' => $child->seo_slug ?: $child->slug,
                        'title' => $child->title,
                        'name' => $child->title,
                        'description' => $child->description,
                        'position' => $child->position,
                        'image' => $child->getImageDetail($child->image),
                        'image_mobile' => $child->getImageDetail($child->image_mobile),
                        'children' => $grandChildren,
                        'nodes' => $grandChildren,
                        'subcategories' => $grandChildren,
                    ];
                })
                ->all();
        }

        return [
            'id' => $this->id,
            'parent_id' => $parentId,
            'slug' => $this->seo_slug ?: $this->slug,
            'title' => $this->title,
            'name' => $this->title,
            'description' => $this->description,
            'position' => $this->position,
            'image' => $this->getImageDetail($this->image),
            'image_mobile' => $this->getImageDetail($this->image_mobile),
            'default_parent' => $this->default_parent,
            'children' => $children,
            'nodes' => $children,
            'subcategories' => $children,
        ];
    }

    public function transformNav($conditions = [])
    {
        $products = [];

        if (isset($conditions['position']) && $conditions['position'] == 'top-homepage') {
            $nodes = $this->nodes
                ->where('status', self::STATUS_ACTIVE)
                ->sortBy(
                    fn($item)
                    => $item['homepage_position'] === NULL || $item['homepage_position'] === 0
                        ? PHP_INT_MAX
                        : $item['homepage_position']
                )
                ->take(5)
                ->values()
                ->map(fn($item) => $item->transform());
        } else if (isset($conditions['position']) && $conditions['position'] == 'menu-header') {
            $products = $this->products
                ->where('status', self::STATUS_ACTIVE)
                ->sortBy([['id', 'desc']])
                ->take(5)
                ->values()
                ->map(fn($item) => $item->transform());

            $nodes = $this->nodes
                ->where('status', self::STATUS_ACTIVE)
                ->where('menu_position', '>', 0)
                ->sortBy(['menu_position', 'ASC'])
                ->values()
                ->map(fn($item) => $item->transformNav(['position' => 'menu-header']));
        } else if (isset($conditions['position']) && $conditions['position'] == 'menu-footer') {
            $nodes = $this->nodes
                ->where('status', self::STATUS_ACTIVE)
                ->where('footer_position', '>', 0)
                ->sortBy(['footer_position', 'ASC'])
                ->values()
                ->map(fn($item) => $item->transformNav(['position' => 'menu-footer']));
        } else {
            $nodes = $this->nodes
                ->where('status', self::STATUS_ACTIVE)
                ->values()
                ->map(fn($item) => $item->transformNav());
        }

        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->seo_slug ?? $this->slug,
            'url' => $this->url,
            'nodes' => $nodes,
            'products' => $products,
            'image' => $this->getImageDetail($this->image),
            'image_mobile' => $this->getImageDetail($this->image_mobile),
            'default_parent' => $this->default_parent
        ];
    }

    public function transformDetails($conditions = ['banner' => false])
    {
        return [
            'id' => $this->id,
            'slug' => $this->seo_slug ?? $this->slug,
            'title' => $this->title,
            'image' => $this->getImageDetail($this->image),
            'description' => $this->description,
            'banner' => $this->getBanner($conditions),
            'breadcrumbs' => $this->transformAsBreadcrumb($this),
            'default_parent' => $this->default_parent
        ];
    }

    public function getImageDetail($image)
    {
        if (is_string($image)) {
            $image = ['path' => $image];
        }

        if (empty($image) || !isset($image['path'])) {
            return [
                'url' => null,
                'alt' => $image['alt'] ?? $this->title,
            ];
        }

        $path = $image['path'];
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            $url = $path;
        } elseif (
            str_starts_with($path, '/assets/') ||
            str_starts_with($path, '/images/') ||
            str_starts_with($path, 'assets/') ||
            str_starts_with($path, 'images/') ||
            (function_exists('public_path') && file_exists(public_path(ltrim($path, '/'))))
        ) {
            $url = asset(ltrim($path, '/'));
        } else {
            $url = static_url($path);
        }

        return [
            'url' => $url,
            'path' => $path,
            'alt' => $image['alt'] ?? $this->title,
        ];
    }

    public function getBanner($conditions = ['banner' => false])
    {
        $banner = collect($this->banner)->map(function ($item) {
            return [
                'image_url' => isset($item['image']['path']) ? static_url($item['image']['path']) : null,
                'image_mobile_url' => isset($item['image_mobile']['path']) ? static_url($item['image_mobile']['path']) : null,
                'link' => isset($item['link']) ? $item['link'] : null
            ];
        });

        if ($banner->count() == 0 && !empty($conditions['banner'])) {
            $banner = $this->parent?->banner
                ?? $this->parent?->parent?->banner
                ?? $this->parent?->parent?->parent?->banner
                ?? [];

            $banner = collect($banner)->map(function ($item) {
                return [
                    'image_url' => isset($item['image']['path']) ? static_url($item['image']['path']) : null,
                    'image_mobile_url' => isset($item['image_mobile']['path']) ? static_url($item['image_mobile']['path']) : null,
                    'link' => isset($item['link']) ? $item['link'] : null
                ];
            });
        }

        return $banner;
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

    public function scopeWhereParent($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('parent_id')
                ->orWhere('parent_id', 0);
        });
    }

    public function scopeWhereMenu($query)
    {
        return $query->where(function ($query) {
            $query->whereNotNull('menu_position')->where('menu_position', '>', 0);
        })
            ->whereParent()
            ->orderBy('menu_position', 'asc')
            ->orderBy('id', 'desc');
    }

    public function scopeWhereFooter($query)
    {
        return $query->where(function ($query) {
            $query->whereNotNull('footer_position')->where('footer_position', '>', 0);
        })
            ->whereParent()
            ->orderBy('footer_position', 'asc')
            ->orderBy('id', 'desc');
    }

    public function scopeWhereHomepage($query)
    {
        return $query->where(function ($query) {
            $query->whereNotNull('homepage_position')->where('homepage_position', '>', 0);
        })
            ->orderBy('homepage_position', 'asc')
            ->orderBy('id', 'desc');
    }

    public function scopeWhereFeatured($query)
    {
        return $query->where(function ($query) {
            $query->whereNotNull('featured_position')->where('featured_position', '>', 0);
        })
            ->orderBy('featured_position', 'asc')
            ->orderBy('id', 'desc');
    }

    public function getDefaultParentAttribute()
    {
        if (!empty($this->parent)) {
            return $this->parent->transform();
        }
        return null;
    }

    public function getUrlAttribute(): array
    {
        $urls = [];

        if ($this->status == self::STATUS_ACTIVE) {
            $translations = $this->relationLoaded('translations')
                ? $this->translations
                : $this->translations()->get();

            foreach ($translations as $translation) {
                $categorySlug = trim((string) ($translation->seo_slug ?: $translation->slug ?: ''));
                $routeName = "$translation->locale.products.index";
                if (\Illuminate\Support\Facades\Route::has($routeName)) {
                    $urls[strtoupper($translation->locale)] = $categorySlug !== ''
                        ? route($routeName, ['category' => $categorySlug])
                        : route($routeName);
                }
            }

            if (config('app.use_default_locale', true)) {
                $defaultLocale = config('app.fallback_locale', config('app.locale_default_frontend', config('app.locale', 'vi')));
                $defaultTrans = $translations->firstWhere('locale', $defaultLocale);
                if ($defaultTrans) {
                    $defaultSlug = trim((string) ($defaultTrans->seo_slug ?: $defaultTrans->slug ?: ''));
                    foreach (config('app.locales', ['vi', 'en']) as $loc) {
                        $upperLoc = strtoupper($loc);
                        $routeName = "$loc.products.index";
                        if (empty($urls[$upperLoc]) && \Illuminate\Support\Facades\Route::has($routeName)) {
                            $urls[$upperLoc] = $defaultSlug !== ''
                                ? route($routeName, ['category' => $defaultSlug])
                                : route($routeName);
                        }
                    }
                }
            }
        }
        return $urls;
    }

    public function getCurrentUrlAttribute()
    {
        $locale = function_exists('current_locale') ? current_locale() : app()->getLocale();
        $urls = $this->url;

        return $urls[strtoupper($locale)] ?? null;
    }

    public function getImageUrlAttribute()
    {
        return isset($this->image['path']) ? static_url($this->image['path']) : null;
    }
}
