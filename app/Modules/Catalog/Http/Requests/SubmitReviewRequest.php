<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Writing a review.
 *
 * Note what is not accepted: `is_verified`, `status`, `order_id` or a user id.
 * Whether a review is verified is decided from the customer's delivered orders
 * inside the Action - a client-supplied flag would let anyone mark their own
 * review as a confirmed purchase.
 */
class SubmitReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            // The Action re-checks the range, because the rule is its own, not
            // this form's. Validating here gives the field-level message.
            'rating' => ['required', 'integer', 'between:1,5'],
            'body' => ['nullable', 'string', 'min:4', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rating.required' => 'Please choose a rating.',
            'rating.between' => 'A rating is between 1 and 5 stars.',
            'body.min' => 'Please write at least a few words.',
            'body.max' => 'Please keep your review under 2,000 characters.',
        ];
    }

    public function rating(): int
    {
        return (int) $this->validated('rating');
    }

    public function body(): ?string
    {
        $body = $this->validated('body');

        return is_string($body) && trim($body) !== '' ? trim($body) : null;
    }
}
