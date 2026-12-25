<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Requests\Admin;

use Florex\Admin\Enums\AdminAbility;
use Florex\Catalog\Actions\AdjustVariantStockAction;
use Florex\Catalog\Enums\StockAdjustment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Staff adding stock to a variant or taking some out. Whether that much can be
 * taken out is decided by the Action, on the locked count.
 */
class AdjustStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can(AdminAbility::ManageStock) ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'adjustment' => ['required', Rule::enum(StockAdjustment::class)],
            'quantity' => ['required', 'integer', 'min:1', 'max:'.AdjustVariantStockAction::MAX_STOCK],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'adjustment.required' => 'Choose what happened to the stock.',
            'adjustment.enum' => 'Choose what happened from the list.',
            'quantity.required' => 'Enter how many units.',
            'quantity.integer' => 'The quantity is a whole number of units, e.g. 40.',
            'quantity.min' => 'Enter at least 1 unit.',
            'quantity.max' => 'The quantity can be up to '.AdjustVariantStockAction::MAX_STOCK.'.',
            'reason.required' => 'Give a reason for the change.',
            'reason.min' => 'Give a usable reason for the change.',
            'reason.max' => 'Keep the reason under 255 characters.',
            'remarks.max' => 'Keep the remarks under 500 characters.',
        ];
    }

    public function adjustment(): StockAdjustment
    {
        return StockAdjustment::from((string) $this->validated('adjustment'));
    }

    public function quantity(): int
    {
        return (int) $this->validated('quantity');
    }

    public function reason(): string
    {
        return trim((string) $this->validated('reason'));
    }

    public function remarks(): ?string
    {
        $remarks = trim((string) $this->validated('remarks'));

        return $remarks === '' ? null : $remarks;
    }
}
