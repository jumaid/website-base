<?php

namespace App\Http\Requests\Management;

use Illuminate\Foundation\Http\FormRequest;

/** Retry or delete a failed job: limited to users who can see the Monitoring pages. */
class FailedJobActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('audit.view') ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [];
    }
}
