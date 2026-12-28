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

    public const LEGACY_SLUG_MAP = [
        'vi' => [
            'linh-kien-thang-nang-o-to' => 'xich-bai-do-xe',
            'he-thong-bang-tai-hanh-ly' => 'xich-bang-tai-hanh-ly',
            'linh-kien-day-chuyen-dong-goi' => 'xich-day-chuyen-dong-goi',
            'giai-phap-tiet-kiem-dien' => 'quat-bldc',
        ],
        'en' => [
            'car-parking-lift-components' => 'car-parking-lift-chains',
            'baggage-conveyor-systems' => 'baggage-conveyor-chains',
            'packaging-line-components' => 'packaging-line-chains',
            'energy-saving-solutions' => 'bldc-industrial-fans',
        ],
    ];

    public const COLLAPSED_SINGLE_WRAPPER_SLUGS = [
        'vi' => [
            'nhom-xich-bai-do-xe',
            'xich-bang-tai-hanh-ly-logistics',
            'quat-tran-cong-nghiep-bldc',
        ],
        'en' => [
            'car-parking-lift-chain-group',
            'baggage-logistics-conveyor-chains',
            'bldc-hvls-fans',
        ],
    ];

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
        'specifications',
        'documents',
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
        'image_mobile' => 'array',
        'specifications' => 'array',
        'documents' => 'array',
    ];

    public function rules(): array
    {
        $id = request()->route('id') ?? request()->input('id');
        $locale = function_exists('current_locale') ? current_locale() : app()->getLocale();

        $noProductCollision = static function (string $attribute, $value, \Closure $fail) use ($locale): void {
            $slug = trim((string) $value);
            if ($slug === '') {
                return;
            }
            if (!\Illuminate\Support\Facades\Schema::hasTable('product_translations')) {
                return;
            }
            $collides = \Illuminate\Support\Facades\DB::table('product_translations')
                ->join('products', 'products.id', '=', 'product_translations.product_id')
                ->whereNull('products.deleted_at')
                ->where('product_translations.locale', $locale)
                ->where(function ($query) use ($slug) {
                    $query->where('product_translations.slug', $slug)
                        ->orWhere('product_translations.seo_slug', $slug);
                })
                ->exists();

            if ($collides) {
                $fail("Slug '{$slug}' đã được sử dụng bởi một sản phẩm.");
            }
        };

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
                    $noProductCollision,
                ],
                'seo_slug' => [
                    'nullable',
                    'string',
                    'max:255',
                    \Illuminate\Validation\Rule::unique('product_category_translations', 'seo_slug')
                        ->where(fn($query) => $query->where('locale', $locale))
                        ->ignore($id, 'product_category_id'),
                    $noProductCollision,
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

    public function transformFlat(?string $locale = null): array
    {
        $loc = $locale ?: (function_exists('current_locale') ? current_locale() : app()->getLocale());
        $slug = method_exists($this, 'resolveSlugForLocale')
            ? $this->resolveSlugForLocale($loc)
            : (string) ($this->seo_slug ?: $this->slug ?: '');
        $url = method_exists($this, 'resolveCanonicalUrl')
            ? $this->resolveCanonicalUrl($loc, false)
            : null;

        return [
            'id' => $this->id,
            'parent_id' => (int) ($this->parent_id ?? 0),
            'slug' => $slug,
            'title' => $this->title,
            'url' => $url,
        ];
    }

    public function transform(bool $includeDescription = false)
    {
        $locale = function_exists('current_locale') ? current_locale() : app()->getLocale();
        $parentId = (int) ($this->parent_id ?? 0);
        $children = [];

        $compactImage = static function (self $cat): ?array {
            $img = $cat->getImageDetail($cat->image);
            if (empty($img['url'])) {
                return null;
            }
            $out = [
                'url' => $img['url'],
                'alt' => $img['alt'] ?? $cat->title,
            ];
            if (!empty($img['srcset'])) {
                $out['srcset'] = $img['srcset'];
            }
            return $out;
        };

        $formatChild = static function (self $node, int $fallbackParentId, array $nodeChildren = []) use ($locale, $includeDescription, $compactImage): array {
            $nodeSlug = method_exists($node, 'resolveSlugForLocale')
                ? $node->resolveSlugForLocale($locale)
                : (string) ($node->seo_slug ?: $node->slug ?: '');
            $nodeUrl = method_exists($node, 'resolveCanonicalUrl')
                ? $node->resolveCanonicalUrl($locale, false)
                : null;

            $item = [
                'id' => $node->id,
                'parent_id' => (int) ($node->parent_id ?? $fallbackParentId),
                'slug' => $nodeSlug,
                'title' => $node->title,
                'url' => $nodeUrl,
                'position' => $node->position,
                'children' => $nodeChildren,
            ];

            $img = $compactImage($node);
            if ($img !== null) {
                $item['image'] = $img;
            }
            if ($includeDescription && !empty($node->description)) {
                $item['description'] = $node->description;
            }

            return $item;
        };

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
                ->map(function ($child) use ($formatChild) {
                    $rawGrandChildren = $child->relationLoaded('nodes')
                        ? $child->nodes
                        : ($child->relationLoaded('children')
                            ? $child->children
                            : $child->children()->active()->sortByPosition()->get());

                    $grandChildren = collect($rawGrandChildren)
                        ->where('status', self::STATUS_ACTIVE)
                        ->sortBy(fn($item) => ($item->position === null || $item->position === 0) ? PHP_INT_MAX : $item->position)
                        ->values()
                        ->map(fn($grandChild) => $formatChild($grandChild, (int) $child->id, []))
                        ->all();

                    return $formatChild($child, (int) $this->id, $grandChildren);
                })
                ->all();
        }

        $rootSlug = method_exists($this, 'resolveSlugForLocale')
            ? $this->resolveSlugForLocale($locale)
            : (string) ($this->seo_slug ?: $this->slug ?: '');
        $rootUrl = method_exists($this, 'resolveCanonicalUrl')
            ? $this->resolveCanonicalUrl($locale, false)
            : null;

        $data = [
            'id' => $this->id,
            'parent_id' => $parentId,
            'slug' => $rootSlug,
            'title' => $this->title,
            'url' => $rootUrl,
            'position' => $this->position,
            'children' => $children,
        ];

        $img = $compactImage($this);
        if ($img !== null) {
            $data['image'] = $img;
        }
        if ($includeDescription && !empty($this->description)) {
            $data['description'] = $this->description;
        }

        return $data;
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

    public function transformDetails($conditions = ['banner' => false], ?string $locale = null)
    {
        if (is_string($conditions)) {
            $locale = $conditions;
            $conditions = ['banner' => false];
        }

        $locale = $locale ?: (function_exists('current_locale') ? current_locale() : app()->getLocale());
        $defaultLocale = config('app.locale_default_frontend') ?: config('app.fallback_locale') ?: 'vi';

        $translations = $this->relationLoaded('translations')
            ? $this->translations
            : $this->translations()->get();
        $trans = $translations->firstWhere('locale', $locale);
        $fallbackTrans = ($locale !== $defaultLocale)
            ? $translations->firstWhere('locale', $defaultLocale)
            : null;

        $description = $trans?->description ?: ($fallbackTrans?->description ?: $this->description);

        $rawSpecs = $this->specifications;
        if (is_string($rawSpecs) && trim($rawSpecs) !== '') {
            $rawSpecs = json_decode($rawSpecs, true);
        }
        $specifications = [];
        if (is_array($rawSpecs)) {
            foreach ($rawSpecs as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $label = trim((string) ($row['label'] ?? $row['name'] ?? $row['title'] ?? ''));
                $value = trim((string) ($row['value'] ?? $row['val'] ?? $row['content'] ?? ''));
                if ($label !== '' && $value !== '') {
                    $specifications[] = [
                        'label' => $label,
                        'value' => $value,
                    ];
                }
            }
        }

        $rawFaqs = $trans?->faqs;
        if (empty($rawFaqs) && $fallbackTrans) {
            $rawFaqs = $fallbackTrans->faqs;
        }
        if (is_string($rawFaqs) && trim($rawFaqs) !== '') {
            $rawFaqs = json_decode($rawFaqs, true);
        }
        $faqs = [];
        if (is_array($rawFaqs)) {
            foreach ($rawFaqs as $idx => $faq) {
                if (!is_array($faq)) {
                    continue;
                }
                $question = trim((string) ($faq['question'] ?? $faq['title'] ?? ''));
                $answer = trim((string) ($faq['answer'] ?? $faq['content'] ?? ''));
                if ($question !== '' && $answer !== '') {
                    $faqs[] = [
                        'id' => 'cat-faq-' . $this->id . '-' . ($idx + 1),
                        'question' => $question,
                        'answer' => $answer,
                    ];
                }
            }
        }

        $rawDocs = $this->documents;
        if (is_string($rawDocs) && trim($rawDocs) !== '') {
            $rawDocs = json_decode($rawDocs, true);
        }
        $documents = [];
        if (is_array($rawDocs)) {
            foreach ($rawDocs as $idx => $doc) {
                if (!is_array($doc)) {
                    continue;
                }
                $title = trim((string) ($doc['title'] ?? $doc['name'] ?? ''));
                $rawUrl = trim((string) ($doc['file_url'] ?? $doc['download_url'] ?? $doc['url'] ?? ''));
                if ($rawUrl === '') {
                    continue;
                }
                $resolvedUrl = (str_starts_with($rawUrl, 'http://') || str_starts_with($rawUrl, 'https://') || str_starts_with($rawUrl, '/'))
                    ? $rawUrl
                    : (function_exists('static_url') ? (string) static_url($rawUrl) : '/' . ltrim($rawUrl, '/'));

                $documents[] = [
                    'id' => 'cat-doc-' . $this->id . '-' . ($idx + 1),
                    'title' => $title !== '' ? $title : basename((string) parse_url($resolvedUrl, PHP_URL_PATH)),
                    'file_url' => $resolvedUrl,
                    'download_url' => $resolvedUrl,
                    'has_file' => true,
                ];
            }
        }

        return [
            'id' => $this->id,
            'slug' => $this->resolveSlugForLocale($locale) ?: ($this->seo_slug ?? $this->slug),
            'title' => trim((string) ($trans?->title ?: $fallbackTrans?->title ?: $this->title ?: '')),
            'image' => $this->getImageDetail($this->image),
            'description' => is_string($description) && trim($description) !== '' ? transform_richtext($description) : null,
            'specifications' => $specifications,
            'faqs' => $faqs,
            'documents' => $documents,
            'banner' => $this->getBanner($conditions),
            'breadcrumbs' => $this->transformAsBreadcrumb($this),
            'default_parent' => $this->parent ? $this->parent->transformFlat($locale) : null,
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
            $url = '/' . ltrim($path, '/');
        } else {
            $url = static_url($path);
        }

        if (is_string($url) && function_exists('prefer_local_webp')) {
            $url = prefer_local_webp($url) ?? $url;
        }

        $detail = [
            'url' => $url,
            'path' => $path,
            'alt' => $image['alt'] ?? $this->title,
        ];

        $srcset = (is_string($url) && function_exists('resolve_local_image_srcset'))
            ? resolve_local_image_srcset($url)
            : null;
        if ($srcset !== null) {
            $detail['srcset'] = $srcset;
        }

        return $detail;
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

    public static function isReservedLegacySlug(string $slug, ?string $locale = null): bool
    {
        $needle = strtolower(trim($slug));
        if ($needle === '') {
            return false;
        }
        if ($locale !== null && isset(self::LEGACY_SLUG_MAP[$locale])) {
            return array_key_exists($needle, self::LEGACY_SLUG_MAP[$locale]);
        }
        foreach (self::LEGACY_SLUG_MAP as $map) {
            if (array_key_exists($needle, $map)) {
                return true;
            }
        }
        return false;
    }

    public static function resolveLegacySlug(string $slug, ?string $locale = null): ?string
    {
        $needle = strtolower(trim($slug));
        if ($needle === '') {
            return null;
        }
        if ($locale !== null && isset(self::LEGACY_SLUG_MAP[$locale][$needle])) {
            return self::LEGACY_SLUG_MAP[$locale][$needle];
        }
        foreach (self::LEGACY_SLUG_MAP as $map) {
            if (isset($map[$needle])) {
                return $map[$needle];
            }
        }
        return null;
    }

    public function resolveSlugForLocale(?string $locale = null): string
    {
        $locale = $locale ?: (function_exists('current_locale') ? current_locale() : app()->getLocale());
        $translations = $this->relationLoaded('translations')
            ? $this->translations
            : $this->translations()->get();

        $translation = $translations->firstWhere('locale', $locale);
        $slug = trim((string) ($translation?->seo_slug ?: $translation?->slug ?: ''));

        if ($slug === '' && config('app.use_default_locale', true)) {
            $defaultLocale = config('app.locale_default_frontend') ?: config('app.fallback_locale') ?: config('app.locale', 'vi');
            $defaultTranslation = $translations->firstWhere('locale', $defaultLocale);
            $slug = trim((string) ($defaultTranslation?->seo_slug ?: $defaultTranslation?->slug ?: ''));
        }

        if ($slug === '') {
            $slug = trim((string) ($this->seo_slug ?: $this->slug ?: ''));
        }

        return $slug;
    }

    public function resolveRootCategory(): self
    {
        $cursor = $this;
        $visited = [(int) $cursor->id => true];

        while ((int) ($cursor->parent_id ?? 0) > 0) {
            $parentId = (int) $cursor->parent_id;
            if (isset($visited[$parentId])) {
                break;
            }
            $parent = $cursor->relationLoaded('parent')
                ? $cursor->getRelation('parent')
                : self::query()->with('translations')->find($parentId);

            if (!$parent instanceof self) {
                break;
            }
            $visited[$parentId] = true;
            $cursor = $parent;
        }

        return $cursor;
    }

    public function isCollapsedToParent(?string $locale = null): bool
    {
        if ((int) ($this->parent_id ?? 0) <= 0) {
            return false;
        }

        $root = $this->resolveRootCategory();
        if ((int) $root->id === (int) $this->id) {
            return false;
        }

        // Only L1 direct children of L0 root can act as single-wrapper aliases
        if ((int) $this->parent_id !== (int) $root->id) {
            return false;
        }

        $locale = $locale ?: (function_exists('current_locale') ? current_locale() : app()->getLocale());
        $ownSlug = strtolower($this->resolveSlugForLocale($locale));
        $rootSlug = strtolower($root->resolveSlugForLocale($locale));

        if ($ownSlug !== '' && $ownSlug === $rootSlug) {
            return true;
        }

        foreach (self::COLLAPSED_SINGLE_WRAPPER_SLUGS as $wrapperSlugs) {
            if (in_array($ownSlug, $wrapperSlugs, true)) {
                return true;
            }
        }

        return false;
    }

    public function resolveCanonicalSegments(?string $locale = null): array
    {
        $locale = $locale ?: (function_exists('current_locale') ? current_locale() : app()->getLocale());
        $ownSlug = $this->resolveSlugForLocale($locale);
        if ($ownSlug === '') {
            return [];
        }

        $root = $this->resolveRootCategory();
        $rootSlug = $root->resolveSlugForLocale($locale);
        if ($rootSlug === '') {
            $rootSlug = $ownSlug;
        }

        // Map any pre-migration legacy root slug to its canonical root slug
        $mappedRoot = self::resolveLegacySlug($rootSlug, $locale);
        if ($mappedRoot !== null) {
            $rootSlug = $mappedRoot;
        }

        if ((int) $root->id === (int) $this->id || $this->isCollapsedToParent($locale)) {
            return ['category' => $rootSlug];
        }

        if (strtolower($ownSlug) === strtolower($rootSlug)) {
            return ['category' => $rootSlug];
        }

        return [
            'category' => $rootSlug,
            'subcategory' => $ownSlug,
        ];
    }

    public function resolveCanonicalUrl(?string $locale = null, bool $absolute = true): ?string
    {
        if ($this->status !== self::STATUS_ACTIVE) {
            return null;
        }

        $locale = $locale ?: (function_exists('current_locale') ? current_locale() : app()->getLocale());
        $segments = $this->resolveCanonicalSegments($locale);
        if (empty($segments['category'])) {
            return null;
        }

        $prefix = $locale === 'en' ? '/en/products' : '/san-pham';

        if (!empty($segments['subcategory'])) {
            $routeName = "{$locale}.products.subcategory";
            if (\Illuminate\Support\Facades\Route::has($routeName)) {
                return route($routeName, [
                    'category' => $segments['category'],
                    'subcategory' => $segments['subcategory'],
                ], $absolute);
            }
            $relative = $prefix . '/' . $segments['category'] . '/' . $segments['subcategory'];
            return $absolute ? url($relative) : $relative;
        }

        $routeName = "{$locale}.products.show";
        if (\Illuminate\Support\Facades\Route::has($routeName)) {
            return route($routeName, ['slug' => $segments['category']], $absolute);
        }
        $relative = $prefix . '/' . $segments['category'];
        return $absolute ? url($relative) : $relative;
    }

    public static function findActiveBySlug(string $slug, ?string $locale = null, ?self $preferredRoot = null, bool $rootsOnly = false): ?self
    {
        $clean = trim(urldecode($slug));
        if ($clean === '') {
            return null;
        }

        $candidates = [$clean];
        $mapped = self::resolveLegacySlug($clean, $locale);
        if ($mapped !== null && !in_array($mapped, $candidates, true)) {
            $candidates[] = $mapped;
        }

        $baseQuery = static function () use ($rootsOnly) {
            $q = self::query()
                ->where('status', self::STATUS_ACTIVE)
                ->with(['translations', 'parent']);
            if ($rootsOnly) {
                $q->whereParent();
            }
            return $q;
        };

        $matches = $baseQuery()
            ->whereHas('translations', function ($q) use ($candidates, $locale) {
                if ($locale !== null) {
                    $q->where('locale', $locale);
                }
                $q->where(function ($inner) use ($candidates) {
                    $inner->whereIn('seo_slug', $candidates)
                        ->orWhereIn('slug', $candidates);
                });
            })
            ->get();

        if ($matches->isEmpty() && $locale !== null) {
            $matches = $baseQuery()
                ->whereHas('translations', function ($q) use ($candidates) {
                    $q->whereIn('seo_slug', $candidates)
                        ->orWhereIn('slug', $candidates);
                })
                ->get();
        }

        if ($matches->isEmpty()) {
            return null;
        }

        if ($preferredRoot !== null) {
            $scoped = $matches->first(fn(self $cat) => (int) $cat->resolveRootCategory()->id === (int) $preferredRoot->id);
            if ($scoped instanceof self) {
                return $scoped;
            }
        }

        return $matches->sortBy(fn(self $cat) => (int) ($cat->parent_id ?? 0))->first();
    }

    public function getUrlAttribute(): array
    {
        $urls = [];

        if ($this->status == self::STATUS_ACTIVE) {
            $locales = config('app.locales', ['vi', 'en']);
            foreach ($locales as $loc) {
                $resolved = $this->resolveCanonicalUrl($loc, true);
                if ($resolved !== null) {
                    $urls[strtoupper($loc)] = $resolved;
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
