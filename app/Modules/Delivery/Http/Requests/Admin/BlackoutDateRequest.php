<?php

declare(strict_types=1);

namespace Florex\Delivery\Http\Requests\Admin;

use App\Support\Dates;
use App\Support\Rules\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

final class BlackoutDateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'date' => ['required', 'string', new IstDate],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date.required' => 'Choose the date FLOREX will not deliver.',
            'reason.max' => 'Keep the reason under 255 characters.',
        ];
    }

    public function blackoutDate(): CarbonImmutable
    {
        return Dates::parseDate((string) $this->validated('date'));
    }

    public function reason(): ?string
    {
        $reason = trim((string) $this->validated('reason'));

        return $reason === '' ? null : $reason;
    }
}
