<?php

declare(strict_types=1);

namespace Florex\Content\Http\Requests\Admin;

use App\Support\Dates;
use App\Support\Rules\IstDateTime;
use App\Support\Rules\PublicImagePath;
use App\Support\Rules\SafeLink;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * A hero banner. The button link is printed into an `href` on the homepage,
 * so it is a site path or an http(s) URL - never `javascript:`.
 */
class BannerRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'image' => ['required', new PublicImagePath],
            'cta_text' => ['nullable', 'required_with:cta_link', 'string', 'max:60'],
            'cta_link' => ['nullable', 'required_with:cta_text', 'string', 'max:255', new SafeLink],
            'starts_at' => ['nullable', new IstDateTime],
            'ends_at' => ['nullable', new IstDateTime],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Please give the banner a heading.',
            'image.required' => 'Choose the banner image.',
            'cta_text.required_with' => 'A button needs a label.',
            'cta_link.required_with' => 'A button needs a link.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isEmpty() && $this->filled('starts_at') && $this->filled('ends_at')
                && Dates::parseDateTime((string) $this->input('ends_at'))
                    ->lessThanOrEqualTo(Dates::parseDateTime((string) $this->input('starts_at')))) {
                $validator->errors()->add('ends_at', 'The banner has to end after it starts.');
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function bannerAttributes(): array
    {
        return [
            'title' => trim((string) $this->validated('title')),
            'subtitle' => $this->validated('subtitle'),
            'image' => (string) $this->validated('image'),
            'cta_text' => $this->validated('cta_text'),
            'cta_link' => $this->validated('cta_link'),
            'starts_at' => $this->filled('starts_at') ? Dates::parseDateTime((string) $this->validated('starts_at')) : null,
            'ends_at' => $this->filled('ends_at') ? Dates::parseDateTime((string) $this->validated('ends_at')) : null,
            'sort_order' => (int) ($this->validated('sort_order') ?? 0),
            'is_active' => $this->boolean('is_active'),
        ];
    }
}
