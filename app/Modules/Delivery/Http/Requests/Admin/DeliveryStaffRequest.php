<?php

declare(strict_types=1);

namespace Florex\Delivery\Http\Requests\Admin;

use Florex\Customers\Support\MobileNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A delivery person: the add form and the edit page. Active is not a field; a
 * new person is active and the list's switch owns it after that.
 */
class DeliveryStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('phone'))) {
            $this->merge(['phone' => MobileNumber::normalise($this->input('phone'))]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'employee_code' => [
                'required', 'string', 'max:30',
                Rule::unique('delivery_staff', 'employee_code')->ignore($this->route('staff')),
            ],
            'phone' => ['required', 'string', 'regex:'.MobileNumber::PATTERN],
            'vehicle_details' => ['nullable', 'string', 'max:120'],
            'assigned_area' => ['nullable', 'string', 'max:120'],
            'is_available' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Please enter the name.',
            'name.min' => 'Please enter the full name.',
            'name.max' => 'Keep the name under 120 characters.',
            'employee_code.required' => 'Please enter the employee ID.',
            'employee_code.max' => 'Keep the employee ID under 30 characters.',
            'employee_code.unique' => 'Another person already has that employee ID.',
            'phone.required' => 'Please enter the mobile number.',
            'phone.regex' => 'Please enter a valid 10-digit mobile number.',
            'vehicle_details.max' => 'Keep the vehicle details under 120 characters.',
            'assigned_area.max' => 'Keep the assigned area under 120 characters.',
            'is_available.required' => 'Please choose whether they are available.',
            'is_available.boolean' => 'Please choose whether they are available.',
        ];
    }

    /**
     * @return array{employee_code: string, name: string, phone: string, vehicle_details: string|null, assigned_area: string|null, is_available: bool}
     */
    public function staffAttributes(): array
    {
        return [
            'employee_code' => trim((string) $this->validated('employee_code')),
            'name' => trim((string) $this->validated('name')),
            'phone' => (string) $this->validated('phone'),
            'vehicle_details' => $this->textOrNull('vehicle_details'),
            'assigned_area' => $this->textOrNull('assigned_area'),
            'is_available' => $this->boolean('is_available'),
        ];
    }

    private function textOrNull(string $field): ?string
    {
        $text = trim((string) $this->validated($field));

        return $text === '' ? null : $text;
    }
}
