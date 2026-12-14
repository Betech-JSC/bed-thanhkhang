<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnalyticsEvent extends Model
{
    public const EVENT_PAGE_VIEW = 'page_view';
    public const EVENT_PRODUCT_VIEW = 'product_view';
    public const EVENT_DOCUMENT_DOWNLOAD = 'document_download';

    public const ENTITY_PRODUCT = 'product';
    public const ENTITY_DOCUMENT = 'document';

    public $timestamps = false;

    protected $table = 'analytics_events';

    protected $fillable = [
        'event_type',
        'entity_type',
        'entity_id',
        'path',
        'title',
        'locale',
        'visitor_hash',
        'created_at',
    ];

    protected $casts = [
        'entity_id' => 'integer',
        'created_at' => 'datetime',
    ];
}
