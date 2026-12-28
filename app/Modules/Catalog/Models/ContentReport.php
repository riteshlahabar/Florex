<?php

declare(strict_types=1);

namespace Florex\Catalog\Models;

use Florex\Admin\Models\AdminUser;
use Florex\Catalog\Enums\ReportReason;
use Florex\Catalog\Enums\ReportStatus;
use Florex\Catalog\Enums\ReportTarget;
use Florex\Customers\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * `status`, `handled_by` and `handled_at` are staff's, so they are not mass
 * assignable; ContentReportRepository writes them explicitly.
 */
#[Fillable(['target', 'review_id', 'question_id', 'user_id', 'reason', 'note', 'reported_text'])]
class ContentReport extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'target' => ReportTarget::class,
            'reason' => ReportReason::class,
            'status' => ReportStatus::class,
            'handled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Review, $this> */
    public function review(): BelongsTo
    {
        return $this->belongsTo(Review::class);
    }

    /** @return BelongsTo<ProductQuestion, $this> */
    public function question(): BelongsTo
    {
        return $this->belongsTo(ProductQuestion::class, 'question_id');
    }

    /**
     * The customer who reported it.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<AdminUser, $this> */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'handled_by');
    }

    /**
     * The product it was written on, from whichever of the two it is about.
     */
    public function product(): ?Product
    {
        return $this->review?->product ?? $this->question?->product;
    }
}
