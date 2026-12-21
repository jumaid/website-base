<?php

namespace App\Http\Requests\Management;

use App\Enums\ArticleType;
use App\Models\Article;
use App\Models\ContentCategory;
use App\Models\ContentTag;
use Illuminate\Validation\Rule;

class ArticleUpsertRequest extends ContentUpsertRequest
{
    protected function contentModel(): string
    {
        return Article::class;
    }

    protected function routeParameter(): string
    {
        return 'article';
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function extraRules(): array
    {
        return [
            'article_type' => ['required', Rule::enum(ArticleType::class)],
            'content_category_id' => ['nullable', 'integer', Rule::exists(ContentCategory::class, 'id')->whereNull('deleted_at')],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer', 'distinct', Rule::exists(ContentTag::class, 'id')->whereNull('deleted_at')],
            'video_url' => ['nullable', 'url:https', 'max:2048', 'required_if:article_type,'.ArticleType::Video->value],
            'is_featured' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'video_url.required_if' => __('Video articles need a video URL (YouTube, Vimeo, etc.).'),
        ];
    }
}
