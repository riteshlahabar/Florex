<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Requests;

use Florex\Orders\Enums\OrderListStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * GET /orders query: `status` (active | past), `q` (part of an order number)
 * and `per_page`. Both filters are optional; without them the list is every
 * order the caller has.
 *
 * `per_page` is clamped rather than validated, as it always was, so an app
 * asking for too many gets the maximum instead of an error.
 */
class ListOrdersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', 'string', Rule::enum(OrderListStatus::class)],
            'q' => ['nullable', 'string', 'max:30'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.string' => 'Status must be active or past.',
            'status.enum' => 'Status must be active or past.',
            'q.string' => 'Search by order number, e.g. FX10015.',
            'q.max' => 'An order number is at most 30 characters.',
        ];
    }

    public function status(): ?OrderListStatus
    {
        $status = $this->validated('status');

        return is_string($status) ? OrderListStatus::from($status) : null;
    }

    public function search(): ?string
    {
        $term = $this->validated('q');

        return is_string($term) && trim($term) !== '' ? trim($term) : null;
    }

    public function perPage(): int
    {
        return min(
            (int) config('api.pagination.max_per_page', 60),
            max(1, $this->integer('per_page', 10)),
        );
    }
}
