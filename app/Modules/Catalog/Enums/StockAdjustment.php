<?php

declare(strict_types=1);

namespace Florex\Catalog\Enums;

/**
 * What staff choose on the stock form. Each one says which way the stock goes,
 * so the quantity typed is always a plain positive number.
 */
enum StockAdjustment: string
{
    case Received = 'received';
    case Damaged = 'damaged';
    case WrittenOff = 'written_off';
    case CorrectUp = 'correct_up';
    case CorrectDown = 'correct_down';

    public function label(): string
    {
        return match ($this) {
            self::Received => 'Received - add',
            self::Damaged => 'Damaged - take out',
            self::WrittenOff => 'Written off - take out',
            self::CorrectUp => 'Count was too low - add',
            self::CorrectDown => 'Count was too high - take out',
        };
    }

    public function type(): StockMovementType
    {
        return match ($this) {
            self::Received => StockMovementType::Received,
            self::Damaged => StockMovementType::Damaged,
            self::WrittenOff => StockMovementType::WrittenOff,
            self::CorrectUp, self::CorrectDown => StockMovementType::Adjusted,
        };
    }

    /**
     * The quantity as a change to the stock: below zero when it is taken out.
     */
    public function signed(int $quantity): int
    {
        return match ($this) {
            self::Received, self::CorrectUp => $quantity,
            self::Damaged, self::WrittenOff, self::CorrectDown => -$quantity,
        };
    }
}
