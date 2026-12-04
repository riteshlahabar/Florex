<?php

declare(strict_types=1);

namespace Florex\Admin\Database\Factories;

use Florex\Admin\Enums\AdminRole;
use Florex\Admin\Models\AdminUser;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AdminUser>
 */
class AdminUserFactory extends Factory
{
    protected $model = AdminUser::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password',
            'last_login_at' => null,
        ];
    }

    /**
     * `role` and `is_active` are not mass assignable, so the states below
     * force them in `afterMaking` - before the insert, not after it.
     *
     * Doing it in `afterCreating` would insert the row first and leave the
     * in-memory model's role null until a refresh, which is a trap: the test
     * would pass on the database and read null in the assertion.
     */
    public function configure(): static
    {
        return $this->afterMaking(function (AdminUser $admin): void {
            if ($admin->role === null) {
                $admin->forceFill(['role' => AdminRole::Operations]);
            }
        });
    }

    public function role(AdminRole $role): static
    {
        return $this->afterMaking(
            fn (AdminUser $admin) => $admin->forceFill(['role' => $role])
        );
    }

    public function superAdmin(): static
    {
        return $this->role(AdminRole::SuperAdmin);
    }

    public function manager(): static
    {
        return $this->role(AdminRole::Manager);
    }

    public function operations(): static
    {
        return $this->role(AdminRole::Operations);
    }

    public function contentEditor(): static
    {
        return $this->role(AdminRole::ContentEditor);
    }

    public function disabled(): static
    {
        return $this->afterMaking(
            fn (AdminUser $admin) => $admin->forceFill(['is_active' => false])
        );
    }
}
