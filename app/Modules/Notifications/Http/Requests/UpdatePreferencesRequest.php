<?php

declare(strict_types=1);

namespace Florex\Notifications\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Promotional opt-ins. A PATCH, so every field is optional and only what was
 * sent is changed - an old app build that knows about one toggle must not reset
 * another it has never heard of.
 *
 * Transactional flags are not accepted at all. They are not in the rules, so
 * sending one is ignored rather than refused: the client gets its preferences
 * back and can see what actually applied.
 */
class UpdatePreferencesRequest extends FormRequest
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
            'promotional_push' => ['sometimes', 'boolean'],
            'promotional_email' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'promotional_push.boolean' => 'Please send true or false for promotional push.',
            'promotional_email.boolean' => 'Please send true or false for promotional email.',
        ];
    }

    /**
     * Only the keys the caller actually sent, cast to booleans.
     *
     * Named `optIns` rather than anything resembling an Illuminate\Http\Request
     * method: a FormRequest accessor shadowing `input`, `json` or `boolean`
     * fatals at class load rather than in an assertion.
     *
     * @return array<string, bool>
     */
    public function optIns(): array
    {
        $changes = [];

        foreach (['promotional_push', 'promotional_email'] as $field) {
            if ($this->has($field)) {
                $changes[$field] = $this->boolean($field);
            }
        }

        return $changes;
    }
}
