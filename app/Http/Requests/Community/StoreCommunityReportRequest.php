<?php

declare(strict_types=1);

namespace App\Http\Requests\Community;

use App\Rules\NoProfanity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCommunityReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && ! $this->user()->isLocked();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $reasons = array_keys(config('community.report_reasons', []));

        return [
            'reason' => ['required', 'string', Rule::in($reasons)],
            'details' => ['nullable', 'string', 'max:450', new NoProfanity],
            'comment_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'Vui lòng chọn lý do báo cáo.',
            'reason.in' => 'Lý do báo cáo không hợp lệ.',
            'details.max' => 'Mô tả bổ sung tối đa 450 ký tự.',
        ];
    }
}
