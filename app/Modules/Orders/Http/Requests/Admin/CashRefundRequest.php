<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Requests\Admin;

use App\Support\Dates;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

/**
 * An admin recording cash handed back on a COD order. The amount is typed in
 * rupees and read as exact paise; the date comes from a date input (Y-m-d)
 * and is read as an IST calendar day.
 */
class CashRefundRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'refund_amount' => ['required', 'regex:/^\d{1,7}(\.\d{1,2})?$/'],
            'refunded_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'refund_note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'refund_amount.required' => 'Enter the amount handed back, in rupees.',
            'refund_amount.regex' => 'Enter rupees, e.g. 845 or 845.50.',
            'refunded_on.required' => 'Enter the date the cash was returned.',
            'refunded_on.date_format' => 'Pick the date the cash was returned.',
            'refunded_on.before_or_equal' => 'The refund date cannot be in the future.',
            'refund_note.max' => 'Keep the note under 255 characters.',
        ];
    }

    public function amount(): Money
    {
        return Money::fromRupees((string) $this->validated('refund_amount'));
    }

    public function refundedOn(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', (string) $this->validated('refunded_on'), Dates::TIMEZONE);
    }

    public function note(): ?string
    {
        $note = $this->validated('refund_note');

        return $note === null || $note === '' ? null : (string) $note;
    }
}
