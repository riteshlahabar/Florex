<?php

declare(strict_types=1);

namespace Florex\Customers\Database\Factories;

use Florex\Customers\Enums\ApprovalStatus;
use Florex\Customers\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A FLOREX customer. There is no password: the mobile number is the identity
 * and a code sent to it verifies it, so a factory user is already "signed in" as
 * far as the application is concerned. It is approved too, so it can buy; use
 * `approval()` for one that is not.
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'name' => fake()->name(),
            'phone' => '9'.fake()->unique()->numerify('#########'),
            'last_login_at' => now(),
            'approval_status' => ApprovalStatus::Approved,
        ];
    }

    public function approval(ApprovalStatus $status, ?string $note = null): static
    {
        return $this->state(['approval_status' => $status, 'approval_note' => $note]);
    }

    /**
     * A customer an admin has disabled. is_active is not mass assignable, so it
     * is forced after creation rather than passed through fill().
     */
    public function disabled(): static
    {
        return $this->afterCreating(
            fn (User $user) => $user->forceFill(['is_active' => false])->save()
        );
    }
}
