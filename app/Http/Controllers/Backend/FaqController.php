<?php

namespace App\Http\Controllers\Backend;

use App\Models\Post\Post;
use App\Models\Product\ProductCategory;
use App\Traits\HasCrudActions;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Schema;
use Inertia\Response as InertiaResponse;

class FaqController extends Controller
{
    use HasCrudActions {
        form as traitForm;
    }

    public $model = Post::class;

    public function form($id = null)
    {
        $response = $this->traitForm($id);

        if ($response instanceof InertiaResponse) {
            return $response
                ->with('productCategories', $this->getProductCategoryOptions())
                ->with('faqTypes', $this->getFaqTypeOptions());
        }

        return $response;
    }

    private function beforeIndex($query)
    {
        $query->whereIn('type', [Post::TYPE_FAQ, Post::TYPE_PRODUCT_FAQ]);

        $typeFilter = request()->input('filters.type');
        if (is_string($typeFilter) && in_array($typeFilter, [Post::TYPE_FAQ, Post::TYPE_PRODUCT_FAQ], true)) {
            $query->where('type', $typeFilter);
        }

        return $query
            ->orderBy('type', 'asc')
            ->orderByPosition()
            ->orderBy('id', 'asc');
    }

    private function afterForm($item)
    {
        if ($item instanceof Post) {
            $data = $item->toArray();
            $data['type'] = in_array($item->type, [Post::TYPE_FAQ, Post::TYPE_PRODUCT_FAQ], true)
                ? $item->type
                : Post::TYPE_FAQ;
            $data['position'] = $item->position ?? 0;
            $data['product_category_ids'] = Schema::hasTable('post_product_categories')
                ? $item->faqProductCategories()
                    ->pluck('product_categories.id')
                    ->map(static fn($id): string => (string) $id)
                    ->values()
                    ->all()
                : [];

            return $data;
        }

        if (is_array($item)) {
            $item['type'] = in_array($item['type'] ?? null, [Post::TYPE_FAQ, Post::TYPE_PRODUCT_FAQ], true)
                ? $item['type']
                : Post::TYPE_FAQ;
            $item['position'] = $item['position'] ?? 0;
            $item['product_category_ids'] = [];
        }

        return $item;
    }

    private function beforeStore(Request $request, $rules)
    {
        $type = $request->input('type');
        if (!is_string($type) || trim($type) === '') {
            $type = Post::TYPE_FAQ;
        }

        $rawPosition = $request->input('position');
        $position = ($rawPosition === null || $rawPosition === '') ? 0 : $rawPosition;

        $categoryIds = $this->extractProductCategoryIds($request->input('product_category_ids', []));

        $request->merge([
            'type' => $type,
            'position' => $position,
            'product_category_ids' => $categoryIds,
        ]);
        $request['type'] = $type;
        $request['position'] = $position;
        $request['product_category_ids'] = $categoryIds;

        $rules['type'] = 'required|string|in:' . Post::TYPE_FAQ . ',' . Post::TYPE_PRODUCT_FAQ;
        $rules['position'] = 'nullable|integer|min:0';
        $rules['product_category_ids'] = 'nullable|array';
        $rules['product_category_ids.*'] = 'integer|exists:product_categories,id';

        return $rules;
    }

    private function afterStore(Request $request, $resource)
    {
        if ($resource instanceof Post) {
            if (Schema::hasTable('post_product_categories')) {
                if ($resource->type === Post::TYPE_PRODUCT_FAQ) {
                    $categoryIds = $this->extractProductCategoryIds($request->input('product_category_ids', []));
                    $resource->faqProductCategories()->sync($categoryIds);
                } else {
                    $resource->faqProductCategories()->detach();
                }
            }

            Post::clearPostCaches($resource);
        }

        return $resource;
    }

    private function extractProductCategoryIds(mixed $raw): array
    {
        if (!is_array($raw)) {
            return [];
        }

        $ids = [];
        foreach ($raw as $entry) {
            if (is_array($entry) && isset($entry['id']) && is_numeric($entry['id'])) {
                $ids[] = (int) $entry['id'];
            } elseif (is_object($entry) && isset($entry->id) && is_numeric($entry->id)) {
                $ids[] = (int) $entry->id;
            } elseif (is_scalar($entry) && is_numeric($entry)) {
                $ids[] = (int) $entry;
            }
        }

        return array_values(array_unique(array_filter($ids, static fn(int $id): bool => $id > 0)));
    }

    private function getFaqTypeOptions(): array
    {
        return [
            [
                'id' => Post::TYPE_FAQ,
                'label' => 'Trang Liên hệ & Quy trình',
            ],
            [
                'id' => Post::TYPE_PRODUCT_FAQ,
                'label' => 'Trang Chi tiết sản phẩm (theo danh mục)',
            ],
        ];
    }

    private function getProductCategoryOptions(): array
    {
        if (!Schema::hasTable('product_categories')) {
            return [];
        }

        try {
            $items = ProductCategory::query()
                ->with('translations')
                ->orderBy('parent_id')
                ->orderBy('position')
                ->orderBy('id')
                ->get()
                ->map(static function (ProductCategory $cat): array {
                    return [
                        'id' => $cat->id,
                        'title' => (string) ($cat->title ?: ('#' . $cat->id)),
                        'parent_id' => (int) ($cat->parent_id ?? 0),
                        'slug' => (string) ($cat->seo_slug ?: $cat->slug ?: ''),
                    ];
                })
                ->values()
                ->all();

            return array_values(array_map(
                static fn(array $cat): array => [
                    'id' => (string) $cat['id'],
                    'title' => $cat['title'],
                    'parent_id' => $cat['parent_id'],
                    'slug' => $cat['slug'],
                ],
                ProductCategory::buildCategoryTree($items)
            ));
        } catch (\Throwable $e) {
            report($e);
            return [];
        }
    }

    private function getTable()
    {
        return 'Faqs';
    }
}
