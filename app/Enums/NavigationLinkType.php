<?php

namespace App\Enums;

enum NavigationLinkType: string
{
    case Url = 'url';
    case Page = 'page';
    case ContentCategory = 'content_category';
    case Articles = 'articles';

    public function label(): string
    {
        return match ($this) {
            self::Url => 'Custom URL',
            self::Page => 'CMS page',
            self::ContentCategory => 'Content category',
            self::Articles => 'Blog / articles',
        };
    }

    public function requiresLinkable(): bool
    {
        return in_array($this, [self::Page, self::ContentCategory], true);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $type): array => ['value' => $type->value, 'label' => $type->label()],
            self::cases(),
        );
    }
}
