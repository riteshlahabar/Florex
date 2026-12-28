<?php

declare(strict_types=1);

namespace Florex\Catalog\Repositories;

use Florex\Catalog\Enums\QuestionStatus;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductQuestion;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * The public reads return approved questions only; the status filter lives here
 * so that no caller can show a waiting or turned-down one.
 */
class ProductQuestionRepository
{
    /**
     * @return LengthAwarePaginator<int, ProductQuestion>
     */
    public function approvedFor(Product $product, int $perPage, string $pageName): LengthAwarePaginator
    {
        return ProductQuestion::query()
            ->where('product_id', $product->id)
            ->where('status', QuestionStatus::Approved)
            ->with('user:id,name')
            ->latest('approved_at')
            ->latest('id')
            ->paginate($perPage, ['*'], $pageName);
    }

    public function findApproved(int $productId, int $questionId): ?ProductQuestion
    {
        return ProductQuestion::query()
            ->where('product_id', $productId)
            ->where('status', QuestionStatus::Approved)
            ->find($questionId);
    }

    public function create(int $productId, int $userId, string $body): ProductQuestion
    {
        return ProductQuestion::query()->create([
            'product_id' => $productId,
            'user_id' => $userId,
            'body' => $body,
        ])->refresh();
    }

    /**
     * Writes the staff columns, which are not mass assignable. Only ever pass
     * an array the Action built, never request data.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function applyDecision(ProductQuestion $question, array $attributes): ProductQuestion
    {
        $question->forceFill($attributes)->save();

        return $question;
    }

    public function pendingCount(): int
    {
        return ProductQuestion::query()->where('status', QuestionStatus::Pending)->count();
    }

    public function deleteUnpublishedBy(int $userId): void
    {
        ProductQuestion::query()->where('user_id', $userId)->where('status', '!=', QuestionStatus::Approved)->delete();
    }
}
