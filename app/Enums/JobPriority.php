<?php

namespace App\Enums;

enum JobPriority: string
{
    case Low = 'low';
    case Normal = 'normal';
    case High = 'high';

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}
