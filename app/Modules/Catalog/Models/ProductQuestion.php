<?php

declare(strict_types=1);

namespace Florex\Catalog\Models;

use Florex\Admin\Models\AdminUser;
use Florex\Catalog\Enums\QuestionStatus;
use Florex\Customers\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Only what a customer sends is mass assignable. The answer, the status and who
 * decided are staff's, so ProductQuestionRepository writes them explicitly.
 */
#[Fillable(['product_id', 'user_id', 'body'])]
class ProductQuestion extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => QuestionStatus::class,
            'answered_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<AdminUser, $this> */
    public function answeredBy(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'answered_by');
    }
}
