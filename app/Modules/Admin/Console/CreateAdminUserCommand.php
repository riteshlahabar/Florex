<?php

declare(strict_types=1);

namespace Florex\Admin\Console;

use Florex\Admin\Actions\CreateAdminUserAction;
use Florex\Admin\Enums\AdminRole;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * The bootstrap path for the first admin: there is no sign-up screen, and the
 * admin-users screen needs an admin to reach it. The password is asked for
 * with hidden input, never taken as an argument, so it stays out of shell
 * history.
 */
class CreateAdminUserCommand extends Command
{
    protected $signature = 'florex:admin:create
        {email : Sign-in email}
        {--name= : Display name (asked if omitted)}
        {--role=super_admin : super_admin, manager, operations, content_editor, catalogue_manager, customer_support, finance_manager or delivery_manager}';

    protected $description = 'Create a FLOREX admin account';

    public function handle(CreateAdminUserAction $create): int
    {
        $name = (string) ($this->option('name') ?: $this->ask('Name'));
        $password = (string) $this->secret('Password (min 8 characters)');
        $confirmation = (string) $this->secret('Confirm password');

        $validator = Validator::make([
            'email' => $this->argument('email'),
            'name' => $name,
            'role' => $this->option('role'),
            'password' => $password,
            'password_confirmation' => $confirmation,
        ], [
            'email' => ['required', 'email', 'max:255', 'unique:admin_users,email'],
            'name' => ['required', 'string', 'max:120'],
            'role' => ['required', 'in:'.implode(',', array_column(AdminRole::cases(), 'value'))],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $admin = $create->handle($name, (string) $this->argument('email'), $password, AdminRole::from((string) $this->option('role')));

        $this->info("Admin {$admin->email} created as {$admin->role->label()}. Sign in at ".route('admin.login'));

        return self::SUCCESS;
    }
}
