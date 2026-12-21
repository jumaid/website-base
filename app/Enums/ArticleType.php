<?php

namespace App\Enums;

enum ArticleType: string
{
    case Article = 'article';
    case Tutorial = 'tutorial';
    case Video = 'video';
    case Story = 'story';

    public function label(): string
    {
        return match ($this) {
            self::Article => 'Blog article',
            self::Tutorial => 'Tutorial',
            self::Video => 'Video',
            self::Story => 'Story',
        };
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
