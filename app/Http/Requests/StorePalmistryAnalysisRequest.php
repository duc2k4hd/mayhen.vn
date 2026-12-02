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
            'gender' => ['required', 'in:male,female'],
            'dominant_hand' => ['required', 'in:right,left'],
            'captured_hand' => ['required', 'in:left,right'],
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
            'gender.required' => 'Vui lòng chọn giới tính (Nam hoặc Nữ) trước khi xem chỉ tay.',
            'gender.in' => 'Giới tính không hợp lệ (chỉ chấp nhận Nam hoặc Nữ).',
            'dominant_hand.required' => 'Vui lòng chọn tay thuận của bạn (Tay phải hoặc Tay trái).',
            'dominant_hand.in' => 'Lựa chọn tay thuận không hợp lệ.',
            'captured_hand.required' => 'Vui lòng chọn bàn tay bạn đang chụp trong ảnh (Tay trái hoặc Tay phải).',
            'captured_hand.in' => 'Lựa chọn bàn tay chụp không hợp lệ.',
        ];
    }
}
