<?php

namespace App\Enums;

enum ContentStatus: string
{
    case Draft = 'draft';
    case Review = 'review';
    case Scheduled = 'scheduled';
    case Published = 'published';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Review => 'In review',
            self::Scheduled => 'Scheduled',
            self::Published => 'Published',
        };
    }

    /**
     * @return list<ContentStatus>
     */
    public function nextAllowed(): array
    {
        return match ($this) {
            self::Draft => [self::Review, self::Scheduled, self::Published],
            self::Review => [self::Draft, self::Scheduled, self::Published],
            self::Scheduled => [self::Draft, self::Review, self::Published],
            self::Published => [self::Draft],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return $target === $this || in_array($target, $this->nextAllowed(), true);
    }

    /**
     * Statuses that make content public (now or at a future time) and therefore need approval rights.
     */
    public function requiresApproval(): bool
    {
        return $this === self::Scheduled || $this === self::Published;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $status): array => ['value' => $status->value, 'label' => $status->label()],
            self::cases(),
        );
    }

    /**
     * @return list<string>
     */
    public function selectableValues(): array
    {
        return array_map(
            fn (self $status): string => $status->value,
            [$this, ...$this->nextAllowed()],
        );
    }
}
