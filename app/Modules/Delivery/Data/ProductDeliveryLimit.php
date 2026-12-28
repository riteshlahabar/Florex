<?php

declare(strict_types=1);

namespace Florex\Delivery\Data;

use Carbon\CarbonImmutable;
use Florex\Delivery\Enums\DateRule;

/**
 * One product's own booking rules: days it needs to prepare, and the dates it
 * can or cannot be delivered on.
 */
final readonly class ProductDeliveryLimit
{
    /**
     * @param  array<int, string>  $dates  yyyy-mm-dd
     */
    public function __construct(
        public string $product,
        public int $leadTimeDays = 0,
        public DateRule $rule = DateRule::Any,
        public array $dates = [],
    ) {}

    public function limitsAnything(): bool
    {
        return $this->leadTimeDays > 0 || $this->rule !== DateRule::Any;
    }

    public function allowsDate(CarbonImmutable $date): bool
    {
        $listed = in_array($date->format('Y-m-d'), $this->dates, true);

        return match ($this->rule) {
            DateRule::Any => true,
            DateRule::Only => $listed,
            DateRule::Except => ! $listed,
        };
    }
}
