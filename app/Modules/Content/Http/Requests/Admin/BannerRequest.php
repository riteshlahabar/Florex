<?php

declare(strict_types=1);

namespace Florex\Content\Http\Requests\Admin;

use App\Support\Dates;
use App\Support\Images\ImageStore;
use App\Support\Rules\IstDateTime;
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
            // Required on a new banner; an existing one keeps its image unless replaced.
            'image_file' => ImageStore::rules($this->route('banner') === null),
            'mobile_image_file' => ImageStore::rules(),
            'remove_mobile_image' => ['nullable', 'boolean'],
            'cta_text' => ['nullable', 'string', 'max:60'],
            // The redirect link stands on its own; a button label needs one.
            'cta_link' => ['nullable', 'required_with:cta_text', 'string', 'max:255', new SafeLink],
            'starts_at' => ['nullable', new IstDateTime],
            'ends_at' => ['nullable', new IstDateTime],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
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
            'cta_link.required_with' => 'A button label needs a link to go to.',
            'sort_order.required' => 'Give the banner a display order, e.g. 1.',
            'sort_order.integer' => 'Display order is a whole number.',
            ...ImageStore::messages('image_file', 'Desktop image'),
            ...ImageStore::messages('mobile_image_file', 'Mobile image'),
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
            'cta_text' => $this->validated('cta_text'),
            'cta_link' => $this->validated('cta_link'),
            'starts_at' => $this->filled('starts_at') ? Dates::parseDateTime((string) $this->validated('starts_at')) : null,
            'ends_at' => $this->filled('ends_at') ? Dates::parseDateTime((string) $this->validated('ends_at')) : null,
            'sort_order' => (int) ($this->validated('sort_order') ?? 0),
            'is_active' => $this->boolean('is_active'),
        ];
    }
}
