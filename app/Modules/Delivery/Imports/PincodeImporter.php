<?php

declare(strict_types=1);

namespace Florex\Delivery\Imports;

use App\Support\Admin\Import\Flag;
use App\Support\Admin\Import\RowImporter;
use App\Support\Money;
use Florex\Delivery\Actions\SavePincodeAction;
use Florex\Delivery\Http\Livewire\Admin\PincodesTable;
use Florex\Delivery\Repositories\Admin\PincodeAdminRepository;

/**
 * PIN codes from a sheet, matched on the PIN. The charge is in rupees, as the
 * export writes it; an empty cell means "use the default charge from
 * settings", exactly as on the form.
 */
final class PincodeImporter implements RowImporter
{
    public function __construct(
        private readonly SavePincodeAction $save,
        private readonly PincodeAdminRepository $pincodes,
    ) {}

    public function headings(): array
    {
        return PincodesTable::HEADINGS;
    }

    public function rules(): array
    {
        return [
            'pin_code' => ['required', 'regex:/^[1-9][0-9]{5}$/', 'distinct'],
            'area' => ['required', 'string', 'min:2', 'max:120'],
            'delivery_charge_inr' => ['nullable', 'regex:/^\d{1,6}(\.\d{1,2})?$/'],
            'status' => Flag::rule(),
        ];
    }

    public function messages(): array
    {
        return [
            'pin_code.required' => 'Every row needs a PIN code.',
            'pin_code.regex' => 'A PIN code is 6 digits and does not start with 0.',
            'pin_code.distinct' => 'This PIN code appears twice in the file.',
            'area.required' => 'Every row needs an area name.',
            'delivery_charge_inr.regex' => 'The charge is in rupees, e.g. 49 or 49.50. Leave it empty for the default.',
        ];
    }

    public function save(array $row): void
    {
        $pin = (string) $row['pin_code'];
        $charge = $row['delivery_charge_inr'] ?? null;

        $attributes = [
            'pincode' => $pin,
            'area_name' => trim((string) $row['area']),
            'delivery_charge_paise' => ($charge === null || $charge === '') ? null : Money::fromRupees((string) $charge)->paise,
        ];

        if (($row['status'] ?? null) !== null) {
            $attributes['is_active'] = Flag::parse($row['status']);
        }

        $this->save->handle($this->pincodes->findByPincode($pin), $attributes);
    }
}
