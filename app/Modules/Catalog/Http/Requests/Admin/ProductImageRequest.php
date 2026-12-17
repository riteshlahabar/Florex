<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Requests\Admin;

use App\Support\Images\ImageStore;
use Florex\Catalog\Enums\ProductImageKind;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

/**
 * A gallery photo: an upload **or** a path picked from the media library.
 *
 * A library path must exist in `media` - a free-text path would let anyone
 * with the catalogue ability point a product photo at any file under public/.
 * On update only the description and the order change.
 */
class ProductImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        $adding = $this->isMethod('post');

        return [
            'photo' => $adding ? ImageStore::rules(true) : ['prohibited'],
            'photo_kind' => $adding ? ['required', Rule::enum(ProductImageKind::class)] : ['prohibited'],
            'photo_alt' => ['nullable', 'string', 'max:255'],
            'photo_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...ImageStore::messages('photo', 'Photo'),
            'photo_kind.required' => 'Choose where the photo is shown.',
            'photo_order.integer' => 'Order is a whole number.',
        ];
    }

    public function upload(): UploadedFile
    {
        /** @var UploadedFile */
        return $this->file('photo');
    }

    public function kind(): ProductImageKind
    {
        return ProductImageKind::from((string) $this->validated('photo_kind'));
    }

    public function altText(): ?string
    {
        $alt = trim((string) $this->validated('photo_alt'));

        return $alt === '' ? null : $alt;
    }

    public function sortOrder(): ?int
    {
        $order = $this->validated('photo_order');

        return $order === null || $order === '' ? null : (int) $order;
    }
}
