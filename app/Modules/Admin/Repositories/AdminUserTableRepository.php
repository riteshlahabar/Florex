<?php

declare(strict_types=1);

namespace Florex\Admin\Repositories;

use App\Support\Admin\SimpleTableSource;
use App\Support\Admin\TableQuery;
use Florex\Admin\Enums\AdminRole;
use Florex\Admin\Models\AdminUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The admin users list, and whether a person can be deleted from it.
 *
 * @extends SimpleTableSource<AdminUser>
 */
class AdminUserTableRepository extends SimpleTableSource
{
    /**
     * Every column that names an admin, as table => columns. A new one is added
     * here, or deleting its person would lose who did it.
     *
     * @var array<string, array<int, string>>
     */
    private const array NAMED_IN = [
        'orders' => ['confirmed_by', 'rejected_by'],
        'order_notes' => ['admin_user_id'],
        'delivery_assignments' => ['assigned_by'],
        'delivery_attempts' => ['recorded_by'],
        'refunds' => ['processed_by'],
        'reviews' => ['approved_by'],
        'product_questions' => ['answered_by', 'approved_by'],
        'content_reports' => ['handled_by'],
        'contact_submissions' => ['handled_by'],
        'customer_approvals' => ['admin_user_id'],
        'audit_logs' => ['admin_user_id'],
        'stock_movements' => ['admin_user_id'],
        'campaigns' => ['sent_by'],
    ];

    protected function model(): string
    {
        return AdminUser::class;
    }

    protected function searchColumns(): array
    {
        return ['name', 'email'];
    }

    protected function defaultOrder(Builder $builder): void
    {
        $builder->orderByDesc('is_active')->orderBy('name');
    }

    protected function applyFilters(Builder $builder, TableQuery $query): void
    {
        $role = $query->filter('role');
        $role = is_string($role) ? AdminRole::tryFrom($role) : null;

        if ($role !== null) {
            $builder->where('role', $role);
        }
    }

    /**
     * Whether any record names this person as the one who did something.
     */
    public function isInUse(AdminUser $person): bool
    {
        foreach (self::NAMED_IN as $table => $columns) {
            foreach ($columns as $column) {
                if (DB::table($table)->where($column, $person->id)->exists()) {
                    return true;
                }
            }
        }

        // Here the same number can be a customer's.
        return DB::table('order_status_history')
            ->where('changed_by_type', 'admin')
            ->where('changed_by', $person->id)
            ->exists();
    }
}
