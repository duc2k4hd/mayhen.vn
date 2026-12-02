<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePalmistryAnalysisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Strict single-image upload allowlist; explicitly forbids prompt/model/provider/temperature overrides.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'image' => ['required', 'file', 'max:10240', 'mimetypes:image/jpeg,image/png,image/webp'],
            'idempotency_key' => ['nullable', 'string', 'max:120'],
            'custom_prompt' => ['prohibited'],
            'system_prompt' => ['prohibited'],
            'model_name' => ['prohibited'],
            'provider' => ['prohibited'],
            'temperature' => ['prohibited'],
            'image_url' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'image.required' => 'Vui lòng chọn hoặc chụp một ảnh lòng bàn tay.',
            'image.file' => 'Dữ liệu tải lên phải là đúng một tệp ảnh hợp lệ.',
            'image.max' => 'Ảnh vượt quá dung lượng tối đa 10 MB.',
            'image.mimetypes' => 'Chỉ hỗ trợ ảnh định dạng JPEG, PNG hoặc WebP tĩnh.',
        ];
    }
}
