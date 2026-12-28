<?php

namespace App\Models\Post;

use App\Models\BaseModel;
use \Illuminate\Support\Facades\Route;
use App\Models\Post\PostCategory;
use App\Models\Product\Product;
use App\Models\Product\ProductCategory;
use App\Traits\Searchable;
use App\Traits\Translatable;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Spiritix\LadaCache\Database\LadaCacheTrait;

class Post extends BaseModel
{
    use LadaCacheTrait;
    use HasFactory, SoftDeletes, Searchable, Translatable;

    public const STATUS_ACTIVE = 'ACTIVE';
    public const STATUS_INACTIVE = 'INACTIVE';

    public const TYPE_POST = 'POST';
    public const TYPE_FEEDBACK = 'FEEDBACK';
    public const TYPE_MEMBER = 'MEMBER';
    public const TYPE_FAQ = 'FAQ';
    public const TYPE_PRODUCT_FAQ = 'PRODUCT_FAQ';

    public const TYPE_LEARNING_ENV = 'LEARNING_ENV';
    public const TYPE_PRIZE = 'PRIZE';
    public const TYPE_PROJECT = 'PROJECT';
    public const TYPE_DOCUMENT = 'DOCUMENT';

    public const STATUS_LIST = [
        self::STATUS_ACTIVE => 'Kích hoạt',
        self::STATUS_INACTIVE => 'Tắt',
    ];

    public const TYPE_LIST = [
        self::TYPE_FEEDBACK => 'Feedback',
        self::TYPE_POST => 'Bài viết',
        self::TYPE_MEMBER => 'Đội ngũ',
        self::TYPE_FAQ => 'FAQ (Liên hệ & Quy trình)',
        self::TYPE_PRODUCT_FAQ => 'FAQ (Chi tiết sản phẩm)',

        self::TYPE_LEARNING_ENV => 'Môi trường học',
        self::TYPE_PRIZE => 'Giải thưởng',
        self::TYPE_PROJECT => 'Đồ án',
        self::TYPE_DOCUMENT => 'Tài liệu',
    ];

    public $with = ['translations', 'categories'];

    public $fillable = [
        'status',
        'published_at',
        'content_updated_at',
        'is_home',
        'type',
        'is_featured',
        'position',
        'download',
        'home_position',
        'footer_position',
        'view_count',
        'virtual_views',
        'image',
        'banner',
        'banner_mobile',
        'show_table_of_contents',
        'link',
        'icon',
        'price',
        'author_avatar',
        'images',
        'link_video',

        'inject_head',
        'inject_body_start',
        'inject_body_end',

        'created_by',
        'updated_by',
        'deleted_by',
    ];

    public $translatedAttributes = [
        'slug',
        'locale',
        'title',
        'author',
        'description',
        'content',
        'sliders',
        'take_note',

        'author_name',
        'reviewer_name',
        'reviewer_title',
        'contact',
        'industry',
        'year',
        'email',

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
        'image' => 'array',
        'images' => 'array',
        'icon' => 'array',
        'banner' => 'array',
        'banner_mobile' => 'array',
        'author_avatar' => 'array',
    ];

    public function rules()
    {
        return [
            'title' => 'required|string|max:255',
            'position' => 'nullable|integer|min:0',
            'price' => 'nullable',
            'view_count' => 'nullable|integer',
            'virtual_views' => 'nullable|integer',
        ];
    }

    protected $searchable = [
        'columns' => [
            'post_translations.title' => 10,
            'post_translations.id' => 5,
            'post_translations.slug' => 5,
        ],
        'joins' => [
            'post_translations' => ['post_translations.post_id', 'posts.id'],
        ],
    ];

    protected $appends = ['url'];

    protected static function booted()
    {
        static::saving(function (self $model) {
            if (request()->route() !== null && empty($model->published_at)) {
                $model->published_at = request()->input('published_at') ?? now();
            }
        });

        static::saved(function (self $model) {
            if (request()->route() !== null) {
                $model->saveRelatedPosts($model);
                $model->saveCategories($model);
                $model->saveP($model);
                $model->saveProducts($model);
            }

            static::clearPostCaches($model);
        });

        static::deleted(function (self $model) {
            static::clearPostCaches($model);
        });
    }

    public static function clearPostCaches(?self $model = null): void
    {
        $locales = config('app.locales', ['vi', 'en']);
        $slugs = [];
        $postId = $model?->id;

        if ($model) {
            if (!empty($model->slug)) {
                $slugs[] = $model->slug;
            }
            if (!empty($model->seo_slug)) {
                $slugs[] = $model->seo_slug;
            }
            if ($model->relationLoaded('translations') || method_exists($model, 'translations')) {
                try {
                    foreach ($model->translations()->get() as $translation) {
                        if (!empty($translation->slug)) {
                            $slugs[] = $translation->slug;
                        }
                        if (!empty($translation->seo_slug)) {
                            $slugs[] = $translation->seo_slug;
                        }
                    }
                } catch (\Throwable $e) {
                    // Ignore if table not ready
                }
            }
        }
        $slugs = array_values(array_unique(array_filter($slugs)));

        foreach ($locales as $locale) {
            Cache::forget('prizes_index_' . $locale);
            Cache::forget('projects_index_' . $locale);
            Cache::forget('posts_index_' . $locale);
            Cache::forget('history_index_' . $locale);
            Cache::forget('process_index_' . $locale);
            Cache::forget('documents_index_' . $locale);
            Cache::forget('documents_library_' . $locale);
            Cache::forget('agencies_index_' . $locale);
            Cache::forget('contact_index_' . $locale);
            Cache::forget('frontend_faqs_' . $locale);
            Cache::forget('feedback_index_' . $locale);
            Cache::forget('galleries_index_' . $locale);
            Cache::forget('home_page_data_' . $locale);
            Cache::forget('inertia_layout_shared_data_' . $locale);
            Cache::forget('search_page_data_' . $locale . '_');

            if ($postId) {
                Cache::forget('related_posts_' . $postId . '_' . $locale);
            }

            foreach ($slugs as $slug) {
                Cache::forget('project_show_' . $slug . '_' . $locale);
                Cache::forget('prize_show_' . $slug . '_' . $locale);
                Cache::forget('post_show_' . $slug . '_' . $locale);
            }

            for ($i = 1; $i <= 5; $i++) {
                Cache::forget('projects_index_' . $locale . '_page_' . $i);
                Cache::forget('prizes_index_' . $locale . '_page_' . $i);
            }
        }
    }
    public function saveP($model)
    {
        if ($model->type == self::TYPE_PRIZE) {
            if (!request()->has('related_awards')) return;
            $relatedPosts = array_column(request()->input('related_awards', []), 'id');
            $model->relatedPosts()->sync($relatedPosts, 'id');
        }
    }

    public function saveCategories($model)
    {
        if (!request()->has('categories')) return;
        $categories = array_column(request()->input('categories', []), 'id');
        $model->categories()->sync($categories, 'id');
    }

    public function saveProducts($model)
    {
        if (!request()->has('products')) return;
        $categories = array_column(request()->input('products', []), 'id');
        $model->products()->sync($categories, 'id');
    }

    public function saveRelatedPosts($model)
    {
        if ($model->type == self::TYPE_POST) {
            if (!request()->has('related_posts')) return;
            $relatedPosts = array_column(request()->input('related_posts', []), 'id');
            $model->relatedPosts()->sync($relatedPosts, 'id');
        }
    }

    public function categories()
    {
        return $this->belongsToMany(
            PostCategory::class,
            'post_ref_categories',
            'post_id',
            'post_category_id'
        );
    }

    public function tags()
    {
        return $this->belongsToMany(
            \JamstackVietnam\Tag\Models\Tag::class,
            'post_ref_tags',
            'post_id',
            'tag_id'
        );
    }


    public function relatedPosts()
    {
        return $this->belongsToMany(
            self::class,
            'related_posts',
            'post_id',
            'related_post_id'
        );
    }

    public function relatedAwards()
    {
        return $this->belongsToMany(
            self::class,
            'related_posts',
            'post_id',
            'related_post_id'
        );
    }

    public function getPostRelatedIdsAttribute()
    {
        return $this->relatedPosts;
    }

    public function getUrlAttribute(): array
    {
        $urls = [];
        $default_locale = config('app.locale');

        if (!$this->status == self::STATUS_ACTIVE || !$this->type) {
            return $urls;
        }

        // Map type => route name prefix
        $routeMap = [
            self::TYPE_POST => 'posts',
            self::TYPE_FEEDBACK => 'feedbacks',
            self::TYPE_MEMBER => 'members',
            self::TYPE_FAQ => 'faqs',
        ];

        if (!isset($routeMap[$this->type])) {
            return $urls; // Không có route tương ứng
        }

        $routePrefix = $routeMap[$this->type];

        if (!Route::has("{$default_locale}.{$routePrefix}.show")) {
            return $urls;
        }

        foreach ($this->translations as $translation) {
            $locale = $translation->locale;
            $slug = $translation->seo_slug ?? $translation->slug;

            if (Route::has("{$locale}.{$routePrefix}.show")) {
                $urls[strtoupper($locale)] = route("{$locale}.{$routePrefix}.show", [
                    'slug' => $slug,
                ]);
            }
        }

        return $urls;
    }


    public function getCategoryAttribute()
    {
        return $this->categories
            ->where('status', PostCategory::STATUS_ACTIVE)
            ->sortBy([['parent_id', 'desc']])
            ->values()
            ->first()?->transform();
    }

    public function getPosts()
    {
        return static::query()
            ->active()
            ->where('type', self::TYPE_POST)
            ->get();
    }

    public function getDocuments()
    {
        return static::query()
            ->active()
            ->where('type', self::TYPE_DOCUMENT)
            ->orderByPosition()
            ->orderBy('id', 'desc')
            ->get();
    }

    public function getProjects()
    {
        return static::query()
            ->active()
            ->where('type', self::TYPE_PROJECT)
            ->get();
    }

    public function getPrizes()
    {
        return static::query()
            ->active()
            ->where('type', self::TYPE_PRIZE)
            ->get();
    }

    public function getIsActiveAttribute()
    {
        return $this->status === self::STATUS_ACTIVE &&
            $this->published_at <= now();
    }

    public function scopeActive($query)
    {
        return $query->whereLocaleActive()
            ->where('status', self::STATUS_ACTIVE)
            ->where('published_at', '<=', now());
    }

    public function scopeOrdered($query)
    {
        return $query->orderByRaw('CASE WHEN position IS NULL OR position = 0 THEN 1 ELSE 0 END, position ASC')
            ->orderBy('id', 'desc');
    }

    public function scopeWhereMenuFooter($query)
    {
        return $query->where(function ($query) {
            $query
                ->whereNotNull('footer_position')
                ->where('footer_position', '>', 0);
        })
            ->orderBy('footer_position', 'asc')
            ->orderBy('id', 'desc');
    }

    public function scopeActiveCategories($query)
    {
        return $query->whereHas('categories', function ($query) {
            $query->active();
        });
    }

    public function scopeWherePosts($query)
    {
        return $query->where('type', self::TYPE_POST);
    }

    public function scopeWhereFeedback($query)
    {
        return $query->where('type', self::TYPE_FEEDBACK);
    }

    public function scopeWhereMembers($query)
    {
        return $query->where('type', self::TYPE_MEMBER);
    }

    public function scopeWherePrizes($query)
    {
        return $query->where('type', self::TYPE_PRIZE);
    }

    public function scopeWhereLearningEnv($query)
    {
        return $query->where('type', self::TYPE_LEARNING_ENV);
    }

    public function products()
    {
        return $this->belongsToMany(
            Product::class,
            'product_ref_posts',
            'post_id',
            'product_id'
        );
    }

    public function faqProductCategories()
    {
        return $this->belongsToMany(
            ProductCategory::class,
            'post_product_categories',
            'post_id',
            'product_category_id'
        );
    }

    public static function formatFaqAnswer(?string $raw): string
    {
        if ($raw === null || trim($raw) === '') {
            return '';
        }

        $text = str_replace(["\r\n", "\r"], "\n", $raw);

        // Convert HTML line breaks & list items into clean plain-text lines before stripping tags
        $text = preg_replace('/<br\s*\/?>/i', "\n", $text) ?? $text;
        $text = preg_replace(
            '/<li[^>]*>(?:\s*<p[^>]*>)?\s*(?:(?:•|-|&bull;)(?:&nbsp;|\x{00A0}|\s)*)?/iu',
            "\n• ",
            $text
        ) ?? $text;
        $text = preg_replace('/<\/(?:li|p|div|ul|ol)>/i', "\n", $text) ?? $text;

        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace("\u{00A0}", ' ', $text);

        $rawLines = explode("\n", $text);
        $cleanLines = [];
        foreach ($rawLines as $line) {
            $trimmed = trim((string) preg_replace('/[ \t]+/', ' ', $line));
            if ($trimmed === '') {
                if (!empty($cleanLines) && end($cleanLines) !== '') {
                    $cleanLines[] = '';
                }
                continue;
            }

            // Avoid blank lines immediately before a bullet item so lists render tightly
            if (str_starts_with($trimmed, '• ') && !empty($cleanLines) && end($cleanLines) === '') {
                array_pop($cleanLines);
            }

            $cleanLines[] = $trimmed;
        }

        while (!empty($cleanLines) && end($cleanLines) === '') {
            array_pop($cleanLines);
        }

        $formatted = implode("\n", $cleanLines);
        $formatted = preg_replace("/\n{3,}/", "\n\n", $formatted) ?? $formatted;

        return trim($formatted);
    }

    public function transform($conditions = ['categories' => false])
    {
        $categories = $this->categories
            ->where('status', self::STATUS_ACTIVE)
            ->values()
            ->map(fn($item) => $item->transform());

        $data = [
            'id' => $this->id,
            'title' => $this->title,
            'link_video' => $this->link_video,
            'slug' => $this->seo_slug ?? $this->slug,
            'published_at' => $this->published_at,
            'description' => $this->description,
            'category' => $this->category,
            'categories' => $categories,
            'image' => $this->getImageDetail($this->image),
            'icon' => $this->getImageDetail($this->icon),
            'url' => $this->current_url,
            'link' => $this->link,
            'price' => $this->price,

            'images' => array_map(fn($img) => $this->getImageDetail($img), $this->images ?? []),
            'author_avatar' => $this->getImageDetail($this->author_avatar),
            'author_name' => $this->author_name,
            'reviewer_name' => $this->reviewer_name,
            'reviewer_title' => $this->reviewer_title,
            'contact' => $this->contact,
            'industry' => $this->industry,
            'year' => $this->year,
            'email' => $this->email,
            'content' => transform_richtext($this->content),
            'related_awards' => $this->relationLoaded('relatedAwards') ? $this->related_awards : null,
        ];

        if (isset($conditions['categories']) && $conditions['categories']) {
            $data['categories'] = $this->categories
                ->where('status', self::STATUS_ACTIVE)
                ->values()
                ->map(fn($item) => $item->transform());
        }

        return $data;
    }

    public function transformApi()
    {
        $data = [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->seo_slug ?? $this->slug,
            'price' => $this->price,
        ];

        return $data;
    }

    public function transformWithProducts()
    {

        $data = [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->seo_slug ?? $this->slug,
            'description' => $this->description,
            'image' => $this->getImageDetail($this->image),
            'icon' => $this->getImageDetail($this->icon),
            'products' => $this->products->map(fn($item) => $item->transform())
        ];

        return $data;
    }

    public function transformFeedback()
    {
        $data = [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->seo_slug ?? $this->slug,
            'description' => $this->description,
            'content' => $this->content,
            'category' => $this->category,
            'image' => $this->getImageDetail($this->image),
            'link' => $this->link,
            'icon' => $this->icon,
        ];

        return $data;
    }

    public function transformMember()
    {
        $data = [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->seo_slug ?? $this->slug,
            'description' => $this->description,
            'image' => $this->getImageDetail($this->image),
            'content' => $this->content,
        ];

        return $data;
    }

    public function transformFaqs()
    {
        $viTranslation = method_exists($this, 'translate') ? $this->translate('vi', false) : null;
        $title = $this->title ?: ($viTranslation?->title ?? '');
        $rawAnswer = $this->content
            ?: $this->description
            ?: ($viTranslation?->content ?: ($viTranslation?->description ?: ''));
        $cleanAnswer = self::formatFaqAnswer((string) $rawAnswer);

        $data = [
            'id' => $this->id,
            'title' => $title,
            'question' => $title,
            'content' => $rawAnswer,
            'answer' => $cleanAnswer !== '' ? $cleanAnswer : trim((string) $rawAnswer),
        ];

        return $data;
    }

    public static function getFrontendFaqs(?string $locale = null): array
    {
        $targetLocale = $locale ?: (function_exists('current_locale') ? current_locale() : app()->getLocale());
        $isEn = $targetLocale === 'en';

        $defaultFaqsVi = [
            [
                'id' => 1,
                'title' => 'Tôi chưa có mã phụ tùng hoặc bản vẽ chính xác, Thành Khang có hỗ trợ khảo sát tại hiện trường không?',
                'question' => 'Tôi chưa có mã phụ tùng hoặc bản vẽ chính xác, Thành Khang có hỗ trợ khảo sát tại hiện trường không?',
                'content' => '<p>Khi chưa có mã chính xác, quý khách có thể gửi ảnh thực tế của linh kiện cũ, thông số kích thước, điều kiện vận hành hoặc tên/model thiết bị qua form tư vấn, email hoặc Zalo để đội ngũ Thành Khang đối chiếu và đề xuất dòng vật tư tương thích.</p>',
                'answer' => 'Khi chưa có mã chính xác, quý khách có thể gửi ảnh thực tế của linh kiện cũ, thông số kích thước, điều kiện vận hành hoặc tên/model thiết bị qua form tư vấn, email hoặc Zalo để đội ngũ Thành Khang đối chiếu và đề xuất dòng vật tư tương thích.',
            ],
            [
                'id' => 2,
                'title' => 'Để nhận được bảng báo giá kỹ thuật (RFQ) nhanh và chính xác nhất, tôi cần cung cấp những thông tin gì?',
                'question' => 'Để nhận được bảng báo giá kỹ thuật (RFQ) nhanh và chính xác nhất, tôi cần cung cấp những thông tin gì?',
                'content' => '<p>Để nhận báo giá nhanh và chuẩn xác cho tay vịn Semperit, xích thang cuốn, xích công nghiệp hoặc quạt công nghiệp, quý khách nên cung cấp:</p><ul><li>Tên/mã sản phẩm hoặc quy cách kích thước cần mua (hoặc thông số/ảnh/bản vẽ nếu cần đối chiếu mã thay thế)</li><li>Số lượng dự kiến và thời gian giao hàng mong muốn</li><li>Ngành/ứng dụng sử dụng (thang cuốn tại nhà ga, sân bay, trung tâm thương mại; dây chuyền sản xuất/đóng gói; đơn vị chế tạo máy hoặc công ty lắp đặt/bảo trì)</li><li>Thông tin liên hệ của doanh nghiệp</li></ul>',
                'answer' => "Để nhận báo giá nhanh và chuẩn xác cho tay vịn Semperit, xích thang cuốn, xích công nghiệp hoặc quạt công nghiệp, quý khách nên cung cấp:\n• Tên/mã sản phẩm hoặc quy cách kích thước cần mua (hoặc thông số/ảnh/bản vẽ nếu cần đối chiếu mã thay thế)\n• Số lượng dự kiến và thời gian giao hàng mong muốn\n• Ngành/ứng dụng sử dụng (thang cuốn tại nhà ga, sân bay, trung tâm thương mại; dây chuyền sản xuất/đóng gói; đơn vị chế tạo máy hoặc công ty lắp đặt/bảo trì)\n• Thông tin liên hệ của doanh nghiệp",
            ],
            [
                'id' => 3,
                'title' => 'Thành Khang có cung cấp phụ tùng thang cuốn, xích tải theo quy cách phi tiêu chuẩn hoặc custom không?',
                'question' => 'Thành Khang có cung cấp phụ tùng thang cuốn, xích tải theo quy cách phi tiêu chuẩn hoặc custom không?',
                'content' => '<p>Với các quy cách đặc thù hoặc nhu cầu đặt hàng theo yêu cầu riêng, Thành Khang sẽ tiếp nhận thông số kỹ thuật, bản vẽ hoặc quy cách cụ thể để làm việc với nguồn cung chính hãng và báo rõ khả năng đáp ứng, tiến độ nhập khẩu cũng như điều kiện đặt hàng trước khi chốt đơn. Các dòng linh kiện thang cuốn (bao gồm tay vịn thang cuốn Semperit phân phối độc quyền tại Việt Nam), xích thang cuốn, xích công nghiệp và quạt công nghiệp đều được tư vấn quy cách rõ ràng ngay từ bước báo giá.</p>',
                'answer' => 'Với các quy cách đặc thù hoặc nhu cầu đặt hàng theo yêu cầu riêng, Thành Khang sẽ tiếp nhận thông số kỹ thuật, bản vẽ hoặc quy cách cụ thể để làm việc với nguồn cung chính hãng và báo rõ khả năng đáp ứng, tiến độ nhập khẩu cũng như điều kiện đặt hàng trước khi chốt đơn. Các dòng linh kiện thang cuốn (bao gồm tay vịn thang cuốn Semperit phân phối độc quyền tại Việt Nam), xích thang cuốn, xích công nghiệp và quạt công nghiệp đều được tư vấn quy cách rõ ràng ngay từ bước báo giá.',
            ],
            [
                'id' => 4,
                'title' => 'Thời gian giao hàng và tiến độ cung ứng phụ tùng thường mất bao lâu?',
                'question' => 'Thời gian giao hàng và tiến độ cung ứng phụ tùng thường mất bao lâu?',
                'content' => '<p>Tiến độ giao hàng phụ thuộc vào từng mã vật tư và tình trạng kho tại thời điểm đặt hàng:</p><ul><li>Với các quy cách có sẵn trong kho, Thành Khang tiến hành xuất kho và giao hàng theo lịch thống nhất sau khi xác nhận đơn</li><li>Với các mặt hàng đặt nhập khẩu hoặc quy cách đặt trước, thời gian giao hàng được báo cụ thể theo từng lô hàng và tiến độ dự án trước khi đặt cọc/chốt PO</li></ul>',
                'answer' => "Tiến độ giao hàng phụ thuộc vào từng mã vật tư và tình trạng kho tại thời điểm đặt hàng:\n• Với các quy cách có sẵn trong kho, Thành Khang tiến hành xuất kho và giao hàng theo lịch thống nhất sau khi xác nhận đơn\n• Với các mặt hàng đặt nhập khẩu hoặc quy cách đặt trước, thời gian giao hàng được báo cụ thể theo từng lô hàng và tiến độ dự án trước khi đặt cọc/chốt PO",
            ],
            [
                'id' => 5,
                'title' => 'Sản phẩm do Thành Khang cung ứng có đầy đủ chứng chỉ CO/CQ và hóa đơn VAT không?',
                'question' => 'Sản phẩm do Thành Khang cung ứng có đầy đủ chứng chỉ CO/CQ và hóa đơn VAT không?',
                'content' => '<p>Có. Thành Khang cung cấp đầy đủ hóa đơn VAT và hồ sơ chứng từ CO/CQ tương ứng với từng lô hàng/đơn hàng theo thỏa thuận, hỗ trợ khách hàng hoàn tất thủ tục pháp lý, kiểm soát chất lượng và nghiệm thu thuận lợi.</p>',
                'answer' => 'Có. Thành Khang cung cấp đầy đủ hóa đơn VAT và hồ sơ chứng từ CO/CQ tương ứng với từng lô hàng/đơn hàng theo thỏa thuận, hỗ trợ khách hàng hoàn tất thủ tục pháp lý, kiểm soát chất lượng và nghiệm thu thuận lợi.',
            ],
            [
                'id' => 6,
                'title' => 'Chính sách bảo hành sau bàn giao như thế nào?',
                'question' => 'Chính sách bảo hành sau bàn giao như thế nào?',
                'content' => '<p>Thành Khang áp dụng chính sách bảo hành vật tư theo tiêu chuẩn của nhà sản xuất/hãng cung cấp cho các lỗi thuộc về sản phẩm trong điều kiện sử dụng đúng quy cách.</p>',
                'answer' => 'Thành Khang áp dụng chính sách bảo hành vật tư theo tiêu chuẩn của nhà sản xuất/hãng cung cấp cho các lỗi thuộc về sản phẩm trong điều kiện sử dụng đúng quy cách.',
            ],
        ];

        $defaultFaqsEn = [
            [
                'id' => 1,
                'title' => 'I do not have the exact part number or drawing yet. Can Thanh Khang assist with part identification or on-site assessment?',
                'question' => 'I do not have the exact part number or drawing yet. Can Thanh Khang assist with part identification or on-site assessment?',
                'content' => '<p>If you do not have the exact part number, you can send real photos of the existing component, dimensional measurements, operating conditions, or equipment brand/model via our consultation form, email, or Zalo so the Thanh Khang team can cross-reference and recommend compatible replacement parts.</p>',
                'answer' => 'If you do not have the exact part number, you can send real photos of the existing component, dimensional measurements, operating conditions, or equipment brand/model via our consultation form, email, or Zalo so the Thanh Khang team can cross-reference and recommend compatible replacement parts.',
            ],
            [
                'id' => 2,
                'title' => 'What information should I provide to receive a fast and accurate technical quotation (RFQ)?',
                'question' => 'What information should I provide to receive a fast and accurate technical quotation (RFQ)?',
                'content' => '<p>To receive a fast and accurate quotation for Semperit handrails, escalator chains, industrial chains, or industrial fans, please provide:</p><ul><li>Product name/code or required dimensions and specifications (or technical parameters, photos, or drawings if replacement cross-referencing is needed)</li><li>Estimated quantity and desired delivery schedule</li><li>Industry/application (escalators in stations, airports, or shopping malls; production/packaging lines; machinery manufacturers; or installation/maintenance contractors)</li><li>Your company contact information</li></ul>',
                'answer' => "To receive a fast and accurate quotation for Semperit handrails, escalator chains, industrial chains, or industrial fans, please provide:\n• Product name/code or required dimensions and specifications (or technical parameters, photos, or drawings if replacement cross-referencing is needed)\n• Estimated quantity and desired delivery schedule\n• Industry/application (escalators in stations, airports, or shopping malls; production/packaging lines; machinery manufacturers; or installation/maintenance contractors)\n• Your company contact information",
            ],
            [
                'id' => 3,
                'title' => 'Does Thanh Khang supply escalator spare parts and conveyor chains in non-standard or custom specifications?',
                'question' => 'Does Thanh Khang supply escalator spare parts and conveyor chains in non-standard or custom specifications?',
                'content' => '<p>For special specifications or custom-made requirements, Thanh Khang receives your technical parameters, drawings, or specific dimensions to coordinate directly with genuine manufacturers and clearly advise on feasibility, import lead times, and ordering terms prior to order confirmation. Escalator components (including Semperit escalator handrails exclusively distributed in Vietnam), escalator chains, industrial chains, and industrial fans are all clearly specified from the quotation stage.</p>',
                'answer' => 'For special specifications or custom-made requirements, Thanh Khang receives your technical parameters, drawings, or specific dimensions to coordinate directly with genuine manufacturers and clearly advise on feasibility, import lead times, and ordering terms prior to order confirmation. Escalator components (including Semperit escalator handrails exclusively distributed in Vietnam), escalator chains, industrial chains, and industrial fans are all clearly specified from the quotation stage.',
            ],
            [
                'id' => 4,
                'title' => 'How long does spare parts delivery and supply lead time typically take?',
                'question' => 'How long does spare parts delivery and supply lead time typically take?',
                'content' => '<p>Delivery lead time depends on the specific part code and warehouse availability at the time of ordering:</p><ul><li>For in-stock specifications, Thanh Khang dispatches and delivers according to the agreed schedule after order confirmation</li><li>For imported items or made-to-order specifications, delivery lead times are quoted specifically per shipment batch and project schedule prior to deposit/PO confirmation</li></ul>',
                'answer' => "Delivery lead time depends on the specific part code and warehouse availability at the time of ordering:\n• For in-stock specifications, Thanh Khang dispatches and delivers according to the agreed schedule after order confirmation\n• For imported items or made-to-order specifications, delivery lead times are quoted specifically per shipment batch and project schedule prior to deposit/PO confirmation",
            ],
            [
                'id' => 5,
                'title' => 'Do products supplied by Thanh Khang come with full CO/CQ certificates and VAT invoices?',
                'question' => 'Do products supplied by Thanh Khang come with full CO/CQ certificates and VAT invoices?',
                'content' => '<p>Yes. Thanh Khang provides full VAT invoices and CO/CQ certification documents corresponding to each shipment or order as agreed, supporting customers with legal compliance, quality control, and smooth project handover.</p>',
                'answer' => 'Yes. Thanh Khang provides full VAT invoices and CO/CQ certification documents corresponding to each shipment or order as agreed, supporting customers with legal compliance, quality control, and smooth project handover.',
            ],
            [
                'id' => 6,
                'title' => 'What is the warranty policy after delivery?',
                'question' => 'What is the warranty policy after delivery?',
                'content' => '<p>Thanh Khang applies a component warranty policy in accordance with the manufacturer/supplier\'s standards for product defects under proper operating and specification conditions.</p>',
                'answer' => 'Thanh Khang applies a component warranty policy in accordance with the manufacturer/supplier\'s standards for product defects under proper operating and specification conditions.',
            ],
        ];

        $defaultFaqs = $isEn ? $defaultFaqsEn : $defaultFaqsVi;

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('posts') && \Illuminate\Support\Facades\Schema::hasTable('post_translations')) {
                $defaultLocale = config('app.locale_default_frontend') ?: config('app.fallback_locale') ?: 'vi';
                $useFallback = (bool) config('app.use_default_locale', true);

                $posts = static::query()
                    ->where('type', self::TYPE_FAQ)
                    ->where('status', self::STATUS_ACTIVE)
                    ->where(function ($query) {
                        $query->whereNull('published_at')
                            ->orWhere('published_at', '<=', now());
                    })
                    ->whereHas('translations', function ($query) use ($targetLocale, $defaultLocale, $useFallback) {
                        $query->where('locale', $targetLocale);
                        if ($useFallback && $defaultLocale !== $targetLocale) {
                            $query->orWhere('locale', $defaultLocale);
                        }
                    })
                    ->orderByPosition()
                    ->orderBy('id', 'asc')
                    ->with('translations')
                    ->get();

                if ($posts->isNotEmpty()) {
                    return $posts->map(function ($item) use ($targetLocale, $defaultLocale) {
                        $translations = $item->relationLoaded('translations')
                            ? $item->translations
                            : $item->translations()->get();
                        $trans = $translations->firstWhere('locale', $targetLocale);
                        $fallbackTrans = $targetLocale !== $defaultLocale
                            ? $translations->firstWhere('locale', $defaultLocale)
                            : null;

                        $title = trim((string) ($trans?->title ?: $fallbackTrans?->title ?: $item->title ?: ''));
                        $rawAnswer = $trans?->content
                            ?: ($trans?->description
                            ?: ($fallbackTrans?->content
                            ?: ($fallbackTrans?->description
                            ?: ($item->content ?: ($item->description ?: '')))));
                        $cleanAnswer = self::formatFaqAnswer((string) $rawAnswer);

                        return [
                            'id' => $item->id,
                            'title' => $title,
                            'question' => $title,
                            'content' => $rawAnswer,
                            'answer' => $cleanAnswer !== '' ? $cleanAnswer : trim((string) $rawAnswer),
                        ];
                    })->filter(fn($faq) => $faq['question'] !== '' && $faq['answer'] !== '')->values()->toArray();
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return $defaultFaqs;
    }

    public function transformDetails()
    {
        $categories = $this->categories
            ->where('status', self::STATUS_ACTIVE)
            ->values()
            ->map(fn($item) => $item->transform());

        $data = [
            'id' => $this->id,
            'type' => $this->type,
            'title' => $this->title,
            'slug' => $this->seo_slug ?? $this->slug,
            'author' => $this->author,
            'published_at' => $this->published_at,
            'updated_at' => $this->content_updated_at ?? $this->updated_at,
            'content_updated_at' => $this->content_updated_at,
            'download' => $this->download,
            'link_video' => $this->link_video,
            'description' => $this->description,
            'content' => transform_richtext($this->content),
            'take_note' => transform_richtext($this->take_note),
            'category' => $this->category,
            'categories' => $categories,
            'breadcrumbs' => $this->getBreadcrumbsAttribute(),
            'image' => $this->getImageDetail($this->image),

            'images' => array_map(fn($img) => $this->getImageDetail($img), $this->images ?? []),

            'banner' => $this->getImageDetail($this->banner),
            'banner_mobile' => $this->getImageDetail($this->banner_mobile),
            'author_avatar' => $this->getImageDetail($this->author_avatar),

            'url' => $this->current_url,
            'link' => $this->link,
            'icon' => $this->icon,
            'price' => $this->price,
            'view_count' => (int) (($this->view_count ?? 0) + ($this->virtual_views ?? 0)),

            'author_name' => $this->author_name,
            'reviewer_name' => $this->reviewer_name,
            'reviewer_title' => $this->reviewer_title,
            'contact' => $this->contact,
            'industry' => $this->industry,
            'year' => $this->year,

            'products' => $this->products
                ->map(fn($item) => $item->transform()),
        ];

        return $data;
    }

    public function getImageDetail($image)
    {
        if (is_string($image)) {
            $image = ['path' => $image];
        }

        $path = isset($image['path']) ? trim((string) $image['path']) : '';
        if ($path === '') {
            return [
                'url' => null,
                'alt' => $image['alt'] ?? $this->title,
            ];
        }

        if (str_starts_with($path, '/assets/') || str_starts_with($path, '/images/')) {
            $url = $path;
        } elseif (str_starts_with($path, 'assets/') || str_starts_with($path, 'images/')) {
            $url = '/' . $path;
        } else {
            $url = static_url($path);
        }

        if (
            (str_starts_with($url, '/assets/') || str_starts_with($url, '/images/')) &&
            preg_match('/\.(png|jpe?g)$/i', $url)
        ) {
            $webpPath = preg_replace('/\.(png|jpe?g)$/i', '.webp', $url);
            if ($webpPath && file_exists(public_path(ltrim($webpPath, '/')))) {
                $url = $webpPath;
            }
        }

        $detail = [
            'url' => $url,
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

    public function transformSeo()
    {
        return transform_seo($this);
    }

    public function getBreadcrumbsAttribute()
    {
        $category = $this->categories()
            ->where('status', PostCategory::STATUS_ACTIVE)
            ->orderBy('parent_id', 'desc')
            ->first();

        return PostCategory::transformAsBreadcrumb($category);
    }

    public function getTags()
    {
        return $this->tags
            ->where('status', self::STATUS_ACTIVE)
            ->values()
            ->map(fn($item) => $item->transform());
    }

    public function related($condition = [])
    {
        $limit = empty($condition['limit']) ? 8 : $condition['limit'];

        $relatedPosts = $this->relatedPosts
            ->where('status', self::STATUS_ACTIVE);

        if (!empty($condition['has_category'])) {
            $relatedPosts = $relatedPosts->where(function ($collection) {
                return $collection->categories
                    ->where('status', self::STATUS_ACTIVE)
                    ->count() > 0;
            });
        }

        $relatedPosts = $relatedPosts->values()->take($limit);

        $relatedPostIds = [];

        if ($relatedPosts->count() > 0) {
            $relatedPostIds = $relatedPosts->pluck('id');
        }

        if (count($relatedPosts) < $limit) {
            $addPosts = self::query()
                ->active()
                ->when($this->category['id'] ?? false, function ($query) {
                    $query->whereHas('categories', function ($query) {
                        $query->where('post_categories.id', $this->category['id']);
                    });
                })
                ->where('id', '<>', $this->id)
                ->whereNotIn('id', $relatedPostIds)
                ->take($limit - count($relatedPosts))
                ->get();

            if (count($addPosts) > 0) {
                $relatedPosts = $relatedPosts->concat($addPosts);
            }
        }

        return $relatedPosts->map(fn($item) => $item->transform());
    }

    public function scopeOrderByPosition($query)
    {
        return $query->orderByRaw('CASE WHEN position IS NULL OR position = 0 THEN 1 ELSE 0 END, position ASC');
    }

    public function scopeOrderByHomePosition($query)
    {
        return $query->orderByRaw('CASE WHEN home_position IS NULL OR home_position = 0 THEN 1 ELSE 0 END, home_position ASC');
    }

    public function scopeOrderByFooterPosition($query)
    {
        return $query->orderByRaw('CASE WHEN footer_position IS NULL OR footer_position = 0 THEN 1 ELSE 0 END, footer_position ASC');
    }

    public function scopeWhereFooter($query)
    {
        return $query->where(function ($query) {
            $query->whereNotNull('footer_position')->where('footer_position', '>', 0);
        })
            ->orderByFooterPosition()
            ->orderBy('id', 'desc');
    }

    public function scopeFilter(Builder $query, array $filters = []): Builder
    {
        $query->when($filters['tag'] ?? false, function (Builder $query, $value) {
            $query->whereHas('categories', function ($query) use ($value) {
                $query->whereHas('translations', function ($query) use ($value) {
                    $query->whereSlug($value);
                });
            });
        });

        $query->when($filters['sort'] ?? 'default', function (Builder $query, $value) {
            switch ($value) {
                case 'position':
                    $query->orderByPosition();
                    break;
                case 'home_position':
                    $query->orderByHomePosition();
                    break;
                default:
                    $query->orderBy('published_at', 'desc');
                    break;
            }
        });

        $query->orderBy('id', 'desc');

        $query->when($filters['keyword'] ?? false, function (Builder $query, $keyword) {
            $query->search($keyword);
        });

        $query->when($filters['limit'] ?? false, function (Builder $query, $value) {
            $query->take($value);
        });

        $query->when($filters['limit'] ?? false && !$filters['paginate'] ?? true, function (Builder $query, $value) {
            $query->take($value);
        });

        return $query;
    }

    public function getImageUrlAttribute()
    {
        return isset($this->image['path']) ? static_url($this->image['path']) : null;
    }

    protected static function newFactory()
    {
        return \Database\Factories\JamstackVietnam\Blog\Models\PostFactory::new();
    }
}
