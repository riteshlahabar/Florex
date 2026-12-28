<?php

declare(strict_types=1);

namespace Florex\Delivery\Http\Requests;

use Florex\Delivery\Http\Requests\Concerns\AsksForProducts;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The selectable dates, for one product or for the caller's cart.
 */
class AvailableDatesRequest extends FormRequest
{
    use AsksForProducts;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return $this->productRules();
    }
}
