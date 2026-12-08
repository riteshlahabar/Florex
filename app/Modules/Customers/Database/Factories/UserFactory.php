<?php

declare(strict_types=1);

namespace Florex\Customers\Database\Factories;

use Florex\Customers\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A FLOREX customer. There is no password: the email address is the identity
 * and an emailed code verifies it, so a factory user is already "signed in" as
 * far as the application is concerned.
 *
 * The address is lower-cased like a real one - sign-in normalises before it
 * looks a customer up, so a factory address with a capital letter would be
 * unfindable by the code under test.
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
            // Optional on an account, and only ever a delivery contact.
            'phone' => '9'.fake()->unique()->numerify('#########'),
            'last_login_at' => now(),
        ];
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
