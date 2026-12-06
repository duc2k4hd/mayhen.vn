<?php

declare(strict_types=1);

namespace App\Http\Requests\Community;

use App\Rules\NoProfanity;
use Illuminate\Foundation\Http\FormRequest;

class StoreCommunityCommentRequest extends FormRequest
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
        return [
            'body' => ['required', 'string', 'min:2', 'max:1000', new NoProfanity],
            'parent_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'body.required' => 'Vui lòng nhập nội dung bình luận.',
            'body.min' => 'Bình luận cần tối thiểu 2 ký tự.',
            'body.max' => 'Bình luận tối đa 1.000 ký tự.',
        ];
    }
}
