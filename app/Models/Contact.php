<?php

namespace App\Models;

use App\Rules\Blackwords;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Validator;
use App\Models\BaseModel;
use App\Traits\Searchable;
use App\Traits\HasNotification;
use Illuminate\Database\Eloquent\SoftDeletes;

class Contact extends BaseModel
{
    use HasFactory;
    use Searchable;
    use HasNotification;
    use SoftDeletes;

    const STATUS_NEW = 'NEW';
    const STATUS_CHECKING_CAD = 'CHECKING_CAD';
    const STATUS_QUOTED = 'QUOTED';
    const STATUS_PROCESSING = 'PROCESSING';
    const STATUS_COMPLETED = 'COMPLETED';
    const STATUS_IS_SPAM = 'IS_SPAM';

    // Aliases for backward compatibility
    const STATUS_RESPONSE = 'CHECKING_CAD';
    const STATUS_CONFIRMED = 'QUOTED';
    const STATUS_PROCESSED = 'PROCESSING';
    const STATUS_CLOSE = 'COMPLETED';

    const TYPE_CONTACT = 'CONTACT';

    public const STATUS_LIST = [
        self::STATUS_NEW => 'Mới nhận',
        self::STATUS_CHECKING_CAD => 'Đang kiểm tra file CAD',
        self::STATUS_QUOTED => 'Đã báo giá',
        self::STATUS_PROCESSING => 'Đang gia công/In',
        self::STATUS_COMPLETED => 'Hoàn tất',
        self::STATUS_IS_SPAM => 'Hủy/Spam',
    ];

    public const TYPE_LIST = [
        self::TYPE_CONTACT => 'Liên hệ',
    ];

    public function getFormattedStatusAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_NEW => 'Mới nhận',
            'CHECKING_CAD', 'RESPONSE' => 'Đang kiểm tra file CAD',
            'QUOTED', 'CONFIRMED' => 'Đã báo giá',
            'PROCESSING', 'PROCESSED' => 'Đang gia công/In',
            'COMPLETED', 'CLOSE' => 'Hoàn tất',
            'IS_SPAM', 'CANCELLED' => 'Hủy/Spam',
            default => $this->status ?? '',
        };
    }

    public function getFormattedTypeAttribute(): string
    {
        switch ($this->type) {
            case 'CONTACT_FORM':
            case self::TYPE_CONTACT:
                return 'Liên hệ';
            default:
                return '';
        }
    }

    public $fillable = [
        'data',
        'type',
        'status',
        'estimated_price',
        'internal_notes',
        'images',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'data' => 'array',
        'images' => 'array',
        'estimated_price' => 'decimal:2',
    ];

    protected $appends = [
        'formatted_created_at',
        'formatted_updated_at',
        'data_contact',
    ];

    protected $searchable = [
        'columns' => [
            'contacts.data' => 10,
            'contacts.id' => 5,
            'contacts.status' => 5,
        ],
    ];

    protected static function booted()
    {
        static::saving(function ($model) {
            if (auth('admin')->check()) {
                if (request()->has('internal_notes')) {
                    $model->internal_notes = request()->input('internal_notes');
                }
                if (request()->has('estimated_price')) {
                    $model->estimated_price = request()->input('estimated_price');
                }
            }

            // Bảo vệ 'data': Nếu model đã tồn tại và có data cũ, cấm ghi đè data thành null hoặc rỗng
            if ($model->exists) {
                $originalData = $model->getOriginal('data');
                if (!empty($originalData) && empty($model->data)) {
                    $model->data = is_string($originalData) ? json_decode($originalData, true) : $originalData;
                }
            }

            if (is_array($model->data) && !empty($model->data)) {
                $model->data = self::normalizeLeadData($model->data, $model->type);
            }
        });

        static::creating(function ($model) {
            $model->ip_address = $model->setIpAddress();
            $model->user_agent = $model->setUserAgent();
            $model->request_url = $model->setRequestUrl();
            $model->status = $model->setStatus();

            if ($model->status == self::STATUS_IS_SPAM) {
                $model->deleted_at = now();
            }

            if (!is_array($model->data)) {
                $model->data = is_string($model->data) ? (json_decode($model->data, true) ?? []) : [];
            }

            $model->data = self::normalizeLeadData($model->data, $model->type);
        });
    }

    /**
     * Chuẩn hóa dữ liệu Leads từ mọi biểu mẫu (PDP Quote, Modal Tư vấn, Trang Liên hệ)
     * Đồng bộ song ngữ khóa máy tiếng Anh và khóa hiển thị tiếng Việt cho Admin & Email.
     */
    public static function normalizeLeadData(array $rawData, ?string $contactType = null): array
    {
        $data = $rawData;

        $name = $data['name'] ?? $data['full_name'] ?? $data['Họ và tên'] ?? $data['Họ tên'] ?? null;
        $phone = $data['phone'] ?? $data['telephone'] ?? $data['Số điện thoại'] ?? $data['Số ĐT'] ?? null;
        $email = $data['email'] ?? $data['Email'] ?? null;
        $company = $data['company'] ?? $data['Tên công ty/ Đơn vị'] ?? $data['Công ty'] ?? null;
        $address = $data['address'] ?? $data['Địa chỉ lắp đặt'] ?? $data['Địa chỉ'] ?? null;
        $productTitle = $data['product_title'] ?? $data['product'] ?? $data['Sản phẩm'] ?? null;
        $application = $data['application'] ?? $data['Ứng dụng'] ?? null;
        $productCode = $data['product_code'] ?? $data['Mã sản phẩm'] ?? null;
        $quantity = $data['quantity'] ?? $data['Số lượng dự kiến'] ?? null;
        $deliveryTime = $data['delivery_time'] ?? $data['Thời gian giao hàng mong muốn'] ?? null;

        $rawService = $data['service'] ?? $data['Dịch vụ quan tâm'] ?? $data['Dịch vụ'] ?? ($data['Service']['title'] ?? null);
        $serviceTitle = is_array($rawService) ? ($rawService['title'] ?? null) : $rawService;

        $dimensions = $data['dimensions'] ?? $data['Kích thước'] ?? null;
        if (empty($dimensions) && (!empty($data['width']) || !empty($data['height']))) {
            $w = trim((string) ($data['width'] ?? ''));
            $h = trim((string) ($data['height'] ?? ''));
            if ($w !== '' && $h !== '') {
                $dimensions = "{$w} x {$h} cm";
            } elseif ($w !== '' || $h !== '') {
                $dimensions = ($w ?: $h) . ' cm';
            }
        }

        $note = $data['note']
            ?? $data['content']
            ?? $data['message']
            ?? $data['customer_note']
            ?? $data['Nội dung cần hỗ trợ']
            ?? $data['Lời nhắn']
            ?? $data['Ghi chú']
            ?? null;

        // Phân loại lead_type
        $leadType = is_scalar($data['lead_type'] ?? null) ? strtolower(trim((string) $data['lead_type'])) : null;
        if (empty($leadType)) {
            $hintText = mb_strtolower((string) (($data['Loại yêu cầu'] ?? '') . ' ' . $serviceTitle . ' ' . ($data['form_source'] ?? '') . ' ' . ($productTitle ?? '')));
            if (str_contains($hintText, 'consult') || str_contains($hintText, 'tư vấn chọn sản phẩm')) {
                $leadType = 'consultation';
            } elseif (!empty($productTitle) || !empty($productCode) || !empty($dimensions) || str_contains($hintText, 'quote') || str_contains($hintText, 'báo giá')) {
                $leadType = 'quote';
            } elseif (str_contains($hintText, 'tư vấn')) {
                $leadType = 'consultation';
            } else {
                $leadType = 'general';
            }
        }

        // Phân loại form_source
        $formSource = $data['form_source'] ?? null;
        if (empty($formSource)) {
            $formSource = match ($leadType) {
                'quote' => 'product_quote_modal',
                'consultation' => 'home_consultation_modal',
                default => 'contact_page',
            };
        }

        $leadTypeLabel = match ($leadType) {
            'quote' => 'Yêu cầu báo giá',
            'consultation' => 'Tư vấn chọn sản phẩm',
            default => 'Liên hệ chung',
        };

        $formSourceLabel = match ($formSource) {
            'product_quote_modal' => 'Form báo giá sản phẩm',
            'product_detail' => 'Trang chi tiết sản phẩm (Báo giá)',
            'product_detail_consultation' => 'Trang chi tiết sản phẩm (Tư vấn)',
            'product_detail_drawing' => 'Trang chi tiết sản phẩm (Bản vẽ)',
            'quote_popup_modal' => 'Popup báo giá & tư vấn',
            'header_desktop' => 'Header (Desktop)',
            'header_mobile_drawer' => 'Menu Mobile',
            'home_consultation_modal' => 'Modal tư vấn trang chủ',
            'home_contact_section' => 'Form báo giá trang chủ',
            default => 'Trang liên hệ',
        };

        $data['lead_type'] = $leadType;
        $data['form_source'] = $formSource;
        $data['lead_type_label'] = $leadTypeLabel;
        $data['form_source_label'] = $formSourceLabel;
        $data['Loại yêu cầu'] = (is_string($data['Loại yêu cầu'] ?? null) && trim($data['Loại yêu cầu']) !== '')
            ? trim($data['Loại yêu cầu'])
            : $leadTypeLabel;
        $data['Nguồn gửi'] = $data['Nguồn gửi'] ?? $formSourceLabel;

        if ($name !== null && $name !== '') {
            $data['name'] = $name;
            $data['Họ và tên'] = $data['Họ và tên'] ?? $name;
        }
        if ($phone !== null && $phone !== '') {
            $data['phone'] = $phone;
            $data['Số điện thoại'] = $data['Số điện thoại'] ?? $phone;
        }
        if ($email !== null && $email !== '') {
            $data['email'] = $email;
            $data['Email'] = $data['Email'] ?? $email;
        }
        if (is_scalar($company) && trim((string) $company) !== '') {
            $trimmedCompany = trim((string) $company);
            $data['company'] = $trimmedCompany;
            $data['Tên công ty/ Đơn vị'] = $trimmedCompany;
        }
        if ($address !== null && $address !== '') {
            $data['address'] = $address;
            $data['Địa chỉ lắp đặt'] = $data['Địa chỉ lắp đặt'] ?? $address;
        }
        if ($productTitle !== null && $productTitle !== '') {
            $data['product_title'] = $productTitle;
            $data['Sản phẩm'] = $data['Sản phẩm'] ?? $productTitle;
        }
        if (is_scalar($application) && trim((string) $application) !== '') {
            $trimmedApplication = trim((string) $application);
            $data['application'] = $trimmedApplication;
            $data['Ứng dụng'] = $trimmedApplication;
        }
        if (is_scalar($productCode) && trim((string) $productCode) !== '') {
            $trimmedProductCode = trim((string) $productCode);
            $data['product_code'] = $trimmedProductCode;
            $data['Mã sản phẩm'] = $trimmedProductCode;
        }
        if (is_scalar($quantity) && trim((string) $quantity) !== '') {
            $trimmedQuantity = trim((string) $quantity);
            $data['quantity'] = $trimmedQuantity;
            $data['Số lượng dự kiến'] = $trimmedQuantity;
        }
        if (is_scalar($deliveryTime) && trim((string) $deliveryTime) !== '') {
            $trimmedDeliveryTime = trim((string) $deliveryTime);
            $data['delivery_time'] = $trimmedDeliveryTime;
            $data['Thời gian giao hàng mong muốn'] = $trimmedDeliveryTime;
        }
        if ($serviceTitle !== null && $serviceTitle !== '') {
            $data['service'] = $serviceTitle;
            $data['Dịch vụ quan tâm'] = $data['Dịch vụ quan tâm'] ?? $serviceTitle;
            if (!isset($data['Service']) || !is_array($data['Service'])) {
                $data['Service'] = ['title' => $serviceTitle];
            }
        }
        if ($dimensions !== null && $dimensions !== '') {
            $data['dimensions'] = $dimensions;
            $data['Kích thước'] = $data['Kích thước'] ?? $dimensions;
        }
        if ($note !== null && $note !== '') {
            $data['note'] = $note;
            $data['customer_note'] = $data['customer_note'] ?? $note;
            $data['Nội dung cần hỗ trợ'] = $data['Nội dung cần hỗ trợ'] ?? $note;
        }

        return $data;
    }

    public function modelRules()
    {
        return [
            'store' => [
                'data' => 'exclude_unless:id,null|array|max:50',
            ],
        ];
    }

    private function setIpAddress()
    {
        foreach (array('HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR') as $key) {
            if (array_key_exists($key, $_SERVER) === true) {
                foreach (explode(',', $_SERVER[$key]) as $ip) {
                    $ip = trim($ip);
                    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                        return $ip;
                    }
                }
            }
        }
        return request()->ip();
    }

    private function setUserAgent()
    {
        return $_SERVER['HTTP_USER_AGENT'] ?? 'Console/CLI';
    }

    private function setRequestUrl()
    {
        return request()->server->get('HTTP_REFERER') ?? 'Console/CLI';
    }

    private function setStatus()
    {
        return $this->isSpamContent() ? self::STATUS_IS_SPAM : self::STATUS_NEW;
    }

    private function isSpamContent()
    {
        $rules = ['*' => ['max:1000', new Blackwords]];
        return !Validator::make($this->data ?? [], $rules)->passes();
    }

    public function getDataContactAttribute()
    {
        if (empty($this->attributes['data'])) {
            return (object)[];
        }
        return is_string($this->attributes['data']) ? json_decode($this->attributes['data']) : (object)$this->attributes['data'];
    }

    public function getConfigTypeKey(): string
    {
        if ($this->type === self::TYPE_CONTACT || $this->type === 'CONTACT') {
            return 'CONTACT_FORM';
        }
        return (string)($this->type ?? '');
    }

    public function transform(): array
    {
        $d = is_array($this->data) ? $this->data : [];

        return [
            'id' => $this->id,
            'type' => $this->type,
            'formatted_type' => $this->formatted_type,
            'status' => $this->status,
            'formatted_status' => $this->formatted_status,
            'lead_type' => $d['lead_type'] ?? null,
            'lead_type_label' => $d['Loại yêu cầu'] ?? $d['lead_type_label'] ?? null,
            'form_source' => $d['form_source'] ?? null,
            'form_source_label' => $d['Nguồn gửi'] ?? $d['form_source_label'] ?? null,
            'name' => $d['Họ và tên'] ?? $d['name'] ?? null,
            'company' => $d['Tên công ty/ Đơn vị'] ?? $d['company'] ?? null,
            'phone' => $d['Số điện thoại'] ?? $d['phone'] ?? null,
            'email' => $d['Email'] ?? $d['email'] ?? null,
            'application' => $d['Ứng dụng'] ?? $d['application'] ?? null,
            'product_code' => $d['Mã sản phẩm'] ?? $d['product_code'] ?? null,
            'quantity' => $d['Số lượng dự kiến'] ?? $d['quantity'] ?? null,
            'delivery_time' => $d['Thời gian giao hàng mong muốn'] ?? $d['delivery_time'] ?? null,
            'service' => $d['Dịch vụ quan tâm'] ?? $d['service'] ?? ($d['Service']['title'] ?? null),
            'note' => $d['Nội dung cần hỗ trợ'] ?? $d['Lời nhắn'] ?? $d['note'] ?? null,
            'estimated_price' => $this->estimated_price,
            'created_at' => $this->created_at,
            'formatted_created_at' => $this->formatted_created_at,
        ];
    }

    public function transformDetails(): array
    {
        return array_merge($this->transform(), [
            'internal_notes' => $this->internal_notes,
            'images' => $this->images ?? [],
            'data' => $this->data ?? [],
            'request_url' => $this->request_url,
            'updated_at' => $this->updated_at,
            'formatted_updated_at' => $this->formatted_updated_at,
        ]);
    }

    public function transformEmail()
    {
        $data = ['Form' => $this->formatted_type];
        $key = $this->getConfigTypeKey();
        $columns = config('contact.types.' . $key . '.columns') ?? config('contact.types.' . $this->type . '.columns') ?? [];
        if (is_iterable($columns)) {
            foreach ($columns as $column) {
                $val = $this->data[$column] ?? null;
                if ($val !== null && $val !== '') {
                    $data[$column] = $val;
                }
            }
        }

        $data['url'] = $this->getUrl();
        return $data;
    }

    public function transformEmailDetails()
    {
        $data = ['Form' => $this->formatted_type];

        $key = $this->getConfigTypeKey();
        $columns = config('contact.types.' . $key . '.all_columns') ?? config('contact.types.' . $this->type . '.all_columns');

        if (empty($columns) || !is_array($columns)) {
            $data = array_merge($data, $this->data ?? []);
        } else {
            foreach ($columns as $key => $column) {
                if (is_array($column) && isset($column['route']['name'])) {
                    $params = [];
                    foreach ($column['route']['params'] as $param) {
                        $params[$param] = $this->data[$key][$param] ?? null;
                    }

                    $routeLocale = config('app.locale');

                    foreach (config('app.locales') as $locale) {
                        if (strpos($this->request_url, '/' . $locale . '/')) {
                            $routeLocale = $locale;
                        }
                    }

                    $data[$column['column']] = route($routeLocale . '.' . $column['route']['name'], $params);
                } else if ($column == 'File CV' && is_array($this->data[$column] ?? null)) {
                    $files = [];
                    foreach ($this->data[$column] as $index => $file) {
                        $files['CV ' . ($index + 1)] = env('APP_URL') . $file;
                    }
                    $data[$column] = $files;
                } else if ($column === 'Service' && is_array($this->data[$column] ?? null)) {
                    $serviceTitle = $this->data['Service']['title'] ?? '';
                    if ($serviceTitle !== '') {
                        $data['Dịch vụ'] = $serviceTitle;
                    }
                } else {
                    $val = $this->data[$column] ?? null;
                    if ($val !== null && $val !== '') {
                        $data[$column] = $val;
                    }
                }
            }
        }

        // Metadata for all templates
        $data['OrderID'] = '#' . $this->id;
        $data['CreatedAt'] = $this->created_at->format('H:i d/m/Y');

        return $data;
    }

    public function statusLogs()
    {
        return $this->hasMany(ContactStatusLog::class, 'contact_id')->latest();
    }

    public function getUrl()
    {
        $key = $this->getConfigTypeKey();
        $route = config('contact.types.' . $key . '.route') ?? config('contact.types.' . $this->type . '.route', 'contacts');
        return route(current_locale() . '.admin.' . $route . '.form', ['id' => $this->id]);
    }
}
