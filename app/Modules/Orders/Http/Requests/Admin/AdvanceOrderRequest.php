<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Requests\Admin;

use Florex\Orders\Enums\OrderStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Moving an order through fulfilment: preparing, out for delivery, delivered.
 *
 * The target is validated against **fulfilment statuses only**, so this form
 * cannot be used to confirm, reject or cancel an order - those carry their own
 * rules, their own abilities and, for rejection, a refund. The Action checks the
 * same thing again, because a form is not an authority.
 */
class AdvanceOrderRequest extends FormRequest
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
            'to' => [
                'required',
                Rule::in(array_map(
                    fn (OrderStatus $status): string => $status->value,
                    OrderStatus::fulfilmentStatuses(),
                )),
            ],
            'note' => ['nullable', 'string', 'max:300'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'to.required' => 'Please choose what to mark the order as.',
            'to.in' => 'That is not a fulfilment step. Confirming, rejecting and cancelling have their own actions.',
        ];
    }

    /**
     * Typed at the boundary: the enum is the type, so a string that passed
     * validation cannot reach the Action as one.
     */
    public function targetStatus(): OrderStatus
    {
        return OrderStatus::from((string) $this->validated('to'));
    }

    public function note(): ?string
    {
        $note = $this->validated('note');

        return is_string($note) && trim($note) !== '' ? trim($note) : null;
    }
}
