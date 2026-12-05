<?php

declare(strict_types=1);

namespace Florex\Content\Models;

use Florex\Admin\Models\AdminUser;
use Florex\Content\Enums\ContactSubmissionStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['name', 'contact', 'topic', 'order_number', 'message', 'status'])]
class ContactSubmission extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ContactSubmissionStatus::class,
            'handled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<AdminUser, $this> */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'handled_by');
    }
}
