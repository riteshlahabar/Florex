<?php

declare(strict_types=1);

namespace Florex\Offers\Imports;

use App\Support\Admin\Import\Flag;
use App\Support\Admin\Import\HasHeadingAliases;
use App\Support\Admin\Import\RowImporter;
use App\Support\Dates;
use App\Support\Money;
use App\Support\Rules\IstDateTime;
use Florex\Catalog\Actions\FindPickerCategoriesAction;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Repositories\Admin\ProductAdminRepository;
use Florex\Customers\Enums\CustomerType;
use Florex\Offers\Actions\SaveCouponAction;
use Florex\Offers\Enums\CouponScope;
use Florex\Offers\Enums\CouponType;
use Florex\Offers\Http\Livewire\Admin\CouponHeadings;
use Florex\Offers\Repositories\Admin\CouponAdminRepository;
use Illuminate\Validation\ValidationException;

/**
 * Coupons from a sheet, matched on code. "Value" is a percentage for a
 * Percent row and rupees for a Fixed row, exactly as the export writes it.
 * "Used" is read-only and ignored, and so is "Max discount (INR)" on a sheet
 * exported before the cap was removed (18-12-2026).
 */
final class CouponImporter implements HasHeadingAliases, RowImporter
{
    private const RUPEES = 'regex:/^\d+(\.\d{1,2})?$/';

    public function __construct(
        private readonly SaveCouponAction $save,
        private readonly CouponAdminRepository $coupons,
        private readonly ProductAdminRepository $products,
        private readonly FindPickerCategoriesAction $categories,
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
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'per_customer' => ['nullable', 'integer', 'min:1'],
            'starts' => ['nullable', new IstDateTime],
            'ends' => ['nullable', new IstDateTime],
            'status' => Flag::rule(),
            'applies_to' => ['nullable', 'in:all,category,manual'],
            'products_skus' => ['nullable', 'required_if:applies_to,manual', 'string'],
            'category_ids' => ['nullable', 'required_if:applies_to,category', 'regex:/^\d+(\s*,\s*\d+)*$/'],
            'customer_group' => ['nullable', 'in:Individual,Business,individual,business'],
            'combine_with_offer_prices' => Flag::rule(),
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
            'applies_to.in' => 'Applies to is all, category or manual.',
            'products_skus.required_if' => 'A coupon for chosen products needs their SKUs.',
            'category_ids.required_if' => 'A coupon for categories needs category ids.',
            'category_ids.regex' => 'Category ids are numbers separated by commas.',
            'customer_group.in' => 'Customer group is Individual or Business, or blank for all customers.',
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
            'usage_limit' => isset($row['usage_limit']) ? (int) $row['usage_limit'] : null,
            'per_user_limit' => isset($row['per_customer']) ? (int) $row['per_customer'] : null,
            'starts_at' => isset($row['starts']) ? Dates::parseDateTime($row['starts']) : null,
            'ends_at' => isset($row['ends']) ? Dates::parseDateTime($row['ends']) : null,
            ...$this->status($row['status'] ?? null),
            ...$this->eligibility($row),
        ]);
    }

    /**
     * Draft, Active or Inactive. A blank status makes a coupon usable, as it
     * always has, but does not publish a draft.
     *
     * @return array<string, bool>
     */
    private function status(?string $status): array
    {
        return match (true) {
            $status === null => ['is_active' => true],
            strtolower(trim($status)) === 'draft' => ['is_active' => true, 'is_draft' => true],
            default => ['is_active' => (bool) Flag::parse($status), 'is_draft' => false],
        };
    }

    /**
     * What it covers and who may use it - only the columns the sheet has, so a
     * sheet from before 28-12-2026 never opens up a limited coupon.
     *
     * @param  array<string, string|null>  $row
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function eligibility(array $row): array
    {
        $attributes = [];

        if (array_key_exists('applies_to', $row)) {
            $scope = CouponScope::tryFrom((string) $row['applies_to']) ?? CouponScope::All;
            $attributes['applies_to'] = $scope;
            $attributes['scope_config'] = $scope->config(
                $scope === CouponScope::Manual ? $this->productIds($row) : [],
                $scope === CouponScope::Category ? $this->categoryIds($row) : [],
            );
        }

        if (array_key_exists('customer_group', $row)) {
            $attributes['customer_type'] = CustomerType::tryFrom(strtolower((string) $row['customer_group']));
        }

        if (($row['combine_with_offer_prices'] ?? null) !== null) {
            $attributes['combines_with_offers'] = Flag::parse($row['combine_with_offer_prices']);
        }

        return $attributes;
    }

    /**
     * @param  array<string, string|null>  $row
     * @return array<int, int>
     *
     * @throws ValidationException naming a SKU no product has
     */
    private function productIds(array $row): array
    {
        $skus = $this->list(strtoupper((string) ($row['products_skus'] ?? '')));
        $bySku = array_change_key_case($this->products->idsBySku($skus), CASE_UPPER);
        $missing = array_diff($skus, array_map('strval', array_keys($bySku)));

        if ($skus === [] || $missing !== []) {
            throw ValidationException::withMessages(['file' => $skus === []
                ? "Coupon {$row['code']}: list the SKUs of its products."
                : "Coupon {$row['code']}: no product has the SKU ".implode(', ', $missing).'.']);
        }

        return array_values($bySku);
    }

    /**
     * @param  array<string, string|null>  $row
     * @return array<int, int>
     *
     * @throws ValidationException naming an id no category has
     */
    private function categoryIds(array $row): array
    {
        $ids = array_map('intval', $this->list((string) ($row['category_ids'] ?? '')));
        $known = array_map(fn (Category $category): int => $category->id, $this->categories->handle($ids));

        if ($known === [] || array_diff($ids, $known) !== []) {
            throw ValidationException::withMessages([
                'file' => "Coupon {$row['code']}: no category has the id ".implode(', ', array_diff($ids, $known) ?: ['given']).'.',
            ]);
        }

        return $known;
    }

    /**
     * @return array<int, string>
     */
    private function list(string $cell): array
    {
        return array_values(array_unique(array_filter(array_map('trim', explode(',', $cell)), filled(...))));
    }
}
