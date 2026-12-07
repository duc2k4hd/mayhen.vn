<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SaveShopCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $name = trim((string) $this->input('name', ''));
        $rawSlug = trim((string) $this->input('slug', ''));
        $slug = Str::slug($rawSlug !== '' ? $rawSlug : $name);

        $this->merge([
            'name' => $name,
            'slug' => $slug,
            'sort_order' => max(0, (int) $this->input('sort_order', 0)),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $categoryId = $this->route('id') ? (int) $this->route('id') : null;

        return [
            'name' => ['required', 'string', 'max:150'],
            'slug' => [
                'required',
                'string',
                'max:160',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('shop_categories', 'slug')->ignore($categoryId),
            ],
            'short_description' => ['nullable', 'string', 'max:350'],
            'seo_intro_html' => ['nullable', 'string', 'max:4000'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'meta_keywords' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:99999'],
            'is_active' => ['nullable', 'boolean'],
            'icon_url' => ['nullable', 'string', 'max:255'],
            'icon_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Vui lòng nhập tên danh mục sản phẩm.',
            'slug.required' => 'Đường dẫn danh mục (slug) không được để trống.',
            'slug.unique' => 'Đường dẫn danh mục (slug) này đã tồn tại.',
            'slug.regex' => 'Slug chỉ được chứa chữ thường không dấu, số và dấu gạch ngang.',
            'icon_file.mimes' => 'Ảnh đại diện danh mục chỉ chấp nhận JPG, PNG hoặc WebP.',
        ];
    }
}
