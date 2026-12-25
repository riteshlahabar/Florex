<?php

declare(strict_types=1);

namespace Florex\Catalog\Enums;

/**
 * Why a variant's stock changed.
 */
enum StockMovementType: string
{
    // Stock it started with: a new variant, or when the history began.
    case Opening = 'opening';

    // By staff.
    case Received = 'received';
    case Damaged = 'damaged';
    case WrittenOff = 'written_off';
    case Adjusted = 'adjusted';

    // By an order: placed, confirmed, ended before confirmation, cancelled after it.
    case Reserved = 'reserved';
    case Sold = 'sold';
    case Released = 'released';
    case Restocked = 'restocked';

    public function label(): string
    {
        return match ($this) {
            self::Opening => 'Opening stock',
            self::Received => 'Received',
            self::Damaged => 'Damaged',
            self::WrittenOff => 'Written off',
            self::Adjusted => 'Adjusted',
            self::Reserved => 'Reserved for an order',
            self::Sold => 'Sold',
            self::Released => 'Reservation released',
            self::Restocked => 'Returned to stock',
        };
    }

    /**
     * Made by an order rather than by a person. Who moved the order is in the
     * order's own history.
     */
    public function isByOrder(): bool
    {
        return in_array($this, [self::Reserved, self::Sold, self::Released, self::Restocked], true);
    }

    /**
     * @return array<string, string> value => label
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $type) {
            $options[$type->value] = $type->label();
        }

        return $options;
    }
}
