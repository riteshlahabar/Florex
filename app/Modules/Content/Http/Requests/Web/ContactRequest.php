<?php

declare(strict_types=1);

namespace Florex\Content\Http\Requests\Web;

use Florex\Content\Actions\SubmitContactFormAction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The contact enquiry form.
 *
 * `contact` is one reply-to field holding either a phone number or an email
 * address, matching the contact_submissions table - the client replies to
 * whichever the customer prefers to give, rather than being asked for both.
 *
 * Accessors are named away from Illuminate\Http\Request's own methods
 * (date, json, file, input, cookie, header, user): a FormRequest accessor
 * that collides with one of those fails at class-load time, not in a test
 * assertion.
 */
class ContactRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            // Either a 10-digit Indian mobile number or an email address.
            'contact' => ['required', 'string', 'max:255', 'regex:/^(?:[6-9]\d{9}|[^@\s]+@[^@\s]+\.[^@\s]+)$/'],
            // The authoritative check is the Action's, against the live setting.
            'topic' => ['required', 'string', Rule::in($this->offeredTopics())],
            'order_number' => ['nullable', 'string', 'max:20'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Please tell us your name.',
            'contact.required' => 'Please give us a mobile number or an email address so we can reply.',
            'contact.regex' => 'Enter a valid 10-digit mobile number or an email address.',
            'topic.required' => 'Please choose what your enquiry is about.',
            'topic.in' => 'Please choose one of the listed topics.',
            'message.required' => 'Please tell us how we can help.',
            'message.min' => 'Please give us a little more detail - at least 10 characters.',
            'message.max' => 'Please keep your message under 2000 characters.',
            'order_number.max' => 'An order number is at most 20 characters.',
        ];
    }

    public function senderName(): string
    {
        return (string) $this->validated()['name'];
    }

    public function replyTo(): string
    {
        return (string) $this->validated()['contact'];
    }

    public function enquiryTopic(): string
    {
        return (string) $this->validated()['topic'];
    }

    public function enquiryMessage(): string
    {
        return (string) $this->validated()['message'];
    }

    public function referencedOrderNumber(): ?string
    {
        $number = trim((string) ($this->validated()['order_number'] ?? ''));

        return $number === '' ? null : $number;
    }

    /**
     * @return array<int, string>
     */
    private function offeredTopics(): array
    {
        return app(SubmitContactFormAction::class)->offeredTopics();
    }
}
