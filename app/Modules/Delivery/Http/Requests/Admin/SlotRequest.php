<?php

declare(strict_types=1);

namespace Florex\Delivery\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A delivery slot - rule 4's configuration.
 *
 * `slotAttributes()` intersects rather than spreading, so an absent checkbox
 * means unchanged rather than false. The accessor is NOT named `attributes()`:
 * that is Laravel's hook for custom validation attribute names.
 */
class SlotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            // The label is what the customer reads at checkout, so it is copy,
            // not a derived string - "9 AM - 12 noon" rather than "09:00".
            'label' => ['required', 'string', 'min:2', 'max:60'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            // Zero is allowed and meaningful: it closes a slot to new bookings
            // without hiding it from orders already in it.
            'capacity' => ['required', 'integer', 'min:0', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'label.required' => 'Please give the slot a label - customers read this.',
            'start_time.required' => 'Please enter a start time.',
            'start_time.date_format' => 'Please enter the time as HH:MM, e.g. 09:00.',
            'end_time.date_format' => 'Please enter the time as HH:MM, e.g. 12:00.',
            'end_time.after' => 'The slot must end after it starts.',
            'capacity.required' => 'Please set how many orders this slot can take.',
            'capacity.min' => 'Capacity cannot be negative. Use 0 to stop new bookings.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function slotAttributes(): array
    {
        /** @var array<string, mixed> $validated */
        $validated = $this->validated();

        $attributes = [
            'label' => trim((string) $validated['label']),
            'start_time' => (string) $validated['start_time'],
            'end_time' => (string) $validated['end_time'],
            // Cast at the boundary: a browser sends "8", the `integer` rule
            // accepts it without converting, and an int column that silently
            // receives a string is how arithmetic on it concatenates instead
            // of adding.
            'capacity' => $this->capacity(),
        ];

        if (array_key_exists('sort_order', $validated)) {
            $attributes['sort_order'] = $this->sortOrder();
        }

        if ($this->has('is_active')) {
            $attributes['is_active'] = $this->boolean('is_active');
        }

        return $attributes;
    }

    /**
     * Zero is meaningful: it stops new bookings without touching the orders
     * already in the slot.
     */
    public function capacity(): int
    {
        return (int) $this->validated('capacity');
    }

    public function sortOrder(): int
    {
        $order = $this->validated('sort_order');

        return is_numeric($order) ? (int) $order : 0;
    }
}
