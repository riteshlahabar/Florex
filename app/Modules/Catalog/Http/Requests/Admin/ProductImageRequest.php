<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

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
            'photo' => $adding
                ? ['required_without:photo_path', 'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'extensions:jpg,jpeg,png,webp,gif', 'max:4096']
                : ['prohibited'],
            'photo_path' => $adding
                ? ['required_without:photo', 'nullable', 'string', 'exists:media,path']
                : ['prohibited'],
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
            'photo.required_without' => 'Upload a photo or pick one from the media library.',
            'photo_path.required_without' => 'Pick a photo from the media library or upload one.',
            'photo.image' => 'That file is not an image.',
            'photo.mimes' => 'Photos must be JPG, PNG, WebP or GIF.',
            'photo.extensions' => 'Photos must be JPG, PNG, WebP or GIF.',
            'photo.max' => 'Photos can be up to 4 MB.',
            'photo_path.exists' => 'That image is not in the media library.',
            'photo_order.integer' => 'Order is a whole number.',
        ];
    }

    public function upload(): ?UploadedFile
    {
        $file = $this->file('photo');

        return $file instanceof UploadedFile ? $file : null;
    }

    public function libraryPath(): ?string
    {
        $path = $this->validated('photo_path');

        return is_string($path) && $path !== '' ? $path : null;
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
