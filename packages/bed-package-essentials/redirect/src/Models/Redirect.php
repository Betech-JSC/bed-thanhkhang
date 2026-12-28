<?php

namespace JamstackVietnam\Redirect\Models;

use Illuminate\Database\Eloquent\Builder;
use JamstackVietnam\Core\Models\BaseModel;
use JamstackVietnam\Redirect\Contracts\RedirectModelContract;
use JamstackVietnam\Core\Traits\Searchable;

class Redirect extends BaseModel implements RedirectModelContract
{
    use Searchable;

    public $fillable = [
        'old_url',
        'new_url',
        'status_code',
        'is_active'
    ];

    protected $searchable = [
        'columns' => [
            'redirects.old_url' => 5,
            'redirects.new_url' => 5,
            'redirects.status_code' => 5,
        ],
    ];

    public $rules = [
        'status_code' => 'required',
        'old_url' => 'required',
        'new_url' => 'required|different:old_url',
    ];

    protected static function booted()
    {
        static::saving(function (self $model) {
            if (is_string($model->old_url)) {
                $trimmed = trim($model->old_url);
                if ($trimmed !== '' && !preg_match('#^https?://#i', $trimmed)) {
                    $path = parse_url($trimmed, PHP_URL_PATH) ?? $trimmed;
                    $query = parse_url($trimmed, PHP_URL_QUERY);
                    $normalized = '/' . trim((string) $path, '/');
                    $model->old_url = is_string($query) && $query !== ''
                        ? $normalized . '?' . $query
                        : $normalized;
                }
            }
            if (is_string($model->new_url)) {
                $trimmedNew = trim($model->new_url);
                if ($trimmedNew !== '' && !preg_match('#^https?://#i', $trimmedNew)) {
                    $pathNew = parse_url($trimmedNew, PHP_URL_PATH) ?? $trimmedNew;
                    $queryNew = parse_url($trimmedNew, PHP_URL_QUERY);
                    $normalizedNew = '/' . trim((string) $pathNew, '/');
                    $model->new_url = is_string($queryNew) && $queryNew !== ''
                        ? $normalizedNew . '?' . $queryNew
                        : $normalizedNew;
                }
            }
        });

        static::saved(function (self $model) {
            if (!empty($model->old_url) && !empty($model->new_url)) {
                $model->syncOldRedirects($model, $model->new_url);
            }
            if (class_exists(\App\Http\Middleware\HandleDynamicRedirects::class)) {
                \App\Http\Middleware\HandleDynamicRedirects::clearCache();
            }
        });

        static::deleted(function () {
            if (class_exists(\App\Http\Middleware\HandleDynamicRedirects::class)) {
                \App\Http\Middleware\HandleDynamicRedirects::clearCache();
            }
        });
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Filter the query by an old url.
     *
     * @param Builder $query
     * @param string $url
     *
     * @return mixed
     */
    public function scopeWhereOldUrl($query, string $url)
    {
        return $query->where('old_url', $url);
    }

    /**
     * Filter the query by a new url.
     *
     * @param Builder $query
     * @param string $url
     *
     * @return mixed
     */
    public function scopeWhereNewUrl($query, string $url)
    {
        return $query->where('new_url', $url);
    }

    /**
     * Get all redirect statuses defined inside the "config/redirects.php" file.
     *
     * @return array
     */
    public static function getStatuses(): array
    {
        return (array) config('redirects.statuses', []);
    }

    /**
     * Sync old redirects to point to the new (final) url.
     *
     * @param RedirectModelContract $model
     * @param string $finalUrl
     * @return void
     */
    public function syncOldRedirects(RedirectModelContract $model, string $finalUrl): void
    {
        $items = static::whereNewUrl($model->old_url)->get();

        foreach ($items as $item) {
            $item->update(['new_url' => $finalUrl]);
            $item->syncOldRedirects($model, $finalUrl);
        }
    }

    /**
     * Return a valid redirect entity for a given path (old url).
     * A redirect is valid if:
     * - it has an url to redirect to (new url)
     * - it's status code is one of the statuses defined on this model.
     *
     * @param string $path
     * @return Redirect|null
     */
    public static function findValidOrNull($path): ?RedirectModelContract
    {
        $trimmed = trim((string) $path, '/');
        $candidates = $trimmed === ''
            ? ['/']
            : [$trimmed, '/' . $trimmed, '/' . $trimmed . '/'];

        return static::active()
            ->whereIn('old_url', array_values(array_unique($candidates)))
            ->whereNotNull('new_url')
            ->whereIn('status_code', array_keys(self::getStatuses()))
            ->latest()
            ->first();
    }
}
