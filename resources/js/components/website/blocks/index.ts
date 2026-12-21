import type { Component } from 'vue';
import CtaBlock from './CtaBlock.vue';
import FaqBlock from './FaqBlock.vue';
import FeaturedArticlesBlock from './FeaturedArticlesBlock.vue';
import GalleryBlock from './GalleryBlock.vue';
import HeroBlock from './HeroBlock.vue';
import ImageTextBlock from './ImageTextBlock.vue';
import NewsletterBlock from './NewsletterBlock.vue';
import RichTextBlock from './RichTextBlock.vue';
import SpacerBlock from './SpacerBlock.vue';
import TestimonialsBlock from './TestimonialsBlock.vue';
import VideoBlock from './VideoBlock.vue';

/** Storefront component per builder block type (keep in sync with `App\Support\WebsiteBuilder\BlockRegistry`). */
export const blockComponents: Record<string, Component> = {
    hero: HeroBlock,
    image_text: ImageTextBlock,
    rich_text: RichTextBlock,
    featured_articles: FeaturedArticlesBlock,
    gallery: GalleryBlock,
    video: VideoBlock,
    cta: CtaBlock,
    faq: FaqBlock,
    testimonials: TestimonialsBlock,
    newsletter: NewsletterBlock,
    spacer: SpacerBlock,
};
