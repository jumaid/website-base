<?php

namespace App\Http\Requests\Management;

use App\Support\WebsiteBuilder\LayoutNormalizer;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Saving/discarding/restoring builder drafts. The layout itself is validated against the block/template
 * registries by {@see LayoutNormalizer}.
 */
class WebsiteBuilderLayoutRequest extends FormRequest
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
        return $this->isMethod('put')
            ? ['layout' => ['required', 'array']]
            : [];
    }
}
