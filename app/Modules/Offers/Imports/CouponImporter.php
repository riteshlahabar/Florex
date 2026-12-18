<?php

declare(strict_types=1);

namespace Florex\Offers\Imports;

use App\Support\Admin\Import\Flag;
use App\Support\Admin\Import\HasHeadingAliases;
use App\Support\Admin\Import\RowImporter;
use App\Support\Dates;
use App\Support\Money;
use App\Support\Rules\IstDateTime;
use Florex\Offers\Actions\SaveCouponAction;
use Florex\Offers\Enums\CouponType;
use Florex\Offers\Http\Livewire\Admin\CouponHeadings;
use Florex\Offers\Repositories\Admin\CouponAdminRepository;
use Illuminate\Validation\ValidationException;

/**
 * Coupons from a sheet, matched on code. "Value" is a percentage for a
 * Percent row and rupees for a Fixed row, exactly as the export writes it.
 * "Used" is read-only and ignored.
 */
final class CouponImporter implements HasHeadingAliases, RowImporter
{
    private const RUPEES = 'regex:/^\d+(\.\d{1,2})?$/';

    public function __construct(
        private readonly SaveCouponAction $save,
        private readonly CouponAdminRepository $coupons,
    ) {}

    public function headings(): array
    {
        return CouponHeadings::ALL;
    }

    public function headingAliases(): array
    {
        return ['value_percent_or_inr' => 'value'];
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'min:3', 'max:32', 'regex:/^[A-Za-z0-9_-]+$/'],
            'description' => ['nullable', 'string', 'max:255'],
            'type' => ['required', 'in:Percent,Fixed,percent,fixed'],
            'value' => ['required', self::RUPEES],
            'min_order_inr' => ['nullable', self::RUPEES],
            'max_discount_inr' => ['nullable', self::RUPEES],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'per_customer' => ['nullable', 'integer', 'min:1'],
            'starts' => ['nullable', new IstDateTime],
            'ends' => ['nullable', new IstDateTime],
            'status' => Flag::rule(),
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Every row needs a code.',
            'code.regex' => 'Codes are letters, numbers, hyphens and underscores.',
            'type.in' => 'Type is Percent or Fixed.',
            'value.regex' => 'Value is a number, e.g. 10 or 150.50.',
            'min_order_inr.regex' => 'Min order is an amount in rupees.',
            'max_discount_inr.regex' => 'Max discount is an amount in rupees.',
        ];
    }

    public function save(array $row): void
    {
        $type = CouponType::from(strtolower((string) $row['type']));
        $value = (string) $row['value'];

        if ($type === CouponType::Percent && (! ctype_digit($value) || (int) $value < 1 || (int) $value > 100)) {
            throw ValidationException::withMessages([
                'file' => "Coupon {$row['code']}: a percentage is a whole number from 1 to 100.",
            ]);
        }

        $this->save->handle($this->coupons->findByCode((string) $row['code']), [
            'code' => $row['code'],
            'description' => $row['description'] ?? null,
            'type' => $type,
            'value' => $type === CouponType::Percent ? (int) $value : Money::fromRupees($value)->paise,
            'min_order_paise' => isset($row['min_order_inr']) ? Money::fromRupees($row['min_order_inr']) : Money::zero(),
            'max_discount_paise' => $type === CouponType::Percent && isset($row['max_discount_inr'])
                ? Money::fromRupees($row['max_discount_inr']) : null,
            'usage_limit' => isset($row['usage_limit']) ? (int) $row['usage_limit'] : null,
            'per_user_limit' => isset($row['per_customer']) ? (int) $row['per_customer'] : null,
            'starts_at' => isset($row['starts']) ? Dates::parseDateTime($row['starts']) : null,
            'ends_at' => isset($row['ends']) ? Dates::parseDateTime($row['ends']) : null,
            'is_active' => isset($row['status']) ? Flag::parse($row['status']) : true,
        ]);
    }
}
