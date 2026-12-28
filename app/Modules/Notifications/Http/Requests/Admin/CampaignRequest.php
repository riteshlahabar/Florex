<?php

declare(strict_types=1);

namespace Florex\Notifications\Http\Requests\Admin;

use Florex\Notifications\Support\CampaignChannels;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A campaign's words and channels. Plain text: the email escapes it.
 */
class CampaignRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:120'],
            'message' => ['required', 'string', 'max:1000'],
            'channels' => ['required', 'array'],
            'channels.*' => ['string', 'distinct', Rule::in(array_keys(CampaignChannels::options()))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Please enter a title.',
            'title.max' => 'Please keep the title under 120 characters.',
            'message.required' => 'Please write the message.',
            'message.max' => 'Please keep the message under 1000 characters.',
            'channels.required' => 'Choose at least one way to send it.',
            'channels.*.in' => 'Choose from the ways listed.',
        ];
    }

    /**
     * @return array{title: string, message: string, channels: array<int, string>}
     */
    public function campaignAttributes(): array
    {
        return [
            'title' => (string) $this->validated('title'),
            'message' => (string) $this->validated('message'),
            'channels' => array_values((array) $this->validated('channels')),
        ];
    }
}
