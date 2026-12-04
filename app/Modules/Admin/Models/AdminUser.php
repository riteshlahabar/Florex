<?php

declare(strict_types=1);

namespace Florex\Admin\Models;

use Florex\Admin\Database\Factories\AdminUserFactory;
use Florex\Admin\Enums\AdminAbility;
use Florex\Admin\Enums\AdminRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * A member of FLOREX staff.
 *
 * `role` and `is_active` are deliberately NOT mass assignable: granting
 * yourself a role, or re-enabling a disabled account, must go through an
 * explicit write by someone who already holds ManageAdmins.
 */
#[Fillable(['name', 'email', 'password', 'last_login_at'])]
#[UseFactory(AdminUserFactory::class)]
class AdminUser extends Authenticatable
{
    /** @use HasFactory<AdminUserFactory> */
    use HasFactory, Notifiable;

    /**
     * @var list<string>
     */
    protected $hidden = ['password', 'remember_token'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => AdminRole::class,
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Gating asks this, never the role directly - so a route says what it
     * needs ("confirm orders") rather than who is allowed to do it.
     */
    public function can($abilities, $arguments = []): bool
    {
        $ability = $abilities instanceof AdminAbility
            ? $abilities
            : AdminAbility::tryFrom((string) $abilities);

        if ($ability === null) {
            return false;
        }

        return $this->is_active && $this->role->can($ability);
    }
}
