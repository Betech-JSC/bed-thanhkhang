<?php

namespace App\Http\Controllers\Backend;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use JamstackVietnam\Slider\Models\Slider;
use JamstackVietnam\Slider\Models\SliderTranslation;
use JamstackVietnam\Core\Traits\HasCrudActions;

class SliderController extends Controller
{
    use HasCrudActions;
    public $model = Slider::class;

    private function beforeIndex($query)
    {
        if (request()->has('filters.position') && request()->input('filters.position') != 'ALL') {
            $query->where('position_display', request()->input('filters.position'));
        }
        return $query;
    }

    private function afterForm($item)
    {
        if ($item instanceof Slider) {
            $data = $item->toArray();
            $locale = function_exists('current_locale') ? current_locale() : app()->getLocale();
            $ownTranslation = $item->translate($locale, false);
            if ($ownTranslation) {
                $data['custom_fields'] = $ownTranslation->custom_fields;
            }
            return $data;
        }

        return $item;
    }

    private function beforeStore(Request $request, $rules)
    {
        $rules['custom_fields'] = 'nullable|array';
        $rules['custom_fields.title_font_size'] = 'nullable|integer|min:14|max:72';
        $rules['custom_fields.subtitle_font_size'] = 'nullable|integer|min:12|max:48';
        $rules['custom_fields.description_font_size'] = 'nullable|integer|min:12|max:32';
        $rules['custom_fields.text_align'] = 'nullable|string|in:' . implode(',', SliderTranslation::ALLOWED_TEXT_ALIGNS);

        if (!$request->has('custom_fields')) {
            return $rules;
        }

        $rawCustomFields = $request->input('custom_fields');
        if (is_string($rawCustomFields)) {
            $decoded = json_decode($rawCustomFields, true);
            $rawCustomFields = json_last_error() === JSON_ERROR_NONE ? $decoded : $rawCustomFields;
        }

        if ($rawCustomFields === null || $rawCustomFields === '') {
            $rawCustomFields = [];
        }

        if (!is_array($rawCustomFields)) {
            $request->merge(['custom_fields' => $rawCustomFields]);
            $request['custom_fields'] = $rawCustomFields;
            return $rules;
        }

        $isExplicitEmptyClear = empty($rawCustomFields);
        $normalized = $rawCustomFields;

        foreach (SliderTranslation::TYPOGRAPHY_KEYS as $key) {
            if (!array_key_exists($key, $normalized)) {
                if ($isExplicitEmptyClear) {
                    $normalized[$key] = null;
                }
                continue;
            }

            $val = $normalized[$key];
            if ($val === null || (is_string($val) && trim($val) === '')) {
                $normalized[$key] = null;
            } elseif (is_int($val)) {
                $normalized[$key] = $val;
            } elseif (is_string($val) && preg_match('/^-?\d+$/', trim($val))) {
                $normalized[$key] = (int) trim($val);
            }
        }

        foreach (SliderTranslation::ALIGNMENT_KEYS as $key) {
            if (!array_key_exists($key, $normalized)) {
                if ($isExplicitEmptyClear) {
                    $normalized[$key] = null;
                }
                continue;
            }

            $val = $normalized[$key];
            if ($val === null || (is_string($val) && trim($val) === '')) {
                $normalized[$key] = null;
            } elseif (is_string($val)) {
                $normalized[$key] = strtolower(trim($val));
            }
        }

        // Preserve unrelated existing keys in current locale's custom_fields on update
        $id = $request->route('id') ?? $request->input('id');
        if (!empty($id)) {
            $locale = $request->input('locale') ?: (function_exists('current_locale') ? current_locale() : app()->getLocale());
            $existingSlider = Slider::withTrashed()->find($id);
            $existingTranslation = $existingSlider?->translate($locale, false);
            $existingCustomFields = is_array($existingTranslation?->custom_fields)
                ? $existingTranslation->custom_fields
                : [];

            $normalized = array_merge($existingCustomFields, $normalized);
        }

        // Ensure normalized array stays non-empty so HasCrudActions EN->VI fallback does not overwrite explicit clears
        if (empty($normalized)) {
            $normalized['text_align'] = null;
        }

        $request->merge(['custom_fields' => $normalized]);
        $request['custom_fields'] = $normalized;

        return $rules;
    }
}
