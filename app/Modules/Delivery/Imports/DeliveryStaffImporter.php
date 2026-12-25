<?php

declare(strict_types=1);

namespace Florex\Delivery\Imports;

use App\Support\Admin\Import\Flag;
use App\Support\Admin\Import\RowImporter;
use Closure;
use Florex\Customers\Support\MobileNumber;
use Florex\Delivery\Actions\SaveDeliveryStaffAction;
use Florex\Delivery\Http\Livewire\Admin\DeliveryStaffTable;
use Florex\Delivery\Repositories\Admin\DeliveryStaffAdminRepository;

/**
 * Delivery staff from a sheet, matched on the employee ID.
 */
final class DeliveryStaffImporter implements RowImporter
{
    public function __construct(
        private readonly SaveDeliveryStaffAction $save,
        private readonly DeliveryStaffAdminRepository $staff,
    ) {}

    public function headings(): array
    {
        return DeliveryStaffTable::HEADINGS;
    }

    public function rules(): array
    {
        return [
            'employee_id' => ['required', 'string', 'max:30'],
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'mobile' => ['required', 'string', function (string $attribute, mixed $value, Closure $fail): void {
                if (preg_match(MobileNumber::PATTERN, MobileNumber::normalise((string) $value)) !== 1) {
                    $fail('Write the mobile number as 10 digits.');
                }
            }],
            'vehicle_details' => ['nullable', 'string', 'max:120'],
            'assigned_area' => ['nullable', 'string', 'max:120'],
            'available' => Flag::rule(),
            'status' => Flag::rule(),
        ];
    }

    public function messages(): array
    {
        return [
            'employee_id.required' => 'Every row needs an employee ID.',
            'employee_id.max' => 'Keep the employee ID under 30 characters.',
            'name.required' => 'Every row needs a name.',
            'mobile.required' => 'Every row needs a mobile number.',
        ];
    }

    public function save(array $row): void
    {
        $code = trim((string) $row['employee_id']);

        $attributes = [
            'employee_code' => $code,
            'name' => trim((string) $row['name']),
            'phone' => MobileNumber::normalise((string) $row['mobile']),
            'vehicle_details' => $row['vehicle_details'] ?? null,
            'assigned_area' => $row['assigned_area'] ?? null,
        ];

        // An empty cell leaves the person as they are; a new one gets the default.
        foreach (['available' => 'is_available', 'status' => 'is_active'] as $cell => $column) {
            if (($row[$cell] ?? null) !== null) {
                $attributes[$column] = Flag::parse($row[$cell]);
            }
        }

        $this->save->handle($this->staff->findByCode($code), $attributes);
    }
}
