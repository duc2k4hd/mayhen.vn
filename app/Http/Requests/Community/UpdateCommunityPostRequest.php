<?php

declare(strict_types=1);

namespace App\Http\Requests\Community;

use App\Rules\NoProfanity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCommunityPostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && ! $this->user()->isLocked();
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

        return [
            'category' => ['sometimes', 'required', 'string', Rule::in($categoryKeys)],
            'post_type' => ['sometimes', 'required', 'string', Rule::in($postTypes)],
            'title' => ['sometimes', 'required', 'string', 'min:10', 'max:160', new NoProfanity],
            'content' => ['sometimes', 'required', 'string', 'min:25', 'max:3500', new NoProfanity],
            'province_code' => ['sometimes', 'required', 'string', Rule::in($provinceCodes)],
            'district_name' => ['nullable', 'string', 'max:100', new NoProfanity],
            'address_detail' => ['nullable', 'string', 'max:180', new NoProfanity],
            'budget_min' => ['nullable', 'integer', 'min:0', 'max:5000000000'],
            'budget_max' => ['nullable', 'integer', 'min:0', 'max:5000000000'],
            'budget_unit' => ['nullable', 'string', 'max:32'],
            'event_date' => ['nullable', 'date'],
            'contact_phone' => ['nullable', 'string', 'max:24', 'regex:/^[0-9+\-\s().]{8,24}$/'],
            'contact_zalo' => ['nullable', 'string', 'max:60'],
            'contact_visible' => ['nullable', 'boolean'],
            'external_url' => ['nullable', 'string', 'max:350'],
            'is_urgent' => ['nullable', 'boolean'],
        ];
    }
}
