<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SaveShopProductRequest extends FormRequest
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

        $cleanPrice = (int) (preg_replace('/[^0-9]/', '', (string) $this->input('price_vnd', '0')) ?: '0');
        $origRaw = trim((string) $this->input('original_price_vnd', ''));
        $cleanOrig = $origRaw !== ''
            ? (int) (preg_replace('/[^0-9]/', '', $origRaw) ?: '0')
            : null;
        if ($cleanOrig !== null && $cleanOrig <= 0) {
            $cleanOrig = null;
        }

        $daysRaw = trim((string) $this->input('recommended_days_before', ''));
        $ratingRaw = trim((string) $this->input('editorial_rating', ''));

        $this->merge([
            'name' => $name,
            'slug' => $slug,
            'price_vnd' => $cleanPrice,
            'original_price_vnd' => $cleanOrig,
            'affiliate_url' => trim((string) $this->input('affiliate_url', '')),
            'sort_order' => max(0, (int) $this->input('sort_order', 0)),
            'recommended_days_before' => $daysRaw !== '' ? max(0, (int) $daysRaw) : null,
            'editorial_rating' => $ratingRaw !== '' ? (float) str_replace(',', '.', $ratingRaw) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $productId = $this->route('id') ? (int) $this->route('id') : null;

        return [
            'category_id' => ['required', 'integer', 'exists:shop_categories,id'],
            'name' => ['required', 'string', 'max:220'],
            'slug' => [
                'required',
                'string',
                'max:190',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('shop_products', 'slug')->ignore($productId),
            ],
            'sku' => ['nullable', 'string', 'max:60'],
            'price_vnd' => ['required', 'integer', 'min:0', 'max:999999999'],
            'original_price_vnd' => ['nullable', 'integer', 'min:0', 'max:999999999'],
            'voucher_code' => ['nullable', 'string', 'max:80'],
            'voucher_note' => ['nullable', 'string', 'max:220'],
            'affiliate_url' => ['required', 'url', 'max:2000', 'regex:/^https?:\/\//i'],
            'platform_label' => ['nullable', 'string', 'max:80'],
            'sold_display' => ['nullable', 'string', 'max:60'],
            'thumbnail_url' => ['nullable', 'string', 'max:255'],
            'cover_image_url' => ['nullable', 'string', 'max:255'],
            'image_alt' => ['nullable', 'string', 'max:220'],
            'cover_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'gallery_files' => ['nullable', 'array', 'max:10'],
            'gallery_files.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'gallery_payload_json' => ['nullable', 'string', 'max:20000'],
            'short_summary' => ['nullable', 'string', 'max:400'],
            'highlights_text' => ['nullable', 'string', 'max:4000'],
            'spec_labels' => ['nullable', 'array', 'max:20'],
            'spec_labels.*' => ['nullable', 'string', 'max:100'],
            'spec_values' => ['nullable', 'array', 'max:20'],
            'spec_values.*' => ['nullable', 'string', 'max:220'],
            'wedding_stage_tag' => ['nullable', 'string', 'max:80'],
            'recommended_days_before' => ['nullable', 'integer', 'min:0', 'max:365'],
            'wedding_tip_note' => ['nullable', 'string', 'max:360'],
            'content_html' => ['nullable', 'string', 'max:50000'],
            'editorial_rating' => ['nullable', 'numeric', 'min:1', 'max:5'],
            'editorial_review_note' => ['nullable', 'string', 'max:2000'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'meta_keywords' => ['nullable', 'string', 'max:255'],
            'canonical_override' => ['nullable', 'url', 'max:255'],
            'is_featured' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'in_stock' => ['nullable', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:99999'],
            'related_product_ids' => ['nullable', 'array', 'max:8'],
            'related_product_ids.*' => ['integer', 'exists:shop_products,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category_id.required' => 'Vui lòng chọn danh mục cho sản phẩm.',
            'category_id.exists' => 'Danh mục đã chọn không tồn tại.',
            'name.required' => 'Vui lòng nhập tên sản phẩm.',
            'slug.required' => 'Slug đường dẫn sản phẩm không được để trống.',
            'slug.unique' => 'Đường dẫn (slug) sản phẩm này đã tồn tại, vui lòng chỉnh lại.',
            'slug.regex' => 'Slug chỉ gồm chữ thường không dấu, chữ số và dấu gạch ngang.',
            'price_vnd.required' => 'Vui lòng nhập giá bán hiển thị (VND).',
            'affiliate_url.required' => 'Vui lòng dán đường dẫn Affiliate Shopee của sản phẩm.',
            'affiliate_url.url' => 'Đường dẫn Affiliate phải là URL hợp lệ (bắt đầu bằng https:// hoặc http://).',
        ];
    }
}
