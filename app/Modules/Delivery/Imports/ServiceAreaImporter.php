<?php

declare(strict_types=1);

namespace Florex\Delivery\Imports;

use App\Support\Admin\Import\Flag;
use App\Support\Admin\Import\RowImporter;
use App\Support\Money;
use Florex\Delivery\Actions\SaveServiceAreaAction;
use Florex\Delivery\Enums\ServiceAreaType;
use Florex\Delivery\Http\Livewire\Admin\ServiceAreasTable;
use Florex\Delivery\Repositories\Admin\ServiceAreaAdminRepository;
use Florex\Delivery\Repositories\IndiaPincodeRepository;
use Florex\Delivery\Rules\KnownServicePlace;

/**
 * Service areas from a sheet, in the export's own columns, matched on type,
 * state and city. Type is the label the export writes: City, State or
 * All over India.
 */
final class ServiceAreaImporter implements RowImporter
{
    public function __construct(
        private readonly SaveServiceAreaAction $save,
        private readonly ServiceAreaAdminRepository $areas,
        private readonly IndiaPincodeRepository $directory,
    ) {}

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return ServiceAreasTable::HEADINGS;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $labels = array_map(fn (ServiceAreaType $type): string => $type->label(), ServiceAreaType::cases());

        return [
            'type' => ['bail', 'required', 'in:'.implode(',', $labels), new KnownServicePlace($this->directory)],
            'state' => ['nullable', 'string', 'max:80'],
            'city' => ['nullable', 'string', 'max:80'],
            'delivery_charge_inr' => ['nullable', 'regex:/^\d{1,6}(\.\d{1,2})?$/'],
            'status' => Flag::rule(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Every row needs a type: City, State or All over India.',
            'type.in' => 'Type must be City, State or All over India.',
            'delivery_charge_inr.regex' => 'The charge is in rupees, e.g. 49 or 49.50. Leave it empty for the default.',
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     */
    public function save(array $row): void
    {
        $type = collect(ServiceAreaType::cases())->first(fn (ServiceAreaType $t): bool => $t->label() === $row['type']);
        $state = $type === ServiceAreaType::Country ? null : trim((string) ($row['state'] ?? ''));
        $district = $type === ServiceAreaType::City ? trim((string) ($row['city'] ?? '')) : null;

        $charge = $row['delivery_charge_inr'] ?? null;
        $attributes = [
            'type' => $type,
            'state' => $state,
            'district' => $district,
            'delivery_charge_paise' => ($charge === null || $charge === '') ? null : Money::fromRupees((string) $charge)->paise,
        ];

        if (($row['status'] ?? null) !== null) {
            $attributes['is_active'] = Flag::parse($row['status']);
        }

        $this->save->handle($this->areas->find($type, $state, $district), $attributes);
    }
}
