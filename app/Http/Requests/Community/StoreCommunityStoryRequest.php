<?php

declare(strict_types=1);

namespace App\Http\Requests\Community;

use App\Models\CommunityStory;
use App\Rules\NoProfanity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCommunityStoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ! $user->isLocked();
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
        $provinceCodes = array_keys(config('community.provinces', []));
        $themes = array_keys(CommunityStory::THEMES);

        return [
            'story_type' => ['required', 'string', Rule::in([CommunityStory::TYPE_PHOTO, CommunityStory::TYPE_TEXT])],
            'image' => [
                Rule::requiredIf(fn (): bool => $this->input('story_type') === CommunityStory::TYPE_PHOTO),
                'nullable',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:6144',
            ],
            'caption' => [
                Rule::requiredIf(fn (): bool => $this->input('story_type') === CommunityStory::TYPE_TEXT),
                'nullable',
                'string',
                'min:4',
                'max:280',
                new NoProfanity,
            ],
            'bg_theme' => ['nullable', 'string', Rule::in($themes)],
            'province_code' => ['nullable', 'string', Rule::in($provinceCodes)],
            'show_contact' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'story_type.required' => 'Vui lòng chọn loại tin muốn đăng.',
            'image.required' => 'Vui lòng chọn hình ảnh để tạo tin ảnh 24h.',
            'image.image' => 'Tệp tải lên phải là ảnh hợp lệ (JPG, PNG, WebP).',
            'image.max' => 'Ảnh tin 24h không được vượt quá 6MB.',
            'caption.required' => 'Vui lòng nhập nội dung ngắn cho tin chữ 24h.',
            'caption.min' => 'Nội dung tin cần tối thiểu 4 ký tự.',
            'caption.max' => 'Nội dung tin tối đa 280 ký tự.',
        ];
    }
}
