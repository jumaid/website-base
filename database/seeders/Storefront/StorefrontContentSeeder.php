<?php

namespace Database\Seeders\Storefront;

use App\Enums\ArticleType;
use App\Enums\ContentStatus;
use App\Models\Article;
use App\Models\ContentCategory;
use App\Models\ContentTag;
use App\Models\Page;
use App\Services\WebsiteBuilderService;
use App\Support\WebsiteBuilder\LayoutNormalizer;
use Database\Seeders\Support\PlaceholderImage;
use Database\Seeders\Support\SeedsWebsiteData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Demo CMS content: blog categories and tags, published articles (with images), the standard
 * storefront pages, and a published homepage layout. Builder layouts are only published for pages that have never been
 * published, so a homepage designed in the website builder is never overwritten.
 */
class StorefrontContentSeeder extends Seeder
{
    use SeedsWebsiteData;

    /** @var array<string, array{name: string, description: string}> */
    private const array CONTENT_CATEGORIES = [
        'news' => ['name' => 'News', 'description' => 'Announcements and updates from the team.'],
        'guides' => ['name' => 'Guides', 'description' => 'Practical advice and how-to articles.'],
        'stories' => ['name' => 'Stories', 'description' => 'The people and work behind the business.'],
    ];

    /** @var array<string, string> */
    private const array TAGS = [
        'tips' => 'Tips',
        'planning' => 'Planning',
        'team' => 'Team',
        'updates' => 'Updates',
        'behind-the-scenes' => 'Behind the scenes',
    ];

    public function __construct(
        private readonly WebsiteBuilderService $builder,
        private readonly LayoutNormalizer $normalizer,
    ) {}

    public function run(): void
    {
        $categories = $this->seedContentCategories();
        $tags = $this->seedTags();

        $this->seedArticles($categories, $tags);
        $this->seedPages();
        $this->seedHomepage();
    }

    /**
     * @return array<string, ContentCategory>
     */
    private function seedContentCategories(): array
    {
        $categories = [];

        foreach (self::CONTENT_CATEGORIES as $slug => $data) {
            $category = $this->restored(ContentCategory::withTrashed()->updateOrCreate(['slug' => $slug], $data));
            $category->translations()->updateOrCreate(['locale' => 'en'], $data);
            $categories[$slug] = $category;
        }

        return $categories;
    }

    /**
     * @return array<string, ContentTag>
     */
    private function seedTags(): array
    {
        $tags = [];

        foreach (self::TAGS as $slug => $name) {
            $tag = $this->restored(ContentTag::withTrashed()->updateOrCreate(['slug' => $slug], ['name' => $name]));
            $tag->translations()->updateOrCreate(['locale' => 'en'], ['name' => $name]);
            $tags[$slug] = $tag;
        }

        return $tags;
    }

    /**
     * @param  array<string, ContentCategory>  $categories
     * @param  array<string, ContentTag>  $tags
     */
    private function seedArticles(array $categories, array $tags): void
    {
        $articles = [
            [
                'slug' => 'how-to-plan-your-project',
                'type' => ArticleType::Tutorial,
                'category' => 'guides',
                'tags' => ['planning', 'tips'],
                'title' => 'How to plan your project',
                'summary' => 'Three questions to answer before you get started.',
                'body' => '<p>A little preparation saves time later. Start with the outcome you want, then work backwards.</p><h2>Before you start</h2><ul><li><strong>Goal:</strong> what should be different when the work is done?</li><li><strong>Timing:</strong> is there a date you need to meet?</li><li><strong>Budget:</strong> what range are you comfortable with?</li></ul><p>Not sure about any of these? Contact us and we will talk it through.</p>',
                'featured' => true,
                'days_ago' => 3,
                'video_url' => null,
                'colors' => ['#0E7490', '#22D3EE'],
            ],
            [
                'slug' => 'a-day-with-our-team',
                'type' => ArticleType::Story,
                'category' => 'stories',
                'tags' => ['team', 'behind-the-scenes'],
                'title' => 'A day with our team',
                'summary' => 'What happens between the first coffee and the last email.',
                'body' => '<p>The day starts with a short meeting to agree on what matters most.</p><blockquote><p>"Listen first, and then decide."</p></blockquote>',
                'featured' => true,
                'days_ago' => 8,
                'video_url' => null,
                'colors' => ['#1D4ED8', '#38BDF8'],
            ],
            [
                'slug' => 'how-we-got-started',
                'type' => ArticleType::Story,
                'category' => 'stories',
                'tags' => ['team'],
                'title' => 'How we got started',
                'summary' => 'The idea behind the business and the people who built it.',
                'body' => '<p>We started small, with a few clients and a simple idea: do good work and keep our promises.</p>',
                'featured' => false,
                'days_ago' => 14,
                'video_url' => null,
                'colors' => ['#047857', '#6EE7B7'],
            ],
            [
                'slug' => 'our-new-website-is-live',
                'type' => ArticleType::Article,
                'category' => 'news',
                'tags' => ['updates'],
                'title' => 'Our new website is live',
                'summary' => 'A clearer way to find out what we do and get in touch.',
                'body' => '<p>Welcome to our new website. Take a look around, and contact us if you cannot find what you need.</p>',
                'featured' => false,
                'days_ago' => 20,
                'video_url' => null,
                'colors' => ['#B45309', '#FCD34D'],
            ],
            [
                'slug' => 'a-short-introduction',
                'type' => ArticleType::Video,
                'category' => 'news',
                'tags' => ['behind-the-scenes'],
                'title' => 'A short introduction',
                'summary' => 'Who we are and what we do, in a few minutes.',
                'body' => '<p>Meet the team before you get in touch.</p>',
                'featured' => false,
                'days_ago' => 30,
                'video_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
                'colors' => ['#334155', '#94A3B8'],
            ],
        ];

        foreach ($articles as $data) {
            $article = $this->restored(Article::withTrashed()->updateOrCreate(['slug' => $data['slug']], [
                'article_type' => $data['type'],
                'content_category_id' => $categories[$data['category']]->id,
                'title' => $data['title'],
                'summary' => $data['summary'],
                'body' => $data['body'],
                'video_url' => $data['video_url'],
                'is_featured' => $data['featured'],
                'status' => ContentStatus::Published,
                'published_at' => now()->subDays($data['days_ago'])->setTime(9, 0),
            ]));

            $article->translations()->updateOrCreate(['locale' => 'en'], [
                'title' => $data['title'],
                'summary' => $data['summary'],
                'body' => $data['body'],
            ]);

            $article->tags()->sync(collect($data['tags'])->map(fn (string $slug): int => $tags[$slug]->id)->all());

            $imagePath = PlaceholderImage::make("seed/articles/{$data['slug']}.png", $data['title'], $data['colors'], 1600, 1000);
            $this->attachImage($article, $imagePath, $data['title']);

            $this->seedWebsiteData($article, $data['title'], $data['summary'], Storage::disk('public')->url($imagePath));
        }
    }

    private function attachImage(Article $article, string $path, string $alt): void
    {
        $exists = $article->mediaAssets()->where('path', $path)->exists();

        if ($exists) {
            return;
        }

        $article->mediaAssets()->create([
            'disk' => 'public',
            'path' => $path,
            'name' => basename($path),
            'mime_type' => 'image/png',
            'size' => Storage::disk('public')->size($path),
            'alt' => $alt,
            'is_primary' => true,
            'sort_order' => 1,
        ]);
    }

    /**
     * CMS pages. Pages with a `layout` get that builder layout; the others render their body as a rich-text block.
     *
     * @return array<string, Page>
     */
    private function seedPages(): array
    {
        $pages = [
            'services' => [
                'title' => 'Services',
                'summary' => 'What we offer and how it can help you.',
                'body' => '<h2>What we do</h2><p>Describe your main services here, with a short explanation of who each one is for.</p><h2>Getting started</h2><p>Send us a few details and we will reply with the next steps.</p>',
                'layout' => null,
            ],
            'our-work' => [
                'title' => 'Our work',
                'summary' => 'A selection of recent projects.',
                'body' => '<h2>Recent projects</h2><p>Show examples of your work here, with a photo and a short description of each.</p>',
                'layout' => null,
            ],
            'about' => [
                'title' => 'About us',
                'summary' => 'A small team that cares about doing good work.',
                'body' => '<p>Get to know the people behind the business.</p>',
                'layout' => fn (): array => $this->aboutLayout(),
            ],
            'faq' => [
                'title' => 'Frequently asked questions',
                'summary' => 'Answers about our services, timing and payment.',
                'body' => '<p>Answers to the questions we hear most often.</p>',
                'layout' => fn (): array => $this->faqLayout(),
            ],
            'how-we-work' => [
                'title' => 'How we work',
                'summary' => 'What to expect from first contact to finished work.',
                'body' => '<h2>First contact</h2><p>Tell us what you need and we will ask a few questions.</p><h2>Proposal</h2><p>We confirm the scope, price and dates in writing before we start.</p><p><em>Demo content: replace with your actual process.</em></p>',
                'layout' => null,
            ],
            'contact' => [
                'title' => 'Contact us',
                'summary' => 'Have a question? We would love to hear from you.',
                'body' => '<p>Message us on WhatsApp at <strong>+960 777 0000</strong> or email <a href="mailto:hello@example.com">hello@example.com</a>. We reply within one working day.</p>',
                'layout' => null,
            ],
            'privacy-policy' => [
                'title' => 'Privacy policy',
                'summary' => 'How we collect, use and protect your personal information.',
                'body' => '<p>We collect only what we need to provide our services. We never sell your data.</p><h2>Marketing</h2><p>We only send marketing messages if you opt in, and you can opt out at any time from your account.</p><p><em>Demo content: replace with your actual policy.</em></p>',
                'layout' => null,
            ],
            'terms-and-conditions' => [
                'title' => 'Terms & conditions',
                'summary' => 'The terms that apply when you work with us.',
                'body' => '<p>Prices, taxes and payment terms are confirmed in writing before you pay.</p><p><em>Demo content: replace with your actual terms.</em></p>',
                'layout' => null,
            ],
        ];

        $seeded = [];

        foreach ($pages as $slug => $data) {
            $page = $this->restored(Page::withTrashed()->updateOrCreate(['slug' => $slug], [
                'title' => $data['title'],
                'summary' => $data['summary'],
                'body' => $data['body'],
                'status' => ContentStatus::Published,
                'published_at' => now()->subMonth(),
            ]));

            $page->translations()->updateOrCreate(['locale' => 'en'], [
                'title' => $data['title'],
                'summary' => $data['summary'],
                'body' => $data['body'],
            ]);

            if ($page->published_layout === null) {
                $this->builder->publish($page, null, $data['layout'] === null ? null : ($data['layout'])(), 'Demo content');
            }

            $this->seedWebsiteData($page, $data['title'], $data['summary']);

            $seeded[$slug] = $page;
        }

        return $seeded;
    }

    /**
     * Homepage metadata and, unless one is already published, a demo builder layout.
     */
    private function seedHomepage(): void
    {
        $home = Page::homepage() ?? Page::query()->create([
            'slug' => 'home',
            'system_key' => Page::HOME_KEY,
            'title' => 'Home',
            'status' => ContentStatus::Published,
            'published_at' => now(),
        ]);

        $home->translations()->updateOrCreate(['locale' => 'en'], ['title' => $home->title ?: 'Home']);
        $this->seedWebsiteData($home, 'Welcome to our website', 'Find out what we do, see our work and get in touch.');

        if ($home->published_layout !== null) {
            return;
        }

        $heroImage = PlaceholderImage::make('seed/home/hero.png', 'Welcome', ['#0E7490', '#67E8F9'], 2000, 1000);
        $servicesImage = PlaceholderImage::make('seed/home/services.png', 'Our services', ['#047857', '#FDE68A'], 1400, 1000);
        $workImage = PlaceholderImage::make('seed/home/our-work.png', 'Our work', ['#1E3A8A', '#38BDF8'], 1400, 1000);

        $this->builder->publish($home, null, ['sections' => [
            $this->section('hero', [
                'image' => ['url' => Storage::disk('public')->url($heroImage), 'alt' => 'Welcome'],
                'primary_url' => '/pages/services',
                'secondary_url' => '/pages/our-work',
                'height' => 'large',
            ], [
                'heading' => 'Good work, done well',
                'text' => 'A short sentence about what you do and who you do it for.',
                'primary_label' => 'Our services',
                'secondary_label' => 'See our work',
            ]),
            $this->section('image_text', [
                'image' => ['url' => Storage::disk('public')->url($servicesImage), 'alt' => 'Our services'],
                'image_position' => 'start',
            ], [
                'heading' => 'What we do',
                'text' => '<p>Introduce your main service here and explain how it helps.</p>',
            ]),
            $this->section('image_text', [
                'image' => ['url' => Storage::disk('public')->url($workImage), 'alt' => 'Our work'],
                'image_position' => 'end',
            ], [
                'heading' => 'Our work',
                'text' => '<p>Point visitors to a few projects you are proud of.</p>',
            ]),
            $this->section('featured_articles', ['source' => 'latest', 'limit' => 3, 'columns' => '3'], ['heading' => 'From the journal']),
            $this->section('cta', ['button_url' => '/pages/contact', 'style' => 'primary'], [
                'heading' => 'Have something in mind?',
                'text' => 'Tell us what you need and we will help you choose.',
                'button_label' => 'Contact us',
            ]),
        ]], 'Demo homepage');
    }

    /**
     * @return array<string, mixed>
     */
    private function aboutLayout(): array
    {
        $image = PlaceholderImage::make('seed/pages/about-team.png', 'Our team', ['#B45309', '#FCD34D'], 1400, 1000);

        return ['sections' => [
            $this->section('image_text', [
                'image' => ['url' => Storage::disk('public')->url($image), 'alt' => 'Our team'],
                'image_position' => 'start',
            ], [
                'heading' => 'Our story',
                'text' => '<p>We are a small team that takes pride in its work.</p>',
            ]),
            $this->section('rich_text', ['width' => 'normal'], [
                'heading' => 'What to expect',
                'content' => '<ul><li><strong>Personal service.</strong> You deal with the same people throughout.</li><li><strong>Clear communication.</strong> You always know what happens next.</li><li><strong>Clear prices.</strong> Taxes and extras are shown before you pay.</li></ul>',
            ]),
            $this->section('cta', ['button_url' => '/pages/contact', 'style' => 'primary'], [
                'heading' => 'Work with us',
                'text' => 'Tell us what you need.',
                'button_label' => 'Contact us',
            ]),
        ]];
    }

    /**
     * @return array<string, mixed>
     */
    private function faqLayout(): array
    {
        return ['sections' => [
            $this->listSection('faq', 'items', [
                ['question' => 'How do I get started?', 'answer' => 'Contact us with a short description of what you need and we will reply with the next steps.'],
                ['question' => 'How much does it cost?', 'answer' => 'It depends on the work. We confirm the price in writing before we start.'],
                ['question' => 'How long does it take?', 'answer' => 'We agree on dates with you at the start and tell you early if anything changes.'],
                ['question' => 'How can I pay?', 'answer' => 'Replace this answer with the payment methods you accept.'],
            ], [], ['heading' => 'Frequently asked questions']),
        ]];
    }

    /**
     * A new builder section with the given settings and English text merged over the block defaults.
     *
     * @param  array<string, mixed>  $settings
     * @param  array<string, mixed>  $text
     * @return array<string, mixed>
     */
    private function section(string $type, array $settings = [], array $text = []): array
    {
        $section = $this->normalizer->newSection($type);
        $section['settings'] = [...$section['settings'], ...$settings];
        $section['translations']['en'] = [...($section['translations']['en'] ?? []), ...$text];

        return $section;
    }

    /**
     * A builder section with a repeatable list (FAQ, testimonials). List items keep their non-translatable fields in
     * settings and their translatable fields in the English translation, keyed by item id.
     *
     * @param  list<array<string, string>>  $items
     * @param  list<string>  $plainFields  Item fields stored in settings (not translatable).
     * @param  array<string, mixed>  $text
     * @return array<string, mixed>
     */
    private function listSection(string $type, string $listKey, array $items, array $plainFields, array $text = []): array
    {
        $section = $this->section($type, [], $text);
        $settingsItems = [];
        $translatedItems = [];

        foreach ($items as $index => $item) {
            $id = "{$type}-{$index}";
            $settingsItems[] = ['id' => $id, ...array_intersect_key($item, array_flip($plainFields))];
            $translatedItems[$id] = array_diff_key($item, array_flip($plainFields));
        }

        $section['settings'][$listKey] = $settingsItems;
        $section['translations']['en'][$listKey] = $translatedItems;

        return $section;
    }

    /**
     * Restores a soft-deleted demo record so re-seeding brings it back.
     *
     * @template TModel of ContentCategory|ContentTag|Article|Page
     *
     * @param  TModel  $model
     * @return TModel
     */
    private function restored(ContentCategory|ContentTag|Article|Page $model): ContentCategory|ContentTag|Article|Page
    {
        if ($model->trashed()) {
            $model->restore();
        }

        return $model;
    }
}
