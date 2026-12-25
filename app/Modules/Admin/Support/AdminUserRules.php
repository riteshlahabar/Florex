<?php

declare(strict_types=1);

namespace Florex\Admin\Support;

use Florex\Admin\Data\AdminUserChange;
use Florex\Admin\Enums\AdminAbility;
use Florex\Admin\Enums\AdminRole;
use Florex\Admin\Models\AdminUser;
use Florex\Admin\Repositories\AdminUserRepository;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;

/**
 * Who may change an admin account. Asked by the Actions, inside their
 * transaction: everybody a decision depends on is read again under a lock, so a
 * person demoted a moment ago cannot finish what they started, and two super
 * admins cannot switch each other off at the same time.
 */
class AdminUserRules
{
    public function __construct(private readonly AdminUserRepository $admins) {}

    /**
     * The person acting, still allowed to manage admin users.
     *
     * @throws AuthorizationException
     */
    public function actor(AdminUser $actor): AdminUser
    {
        return $this->allowed($this->admins->lockForChange([$actor->id])->get($actor->id));
    }

    /**
     * The acting person and the account they are changing. Refuses an account
     * whose role can do more than the actor's own.
     *
     * @throws AuthorizationException
     * @throws ModelNotFoundException<AdminUser> the account is gone
     */
    public function change(AdminUser $actor, AdminUser $person): AdminUserChange
    {
        $locked = $this->admins->lockForChange([$actor->id, $person->id]);

        $actor = $this->allowed($locked->get($actor->id));
        $person = $locked->get($person->id)
            ?? throw (new ModelNotFoundException)->setModel(AdminUser::class, [$person->id]);

        if (! $actor->role->covers($person->role)) {
            throw new AuthorizationException('Your role does not allow that.');
        }

        return new AdminUserChange($actor, $person, $locked->contains(
            fn (AdminUser $other): bool => $other->id !== $person->id
                && $other->role === AdminRole::SuperAdmin
                && $other->is_active
        ));
    }

    /**
     * @throws ValidationException when the role can do something the actor cannot
     */
    public function mayGive(AdminUser $actor, AdminRole $role): void
    {
        if (! $actor->role->covers($role)) {
            self::refuse('role', 'You cannot give a role that can do more than your own.');
        }
    }

    /**
     * @throws ValidationException
     */
    public static function refuse(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    /**
     * @throws AuthorizationException
     */
    private function allowed(?AdminUser $actor): AdminUser
    {
        return $actor?->can(AdminAbility::ManageAdmins)
            ? $actor
            : throw new AuthorizationException('Your role does not allow that.');
    }
}
