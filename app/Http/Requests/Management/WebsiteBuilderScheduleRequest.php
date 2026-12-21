<?php

namespace App\Http\Requests\Management;

class WebsiteBuilderScheduleRequest extends WebsiteBuilderPublishRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'publish_at' => ['required', 'date', 'after:now'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'publish_at.after' => __('Choose a publish time in the future.'),
        ];
    }
}
