<?php

declare(strict_types=1);

namespace Florex\Admin\Data;

use Florex\Admin\Enums\AdminRole;
use Florex\Admin\Models\AdminUser;

/**
 * Who is changing whose account, both read under a lock.
 */
final readonly class AdminUserChange
{
    public function __construct(
        public AdminUser $actor,
        public AdminUser $person,
        /** Whether another active super admin remains without this person. */
        public bool $anotherSuperAdmin,
    ) {}

    public function isSelf(): bool
    {
        return $this->actor->is($this->person);
    }

    public function isLastSuperAdmin(): bool
    {
        return $this->person->role === AdminRole::SuperAdmin
            && $this->person->is_active
            && ! $this->anotherSuperAdmin;
    }
}
