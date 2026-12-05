<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Enums\AdminRole;
use Florex\Admin\Models\AdminUser;
use Illuminate\Support\Facades\Hash;

class CreateAdminUserCommandTest extends AdminTestCase
{
    public function test_it_creates_an_active_admin_with_the_chosen_role(): void
    {
        $this->artisan('florex:admin:create', ['email' => 'Owner@Florex.test', '--name' => 'Owner', '--role' => 'manager'])
            ->expectsQuestion('Password (min 12 characters)', 'a-long-password-1')
            ->expectsQuestion('Confirm password', 'a-long-password-1')
            ->assertSuccessful();

        $admin = AdminUser::query()->where('email', 'owner@florex.test')->firstOrFail();
        $this->assertSame(AdminRole::Manager, $admin->role);
        $this->assertTrue($admin->is_active);
        $this->assertTrue(Hash::check('a-long-password-1', $admin->password));
    }

    public function test_it_refuses_a_short_or_mismatched_password_and_a_taken_email(): void
    {
        AdminUser::factory()->create(['email' => 'taken@florex.test']);

        $this->artisan('florex:admin:create', ['email' => 'taken@florex.test', '--name' => 'X'])
            ->expectsQuestion('Password (min 12 characters)', 'short')
            ->expectsQuestion('Confirm password', 'different')
            ->assertFailed();

        $this->assertSame(1, AdminUser::query()->count());
    }
}
