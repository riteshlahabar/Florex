<?php

declare(strict_types=1);

namespace Florex\Offers\Http\Requests\Admin;

use App\Support\Dates;
use App\Support\Money;
use App\Support\Rules\IstDateTime;
use Florex\Customers\Enums\CustomerType;
use Florex\Offers\Enums\CouponScope;
use Florex\Offers\Enums\CouponType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * A coupon.
 *
 * The discount field means two things: a percentage for a percent coupon and
 * **rupees** for a fixed one, converted to integer paise here - nothing past
 * this request sees a rupee figure. A percentage outside 1-100 and a fixed
 * amount of zero are refused; the discount Action caps at the subtotal anyway,
 * but a "150% off" coupon is a typo nobody should be able to save. There is no
 * maximum-discount cap (removed at the owner's request, 18-12-2026).
 */
class CouponRequest extends FormRequest
{
    private const RUPEES = '/^\d+(\.\d{1,2})?$/';

    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['code' => mb_strtoupper(trim((string) $this->input('code', '')))]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'min:3', 'max:32', 'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('coupons', 'code')->ignore($this->route('coupon'))],
            'description' => ['nullable', 'string', 'max:255'],
            'type' => ['required', Rule::enum(CouponType::class)],
            'value' => ['required', 'regex:'.self::RUPEES],
            'min_order' => ['nullable', 'regex:'.self::RUPEES],
            'applies_to' => ['nullable', Rule::enum(CouponScope::class)],
            'product_ids' => ['nullable', 'required_if:applies_to,manual', 'array', 'max:200'],
            'product_ids.*' => ['integer', 'distinct', 'exists:products,id'],
            'category_ids' => ['nullable', 'required_if:applies_to,category', 'array', 'max:200'],
            'category_ids.*' => ['integer', 'distinct', 'exists:categories,id'],
            'customer_type' => ['nullable', Rule::enum(CustomerType::class)],
            'combines_with_offers' => ['nullable', 'boolean'],
            'is_draft' => ['nullable', 'boolean'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'per_user_limit' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', new IstDateTime],
            'ends_at' => ['nullable', new IstDateTime],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Please enter the code customers will type.',
            'code.regex' => 'Codes are letters, numbers, hyphens and underscores, e.g. DIWALI10.',
            'code.unique' => 'Another coupon already uses that code.',
            'type.required' => 'Choose a percent discount or a fixed amount discount.',
            'value.required' => 'Please enter the discount.',
            'value.regex' => 'The discount is a number, e.g. 10 or 150.50.',
            'min_order.regex' => 'The minimum order is an amount in rupees, e.g. 999.',
            'applies_to.enum' => 'Choose what the discount applies to.',
            'product_ids.required_if' => 'Choose at least one product.',
            'product_ids.max' => 'Choose at most 200 products.',
            'product_ids.*' => 'One of those products no longer exists.',
            'category_ids.required_if' => 'Choose at least one category.',
            'category_ids.max' => 'Choose at most 200 categories.',
            'category_ids.*' => 'One of those categories no longer exists.',
            'customer_type.enum' => 'Choose a customer group from the list.',
            'usage_limit.integer' => 'The usage limit is a whole number.',
            'per_user_limit.integer' => 'The per-customer limit is a whole number.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if ($this->input('type') === CouponType::Percent->value
                && ((float) $this->input('value') <= 0 || (float) $this->input('value') > 100 || str_contains((string) $this->input('value'), '.'))) {
                $validator->errors()->add('value', 'A percentage is a whole number from 1 to 100.');
            }

            if ($this->input('type') === CouponType::Fixed->value && Money::fromRupees((string) $this->input('value'))->paise <= 0) {
                $validator->errors()->add('value', 'A fixed amount discount must be more than ₹0, e.g. 150.');
            }

            $starts = $this->filled('starts_at') ? Dates::parseDateTime((string) $this->input('starts_at')) : null;
            $ends = $this->filled('ends_at') ? Dates::parseDateTime((string) $this->input('ends_at')) : null;

            if ($starts !== null && $ends !== null && $ends->lessThanOrEqualTo($starts)) {
                $validator->errors()->add('ends_at', 'The coupon has to end after it starts.');
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function couponAttributes(): array
    {
        $type = CouponType::from((string) $this->validated('type'));
        $value = (string) $this->validated('value');
        $scope = CouponScope::tryFrom((string) $this->validated('applies_to')) ?? CouponScope::All;

        return [
            'applies_to' => $scope,
            'scope_config' => $scope->config(
                (array) ($this->validated('product_ids') ?? []),
                (array) ($this->validated('category_ids') ?? []),
            ),
            'customer_type' => $this->filled('customer_type') ? CustomerType::from((string) $this->validated('customer_type')) : null,
            'combines_with_offers' => $this->boolean('combines_with_offers', true),
            'is_draft' => $this->boolean('is_draft'),
            'code' => (string) $this->validated('code'),
            'description' => $this->validated('description'),
            'type' => $type,
            'value' => $type === CouponType::Percent ? (int) $value : Money::fromRupees($value)->paise,
            'min_order_paise' => $this->filled('min_order') ? Money::fromRupees((string) $this->validated('min_order')) : Money::zero(),
            'usage_limit' => $this->filled('usage_limit') ? (int) $this->validated('usage_limit') : null,
            'per_user_limit' => $this->filled('per_user_limit') ? (int) $this->validated('per_user_limit') : null,
            'starts_at' => $this->filled('starts_at') ? Dates::parseDateTime((string) $this->validated('starts_at')) : null,
            'ends_at' => $this->filled('ends_at') ? Dates::parseDateTime((string) $this->validated('ends_at')) : null,
            'is_active' => $this->boolean('is_active'),
        ];
    }
}
