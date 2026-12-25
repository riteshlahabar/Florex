<?php

declare(strict_types=1);

namespace Florex\Admin\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\DataTable;
use App\Support\Dates;
use Florex\Admin\Enums\AdminRole;
use Florex\Admin\Models\AdminUser;
use Florex\Admin\Repositories\AdminUserTableRepository;

/**
 * Export only, and never a password or token.
 */
class AdminUsersTable extends DataTable
{
    protected function columns(): array
    {
        return [
            Column::make('name', 'Name')->sortable(),
            Column::make('email', 'Email')->sortable(),
            Column::make('role', 'Role')->sortable(),
            Column::make('last_login_at', 'Last sign-in')->sortable(),
            Column::make('status', 'Status')->sortable('is_active'),
            Column::actions(),
        ];
    }

    protected function source(): TableSource
    {
        return app(AdminUserTableRepository::class);
    }

    protected function rowView(): string
    {
        return 'admin.system.rows.user';
    }

    protected function filterOptions(): array
    {
        $roles = [];

        foreach (AdminRole::cases() as $role) {
            $roles[$role->value] = $role->label();
        }

        return [
            'role' => ['label' => 'Role', 'options' => $roles],
            'status' => ['label' => 'Status', 'options' => ['active' => 'Active', 'inactive' => 'Inactive']],
        ];
    }

    protected function emptyMessage(): string
    {
        return 'No admin users yet. Add the people who work in this panel and choose what each may do.';
    }

    protected function searchPlaceholder(): string
    {
        return 'Name or email';
    }

    protected function exportRow(mixed $row): array
    {
        /** @var AdminUser $row */
        return [
            $row->name,
            $row->email,
            $row->role->label(),
            Dates::dateTime($row->last_login_at) ?? 'Never',
            $row->is_active ? 'Active' : 'Inactive',
        ];
    }
}
