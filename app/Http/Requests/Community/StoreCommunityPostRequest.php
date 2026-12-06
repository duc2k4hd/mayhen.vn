<?php

declare(strict_types=1);

namespace App\Http\Requests\Community;

use App\Models\CommunityPost;
use App\Rules\NoProfanity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCommunityPostRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->can('create', CommunityPost::class);
    }

    protected function prepareForValidation(): void
    {
        $rawProvince = $this->input('province_code');
        if (is_string($rawProvince) && trim($rawProvince) !== '') {
            $clean = strtolower(trim($rawProvince));
            $legacyMap = config('community.legacy_province_map', []);
            if (isset($legacyMap[$clean])) {
                $this->merge(['province_code' => $legacyMap[$clean]]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $categoryKeys = array_keys(config('community.categories', []));
        $postTypes = array_keys(config('community.post_types', []));
        $provinceCodes = array_keys(config('community.provinces', []));
        $maxImages = (int) config('community.max_images_per_post', 6);
        $maxKb = (int) config('community.max_image_size_kb', 6144);

        return [
            'category' => ['required', 'string', Rule::in($categoryKeys)],
            'post_type' => ['required', 'string', Rule::in($postTypes)],
            'title' => ['required', 'string', 'min:10', 'max:160', new NoProfanity],
            'content' => ['required', 'string', 'min:25', 'max:3500', new NoProfanity],
            'province_code' => ['required', 'string', Rule::in($provinceCodes)],
            'district_name' => ['nullable', 'string', 'max:100', new NoProfanity],
            'address_detail' => ['nullable', 'string', 'max:180', new NoProfanity],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'budget_min' => ['nullable', 'integer', 'min:0', 'max:5000000000'],
            'budget_max' => ['nullable', 'integer', 'min:0', 'max:5000000000', 'gte:budget_min'],
            'budget_unit' => ['nullable', 'string', 'max:32'],
            'event_date' => ['nullable', 'date', 'after_or_equal:today'],
            'contact_phone' => ['nullable', 'string', 'max:24', 'regex:/^[0-9+\-\s().]{8,24}$/'],
            'contact_zalo' => ['nullable', 'string', 'max:60'],
            'contact_visible' => ['nullable', 'boolean'],
            'external_url' => ['nullable', 'string', 'max:350'],
            'single_package' => ['nullable', 'string', Rule::in([CommunityPost::TIER_SINGLE_10K, CommunityPost::TIER_SINGLE_20K])],
            'is_urgent' => ['nullable', 'boolean'],
            'images' => ['nullable', 'array', 'max:'.$maxImages],
            'images.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.$maxKb],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $maxImages = (int) config('community.max_images_per_post', 12);

        return [
            'category.required' => 'Vui lòng chọn danh mục dịch vụ hoặc tuyển dụng phù hợp.',
            'category.in' => 'Danh mục bài viết không hợp lệ.',
            'post_type.required' => 'Vui lòng chọn loại nhu cầu đăng tin.',
            'title.required' => 'Vui lòng nhập tiêu đề tin ngắn gọn, rõ ràng.',
            'title.min' => 'Tiêu đề cần tối thiểu 10 ký tự để khách hàng dễ nắm bắt.',
            'title.max' => 'Tiêu đề tối đa 160 ký tự.',
            'content.required' => 'Vui lòng nhập nội dung chi tiết cho tin đăng.',
            'content.min' => 'Nội dung cần tối thiểu 25 ký tự (mô tả yêu cầu, thời gian, khu vực...).',
            'content.max' => 'Nội dung tối đa 3.500 ký tự.',
            'province_code.required' => 'Vui lòng chọn Tỉnh/Thành phố hoạt động.',
            'province_code.in' => 'Tỉnh/Thành phố không hợp lệ.',
            'budget_max.gte' => 'Mức giá tối đa phải lớn hơn hoặc bằng mức giá tối thiểu.',
            'event_date.after_or_equal' => 'Ngày diễn ra sự kiện phải từ hôm nay trở đi.',
            'contact_phone.regex' => 'Số điện thoại liên hệ chưa đúng định dạng.',
            'images.max' => "Bạn chỉ được tải tối đa {$maxImages} ảnh cho mỗi bài viết.",
            'images.*.image' => 'Tệp tải lên phải là hình ảnh hợp lệ (JPG, PNG, WebP).',
            'images.*.max' => 'Mỗi hình ảnh không vượt quá 6MB.',
        ];
    }
}
