<?php

declare(strict_types=1);

namespace Florex\Content\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The public contact form.
 *
 * `contact` is one reply-to field - a phone number or an email - because that
 * is what the table holds and what the form asks for.
 *
 * The topic is deliberately NOT validated against a list here. The offered
 * topics are an admin-editable setting, so the Action owns that check and
 * answers INVALID_CONTACT_TOPIC; duplicating the list in a form rule would
 * give two sources of truth for the same content.
 */
class SubmitContactRequest extends FormRequest
{
    /**
     * Public: a customer must be able to ask a question before signing in.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'contact' => ['required', 'string', 'min:6', 'max:120'],
            'topic' => ['required', 'string', 'max:80'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            'order_number' => ['nullable', 'string', 'max:20'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Please enter your name.',
            'contact.required' => 'Please leave a phone number or email so we can reply.',
            'contact.min' => 'Please enter a valid phone number or email.',
            'topic.required' => 'Please choose what this is about.',
            'message.required' => 'Please tell us how we can help.',
            'message.min' => 'Please give us a little more detail.',
            'message.max' => 'Please keep your message under 2,000 characters.',
            'order_number.max' => 'That does not look like a FLOREX order number.',
        ];
    }
}
