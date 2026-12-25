<?php

declare(strict_types=1);

namespace Florex\Admin\Models;

use Florex\Admin\Enums\AuditType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * One line of the change log. Written by RecordAuditAction, and never changed or
 * removed afterwards.
 */
#[Fillable(['admin_user_id', 'type', 'record_id', 'record', 'field', 'old_value', 'new_value', 'created_at'])]
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        $refuse = fn () => throw new LogicException('The change log is append-only.');

        static::updating($refuse);
        static::deleting($refuse);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['type' => AuditType::class];
    }

    /** @return BelongsTo<AdminUser, $this> */
    public function adminUser(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class);
    }
}
