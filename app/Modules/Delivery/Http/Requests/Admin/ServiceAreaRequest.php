<?php

declare(strict_types=1);

namespace Florex\Delivery\Http\Requests\Admin;

use Florex\Delivery\Enums\ServiceAreaType;
use Florex\Delivery\Models\ServiceArea;
use Florex\Delivery\Repositories\Admin\ServiceAreaAdminRepository;
use Florex\Delivery\Repositories\IndiaPincodeRepository;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * A service area: a city, a state, or all of India, with an optional charge.
 *
 * On edit only the charge changes - moving an area to another place is adding
 * a new one. The city and state must be ones India Post knows, or no PIN could
 * ever fall inside the area.
 */
class ServiceAreaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    protected function prepareForValidation(): void
    {
        // The city picker sends "State|District" so one select carries both.
        $city = (string) $this->input('city', '');

        if (str_contains($city, '|')) {
            [$state, $district] = explode('|', $city, 2);
            $this->merge(['city_state' => $state, 'city_district' => $district]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $creating = ! $this->route('area') instanceof ServiceArea;
        $type = $this->input('type');

        return [
            'type' => $creating ? ['required', Rule::enum(ServiceAreaType::class)] : ['prohibited'],
            'state' => $creating && $type === ServiceAreaType::State->value ? ['required', 'string', 'max:80'] : ['nullable'],
            'city' => $creating && $type === ServiceAreaType::City->value ? ['required', 'string', 'max:170'] : ['nullable'],
            // Null is meaningful: it falls back to the default delivery charge.
            'delivery_charge_paise' => ['nullable', 'integer', 'min:0', 'max:10000000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Choose city, state or all over India.',
            'state.required' => 'Choose a state.',
            'city.required' => 'Choose a city.',
            'delivery_charge_paise.integer' => 'The charge is a whole number of paise, e.g. 5000 for Rs 50.',
            'delivery_charge_paise.min' => 'A delivery charge cannot be negative.',
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty() || $this->route('area') instanceof ServiceArea) {
                return;
            }

            [$type, $state, $district] = $this->place();
            $directory = app(IndiaPincodeRepository::class);

            if ($type === ServiceAreaType::City && ! $directory->hasDistrict((string) $state, (string) $district)) {
                $validator->errors()->add('city', 'Choose a city from the list.');
            } elseif ($type === ServiceAreaType::State && ! $directory->hasState((string) $state)) {
                $validator->errors()->add('state', 'Choose a state from the list.');
            } elseif (app(ServiceAreaAdminRepository::class)->find($type, $state, $district) !== null) {
                $validator->errors()->add($type === ServiceAreaType::Country ? 'type' : ($type === ServiceAreaType::City ? 'city' : 'state'),
                    'That area is already on the list.');
            }
        }];
    }

    /**
     * @return array<string, mixed>
     */
    public function areaAttributes(): array
    {
        $charge = $this->validated('delivery_charge_paise');
        $attributes = ['delivery_charge_paise' => ($charge === null || $charge === '') ? null : (int) $charge];

        if (! $this->route('area') instanceof ServiceArea) {
            [$type, $state, $district] = $this->place();
            $attributes += ['type' => $type, 'state' => $state, 'district' => $district, 'is_active' => true];
        }

        return $attributes;
    }

    /**
     * @return array{0: ServiceAreaType, 1: string|null, 2: string|null}
     */
    private function place(): array
    {
        $type = ServiceAreaType::from((string) $this->input('type'));

        return match ($type) {
            ServiceAreaType::City => [$type, $this->input('city_state'), $this->input('city_district')],
            ServiceAreaType::State => [$type, (string) $this->input('state'), null],
            ServiceAreaType::Country => [$type, null, null],
        };
    }
}
