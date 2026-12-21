<?php

namespace App\Http\Requests\Management;

use App\Models\MediaAsset;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContentImageAttachRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('cms.update') ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'media_id' => ['required', 'integer', Rule::exists(MediaAsset::class, 'id')->whereNull('deleted_at')],
        ];
    }
}
