<?php

declare(strict_types=1);

namespace Florex\Notifications\Data;

/**
 * One thing the health check looked at. No alert means it is fine.
 */
final readonly class HealthFinding
{
    /**
     * @param  bool  $confirm  tell staff only when the next check finds it too
     */
    public function __construct(
        public string $key,
        public string $label,
        public string $detail,
        public ?SystemAlert $alert = null,
        public bool $confirm = false,
    ) {}

    public function isGood(): bool
    {
        return $this->alert === null;
    }
}
