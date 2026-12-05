<?php

declare(strict_types=1);

namespace Florex\Content\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/**
 * An image for the media library.
 *
 * Raster formats only. **SVG is refused**: it is XML that can carry script,
 * and these files are served from the shop's own origin.
 */
class UploadMediaRequest extends FormRequest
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
        return [
            'image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'extensions:jpg,jpeg,png,webp,gif', 'max:4096'],
            'alt' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'image.required' => 'Choose an image to upload.',
            'image.image' => 'That file is not an image.',
            'image.mimes' => 'Images must be JPG, PNG, WebP or GIF.',
            'image.extensions' => 'Images must be JPG, PNG, WebP or GIF.',
            'image.max' => 'Images can be up to 4 MB.',
            'alt.max' => 'Keep the description under 255 characters.',
        ];
    }

    public function uploadedImage(): UploadedFile
    {
        /** @var UploadedFile $file */
        $file = $this->file('image');

        return $file;
    }

    public function altText(): ?string
    {
        $alt = trim((string) $this->validated('alt'));

        return $alt === '' ? null : $alt;
    }
}
