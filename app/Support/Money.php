<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;
use JsonSerializable;
use Stringable;

/**
 * An INR amount, held as an integer number of paise.
 *
 * Every currency calculation in FLOREX happens through this type. Money is never
 * a float: 0.1 + 0.2 is not 0.3, and that rounding error becomes a wrong invoice.
 * Columns are named *_paise and store this integer directly.
 */
final class Money implements JsonSerializable, Stringable
{
    public const SYMBOL = '₹';

    private function __construct(
        public readonly int $paise,
    ) {}

    public static function fromPaise(int $paise): self
    {
        return new self($paise);
    }

    /**
     * Build from a rupee amount given as an integer or a decimal string.
     *
     * Strings are used rather than floats so no precision is lost: '1095.50'
     * becomes 109550 paise exactly.
     */
    public static function fromRupees(int|string $rupees): self
    {
        $value = (string) $rupees;

        if (preg_match('/^(-?)(\d+)(?:\.(\d{1,2}))?$/', $value, $matches) !== 1) {
            throw new InvalidArgumentException(
                "Rupee amount [{$value}] must be a whole number or have at most two decimal places."
            );
        }

        [, $sign, $whole] = $matches;
        $fraction = str_pad($matches[3] ?? '0', 2, '0');

        $paise = ((int) $whole * 100) + (int) $fraction;

        return new self($sign === '-' ? -$paise : $paise);
    }

    public static function zero(): self
    {
        return new self(0);
    }

    /**
     * Decimal rupee string, always with two places: '795.00'.
     */
    public function rupees(): string
    {
        $sign = $this->paise < 0 ? '-' : '';
        $absolute = abs($this->paise);

        return $sign.intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }

    /**
     * Display string in Indian digit grouping: '₹795', '₹1,095.50', '₹1,00,000'.
     *
     * Paise are shown only when they are not zero, which is how prices are
     * written on the storefront.
     */
    public function format(): string
    {
        $absolute = abs($this->paise);
        $fraction = $absolute % 100;

        $text = self::SYMBOL.self::group((string) intdiv($absolute, 100));

        if ($fraction !== 0) {
            $text .= '.'.str_pad((string) $fraction, 2, '0', STR_PAD_LEFT);
        }

        return ($this->paise < 0 ? '-' : '').$text;
    }

    public function plus(self $other): self
    {
        return new self($this->paise + $other->paise);
    }

    public function minus(self $other): self
    {
        return new self($this->paise - $other->paise);
    }

    public function times(int $quantity): self
    {
        return new self($this->paise * $quantity);
    }

    public function isZero(): bool
    {
        return $this->paise === 0;
    }

    public function isNegative(): bool
    {
        return $this->paise < 0;
    }

    public function equals(self $other): bool
    {
        return $this->paise === $other->paise;
    }

    /**
     * API shape: the integer for maths, the string for display, so no client
     * ever does currency arithmetic of its own.
     *
     * @return array{paise: int, display: string}
     */
    public function toArray(): array
    {
        return [
            'paise' => $this->paise,
            'display' => $this->format(),
        ];
    }

    /**
     * @return array{paise: int, display: string}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    public function __toString(): string
    {
        return $this->format();
    }

    /**
     * Indian grouping: last three digits, then pairs. 100000 -> '1,00,000'.
     */
    private static function group(string $digits): string
    {
        if (strlen($digits) <= 3) {
            return $digits;
        }

        $lastThree = substr($digits, -3);
        $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($digits, 0, -3));

        return $rest.','.$lastThree;
    }
}
