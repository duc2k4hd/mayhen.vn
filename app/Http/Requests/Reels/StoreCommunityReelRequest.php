<?php

declare(strict_types=1);

namespace App\Http\Requests\Reels;

use App\Models\CommunityReel;
use App\Rules\NoProfanity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCommunityReelRequest extends FormRequest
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
        $categories = array_keys(config('reels.categories', []));
        $provinces = array_keys(config('community.provinces', []));
        $maxVideoKb = (int) config('reels.max_video_size_kb', 51200);
        $maxPhotos = (int) config('reels.max_photos_per_reel', 6);
        $maxPhotoKb = (int) config('reels.max_photo_size_kb', 6144);
        $maxDuration = (int) config('reels.max_video_duration_seconds', 60);

        return [
            'media_type' => ['required', 'string', Rule::in([CommunityReel::TYPE_VIDEO, CommunityReel::TYPE_PHOTO])],
            'category' => ['required', 'string', Rule::in($categories)],
            'title' => ['required', 'string', 'min:4', 'max:140', new NoProfanity],
            'caption' => ['nullable', 'string', 'max:600', new NoProfanity],
            'province_code' => ['nullable', 'string', Rule::in($provinces)],
            'duration_seconds' => ['nullable', 'integer', 'min:1', 'max:'.$maxDuration],
            'video' => [
                Rule::requiredIf(fn (): bool => $this->input('media_type') === CommunityReel::TYPE_VIDEO),
                'nullable',
                'file',
                'mimetypes:video/mp4,application/mp4,video/x-m4v,video/webm,video/quicktime',
                'max:'.$maxVideoKb,
            ],
            'poster' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'photos' => [
                Rule::requiredIf(fn (): bool => $this->input('media_type') === CommunityReel::TYPE_PHOTO),
                'nullable',
                'array',
                'min:1',
                'max:'.$maxPhotos,
            ],
            'photos.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.$maxPhotoKb],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $maxPhotos = (int) config('reels.max_photos_per_reel', 6);
        $maxDuration = (int) config('reels.max_video_duration_seconds', 60);

        return [
            'media_type.required' => 'Vui lòng chọn loại nội dung (Video cưới hoặc Ảnh cưới).',
            'category.required' => 'Vui lòng chọn chủ đề khoảnh khắc cưới.',
            'title.required' => 'Vui lòng nhập tiêu đề ngắn cho khoảnh khắc cưới.',
            'title.min' => 'Tiêu đề cần tối thiểu 4 ký tự.',
            'video.required' => 'Vui lòng chọn tệp video cưới (dưới 1 phút).',
            'video.mimetypes' => 'Chỉ hỗ trợ video định dạng MP4, MOV hoặc WebM.',
            'video.max' => 'Tệp video tối đa 50MB.',
            'duration_seconds.max' => "Video cưới chỉ được phép dưới 1 phút (tối đa {$maxDuration} giây).",
            'photos.required' => 'Vui lòng chọn ít nhất 1 ảnh cưới để đăng.',
            'photos.max' => "Mỗi bộ ảnh Reels hỗ trợ tối đa {$maxPhotos} tấm ảnh.",
            'photos.*.image' => 'Tệp tải lên phải là ảnh JPG, PNG hoặc WebP.',
        ];
    }
}
