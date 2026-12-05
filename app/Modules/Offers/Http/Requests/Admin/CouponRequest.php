<?php

declare(strict_types=1);

namespace Florex\Offers\Http\Requests\Admin;

use App\Support\Dates;
use App\Support\Money;
use App\Support\Rules\IstDateTime;
use Florex\Offers\Enums\CouponType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * A coupon.
 *
 * The discount field means two things: a percentage for a percent coupon and
 * **rupees** for a fixed one, converted to integer paise here - nothing past
 * this request sees a rupee figure. A percentage over 100 is refused; the
 * discount Action caps at the subtotal anyway, but a "150% off" coupon is a
 * typo nobody should be able to save.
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
            'max_discount' => ['nullable', 'regex:'.self::RUPEES],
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
            'type.required' => 'Choose percent off or a fixed amount off.',
            'value.required' => 'Please enter the discount.',
            'value.regex' => 'The discount is a number, e.g. 10 or 150.50.',
            'min_order.regex' => 'The minimum order is an amount in rupees, e.g. 999.',
            'max_discount.regex' => 'The maximum discount is an amount in rupees, e.g. 300.',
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

        return [
            'code' => (string) $this->validated('code'),
            'description' => $this->validated('description'),
            'type' => $type,
            'value' => $type === CouponType::Percent ? (int) $value : Money::fromRupees($value)->paise,
            'min_order_paise' => $this->filled('min_order') ? Money::fromRupees((string) $this->validated('min_order')) : Money::zero(),
            // A cap only means something on a percentage.
            'max_discount_paise' => $type === CouponType::Percent && $this->filled('max_discount')
                ? Money::fromRupees((string) $this->validated('max_discount')) : null,
            'usage_limit' => $this->filled('usage_limit') ? (int) $this->validated('usage_limit') : null,
            'per_user_limit' => $this->filled('per_user_limit') ? (int) $this->validated('per_user_limit') : null,
            'starts_at' => $this->filled('starts_at') ? Dates::parseDateTime((string) $this->validated('starts_at')) : null,
            'ends_at' => $this->filled('ends_at') ? Dates::parseDateTime((string) $this->validated('ends_at')) : null,
            'is_active' => $this->boolean('is_active'),
        ];
    }
}
