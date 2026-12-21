<?php

namespace Database\Seeders\Support;

use App\Models\Article;
use App\Models\Page;
use App\Models\WebsiteData;

/**
 * Seeds the shared polymorphic website metadata (SEO / social) with its English translation for a public model.
 */
trait SeedsWebsiteData
{
    protected function seedWebsiteData(Page|Article $model, string $title, ?string $description, ?string $socialImageUrl = null): void
    {
        /** @var WebsiteData $websiteData */
        $websiteData = $model->websiteData()->updateOrCreate([], [
            'social_image_url' => $socialImageUrl,
            'robots_noindex' => false,
            'robots_nofollow' => false,
            'is_published' => true,
            'published_at' => now()->subDays(7),
        ]);

        $websiteData->translations()->updateOrCreate(['locale' => 'en'], [
            'page_title' => $title,
            'meta_title' => $title.' | '.config('app.name'),
            'meta_description' => $description,
            'og_title' => $title,
            'og_description' => $description,
            'excerpt' => $description,
        ]);
    }
}
