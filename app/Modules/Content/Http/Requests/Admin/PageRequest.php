<?php

declare(strict_types=1);

namespace Florex\Content\Http\Requests\Admin;

use App\Support\Admin\Concerns\DerivesSlug;
use App\Support\Admin\UniqueName;
use Florex\Content\Models\Page;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A CMS page. The slug is the page's address, so a slug that collides with a
 * real storefront route would never be reached - those are refused here.
 */
class PageRequest extends FormRequest
{
    use DerivesSlug;

    /** Top-level paths the storefront already owns. */
    public const RESERVED = [
        'admin', 'api', 'shop', 'category', 'product', 'search', 'cart', 'checkout', 'account',
        'login', 'logout', 'delete-account', 'offers', 'faq', 'contact', 'profile', 'addresses', 'order', 'orders', 'wishlist', 'livewire', 'storage', 'uploads', 'images',
    ];

    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->deriveSlug($this->names(), 'title', 'page', self::RESERVED);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:2', 'max:255',
                $this->uniqueName($this->names(), 'page', 'Another page already has that title.')],
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::notIn($this->reservedSlugs()),
                Rule::unique('pages', 'slug')->ignore($this->route('page'))],
            'body' => ['nullable', 'string', 'max:100000'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:255'],
            'is_published' => ['nullable', 'boolean'],
        ];
    }

    /**
     * The reserved paths, minus this page's own slug: the seeded `contact`
     * page is served by the storefront's contact route on purpose and must
     * stay editable.
     *
     * @return array<int, string>
     */
    private function reservedSlugs(): array
    {
        $page = $this->route('page');

        return array_values(array_diff(self::RESERVED, $page instanceof Page ? [$page->slug] : []));
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [$this->showSlugErrorsOn('title')];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.required' => 'Please use a title with English letters or numbers.',
            'slug.regex' => 'Please use a title with English letters or numbers.',
            'slug.unique' => 'Another page already has that title.',
            'slug.not_in' => 'The shop already uses that title as an address. Choose another title.',
            'title.required' => 'Please give the page a title.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function pageAttributes(): array
    {
        return [
            'title' => trim((string) $this->validated('title')),
            'slug' => (string) $this->validated('slug'),
            'body' => $this->validated('body'),
            'meta_title' => $this->validated('meta_title'),
            'meta_description' => $this->validated('meta_description'),
            'is_published' => $this->boolean('is_published'),
        ];
    }

    private function names(): UniqueName
    {
        return new UniqueName(Page::class, 'title');
    }
}
