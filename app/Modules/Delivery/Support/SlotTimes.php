<?php

declare(strict_types=1);

namespace Florex\Delivery\Support;

/**
 * What a slot's times decide on their own: the label customers read
 * ("9 AM - 12 PM", "9:30 AM - 1 PM") and the order slots are shown in
 * (minutes after midnight of the start, so slots list by start time).
 */
final class SlotTimes
{
    /**
     * @param  string  $start  HH:MM or HH:MM:SS
     * @param  string  $end  HH:MM or HH:MM:SS
     */
    public static function label(string $start, string $end): string
    {
        return self::clock($start).' - '.self::clock($end);
    }

    public static function sortOrder(string $start): int
    {
        [$hours, $minutes] = self::parts($start);

        return $hours * 60 + $minutes;
    }

    private static function clock(string $time): string
    {
        [$hours, $minutes] = self::parts($time);
        $hour = $hours % 12 === 0 ? 12 : $hours % 12;

        return $hour.($minutes === 0 ? '' : sprintf(':%02d', $minutes)).($hours < 12 ? ' AM' : ' PM');
    }

    /**
     * @return array{0: int, 1: int}
     */
    private static function parts(string $time): array
    {
        $parts = explode(':', $time);

        return [(int) $parts[0], (int) ($parts[1] ?? 0)];
    }
}
