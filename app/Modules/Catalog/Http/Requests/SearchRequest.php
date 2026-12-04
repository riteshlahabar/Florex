<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Requests;

/**
 * Search is the shop query with the term required - one filter set, one Action,
 * three screens. Everything else (sort, colours, price range) still applies, so
 * a customer can narrow a search exactly as they narrow the shop.
 */
class SearchRequest extends ProductIndexRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'q.required' => 'Please enter something to search for.',
            'q.min' => 'Please enter at least 2 characters.',
        ];
    }
}
