<?php

declare(strict_types=1);

namespace Florex\Catalog\Enums;

/**
 * What one unit of a variant is. The variant's price and stock both count one
 * of these, so "₹500 / bundle" means one bundle costs ₹500 and a stock of 10 is
 * ten bundles. The order line keeps its own copy (`order_items.unit`), so a
 * later change here never rewrites an old order.
 */
enum VariantUnit: string
{
    case Piece = 'piece';
    case Bundle = 'bundle';
    case Kg = 'kg';
    case Dozen = 'dozen';
    case Pack = 'pack';
    case Bunch = 'bunch';
    case Stem = 'stem';
    case Box = 'box';

    public const self DEFAULT = self::Piece;

    public function label(): string
    {
        return $this->value;
    }

    public function plural(): string
    {
        return match ($this) {
            self::Piece => 'pieces',
            self::Bundle => 'bundles',
            self::Kg => 'kg',
            self::Dozen => 'dozens',
            self::Pack => 'packs',
            self::Bunch => 'bunches',
            self::Stem => 'stems',
            self::Box => 'boxes',
        };
    }

    /** "1 bundle", "2 bundles", "3 kg". */
    public function quantity(int $quantity): string
    {
        return $quantity.' '.($quantity === 1 ? $this->label() : $this->plural());
    }

    /**
     * A stored value, or the default for null, blank or anything unknown - a
     * display must never fail on a unit.
     */
    public static function of(self|string|null $value): self
    {
        if ($value instanceof self) {
            return $value;
        }

        return self::tryFrom((string) $value) ?? self::DEFAULT;
    }

    /**
     * A key or a label as typed in a sheet, any case. Blank is the default;
     * anything else unknown is null, for the caller to refuse.
     */
    public static function parse(?string $typed): ?self
    {
        $typed = strtolower(trim((string) $typed));

        if ($typed === '') {
            return self::DEFAULT;
        }

        foreach (self::cases() as $unit) {
            if (in_array($typed, [$unit->value, $unit->label(), $unit->plural()], true)) {
                return $unit;
            }
        }

        return null;
    }

    /**
     * The API shape, the same on a variant, a card, a cart line and an order line.
     *
     * @return array{unit: string, unit_label: string, unit_label_plural: string}
     */
    public function toApi(): array
    {
        return ['unit' => $this->value, 'unit_label' => $this->label(), 'unit_label_plural' => $this->plural()];
    }

    /**
     * For a select: key => label.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $unit) {
            $options[$unit->value] = $unit->label();
        }

        return $options;
    }
}
