<?php

namespace App\Enums;

enum NewsletterTemplate: string
{
    case Digest = 'digest';
    case Freeform = 'freeform';

    public function label(): string
    {
        return match ($this) {
            self::Digest => 'Digest — jobs, articles and events',
            self::Freeform => 'Freeform — announcement',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Digest => 'Digest',
            self::Freeform => 'Freeform',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_column(
            array_map(fn (self $case): array => [$case->value, $case->label()], self::cases()),
            1,
            0,
        );
    }
}
