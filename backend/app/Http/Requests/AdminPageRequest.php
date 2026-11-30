<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminPageRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $page = $this->route('page');
        $pageId = is_object($page) ? $page->id : $page;
        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('pages', 'slug')->ignore($pageId)],
            'description' => ['nullable', 'string', 'max:1000'],
            'template' => ['required', Rule::in(['generic', 'landing', 'about', 'campaign'])],
            'visibility' => ['required', Rule::in(['public', 'private'])],
            'show_in_navigation' => ['sometimes', 'boolean'],
            'featured_image_id' => ['nullable', 'integer', 'exists:media_assets,id'],
            'sections' => ['required', 'array', 'max:40'],
            'sections.*.type' => ['required', Rule::in(['hero', 'heading', 'text', 'image', 'service-grid', 'portfolio-grid', 'blog-grid', 'faq', 'cta', 'divider', 'spacer'])],
            'sections.*.configuration' => ['required', 'array'],
            'sections.*.enabled' => ['sometimes', 'boolean'],
            'sections.*.sort_order' => ['sometimes', 'integer', 'min:0'],
            'change_summary' => ['nullable', 'string', 'max:500'],
        ];
    }
}
