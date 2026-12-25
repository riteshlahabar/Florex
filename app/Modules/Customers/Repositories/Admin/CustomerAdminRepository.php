<?php

declare(strict_types=1);

namespace Florex\Customers\Repositories\Admin;

use App\Support\Admin\SimpleTableSource;
use App\Support\Admin\TableQuery;
use Florex\Customers\Enums\ApprovalStatus;
use Florex\Customers\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Customers as staff see them: every account, with how many orders it has
 * placed and when it last ordered.
 *
 * @extends SimpleTableSource<User>
 */
class CustomerAdminRepository extends SimpleTableSource
{
    protected function model(): string
    {
        return User::class;
    }

    protected function searchColumns(): array
    {
        return ['name', 'email', 'phone', 'business_name'];
    }

    protected function defaultOrder(Builder $builder): void
    {
        $builder->latest('id');
    }

    protected function applyFilters(Builder $builder, TableQuery $query): void
    {
        $approval = ApprovalStatus::tryFrom((string) $query->filter('approval'));

        if ($approval !== null) {
            $builder->where('approval_status', $approval);
        }
    }

    protected function forTable(TableQuery $query): Builder
    {
        return parent::forTable($query)
            ->withCount('orders')
            ->withMax('orders', 'placed_at');
    }

    /**
     * One customer with what the detail screen shows: the latest orders and
     * the saved addresses.
     */
    public function forDetail(User $user): User
    {
        return $user->load([
            'orders' => fn ($orders) => $orders->latest('placed_at')->limit(20),
            'approvals' => fn ($approvals) => $approvals->with('adminUser')->latest('id')->limit(20),
            'addresses' => fn ($addresses) => $addresses->orderByDesc('is_default')->orderBy('id'),
        ])->loadCount('orders');
    }

    /**
     * Read under a row lock, so the change log gets the value that was replaced.
     */
    public function lockedIsActive(User $user): bool
    {
        return (bool) User::query()->lockForUpdate()->findOrFail($user->getKey())->is_active;
    }

    /**
     * is_active is not mass assignable on purpose (only staff disable a
     * customer), hence forceFill here and nowhere else.
     */
    public function setActive(User $user, bool $active): void
    {
        $user->forceFill(['is_active' => $active])->save();
    }

    public function revokeTokens(User $user): void
    {
        $user->tokens()->delete();
    }

    /**
     * A new random remember token invalidates every "remember me" cookie
     * issued against the old one.
     */
    public function rotateRememberToken(User $user): void
    {
        $user->forceFill(['remember_token' => Str::random(60)])->save();
    }
}
