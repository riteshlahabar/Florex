<?php

declare(strict_types=1);

namespace Florex\Customers\Models;

use Florex\Admin\Models\AdminUser;
use Florex\Customers\Enums\ApprovalStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One change of a customer's approval: who changed it, to what, and why.
 */
#[Fillable(['user_id', 'admin_user_id', 'from_status', 'to_status', 'note'])]
class CustomerApproval extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'from_status' => ApprovalStatus::class,
            'to_status' => ApprovalStatus::class,
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<AdminUser, $this> */
    public function adminUser(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class);
    }
}
