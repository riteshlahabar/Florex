<?php

declare(strict_types=1);

namespace Florex\Catalog\Enums;

/**
 * What a customer can report. The values are part of the web and API URLs.
 */
enum ReportTarget: string
{
    case Review = 'review';
    case Question = 'question';
    case Answer = 'answer';

    /**
     * As staff see it.
     */
    public function label(): string
    {
        return match ($this) {
            self::Review => 'Review',
            self::Question => 'Question',
            self::Answer => 'Answer',
        };
    }

    /**
     * The route requirement: one of the values and nothing else.
     */
    public static function pattern(): string
    {
        return implode('|', array_column(self::cases(), 'value'));
    }
}
