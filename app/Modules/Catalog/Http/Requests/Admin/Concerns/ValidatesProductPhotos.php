<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Requests\Admin\Concerns;

use App\Support\Images\ImageStore;
use App\Support\Images\UploadLimits;
use Florex\Catalog\Enums\ProductImageKind;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Validation\Validator;

/**
 * The photos of the product form: one main image per device, and any number
 * of gallery photos. Variant photos belong to their rows.
 */
trait ValidatesProductPhotos
{
    /**
     * A browser empties every file input when a form comes back with errors.
     * The page reads this list to say which photos to choose again.
     */
    protected function rememberChosenPhotos(): void
    {
        $chosen = array_keys(Arr::dot($this->allFiles()));

        if ($chosen !== []) {
            $this->session()->flash('photos_again', array_values(array_unique(
                // gallery_desktop_files.0 and .1 are one input.
                preg_replace('/_files\.\d+$/', '_files', $chosen) ?? []
            )));
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function photoRules(): array
    {
        return [
            // Required when the product is created.
            'main_desktop_file' => ImageStore::rules($this->route('product') === null),
            'main_mobile_file' => ImageStore::rules(),
            'gallery_desktop_files' => ['nullable', 'array'],
            'gallery_desktop_files.*' => ImageStore::rules(),
            'gallery_mobile_files' => ['nullable', 'array'],
            'gallery_mobile_files.*' => ImageStore::rules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function photoMessages(): array
    {
        return [
            ...ImageStore::messages('main_desktop_file', 'Main desktop image'),
            ...ImageStore::messages('main_mobile_file', 'Main mobile image'),
            ...ImageStore::messages('gallery_desktop_files.*', 'Each desktop gallery photo'),
            ...ImageStore::messages('gallery_mobile_files.*', 'Each mobile gallery photo'),
        ];
    }

    /**
     * PHP drops the files over `max_file_uploads` without a word, so a form
     * that reaches the limit may already have lost some.
     */
    protected function refuseTooManyPhotos(Validator $validator): void
    {
        $limit = UploadLimits::files();

        if ($limit > 0 && count(Arr::flatten($this->allFiles())) > $limit) {
            $validator->errors()->add('gallery_desktop_files', 'Please send at most '.$limit.' photos at a time. Add the others after saving.');
        }
    }

    /**
     * @return array<int, array{0: ProductImageKind, 1: UploadedFile}>
     */
    public function photos(): array
    {
        $photos = [];

        foreach ([
            'main_desktop_file' => ProductImageKind::MainDesktop,
            'main_mobile_file' => ProductImageKind::MainMobile,
            'gallery_desktop_files' => ProductImageKind::GalleryDesktop,
            'gallery_mobile_files' => ProductImageKind::GalleryMobile,
        ] as $field => $kind) {
            foreach (Arr::wrap($this->file($field)) as $file) {
                $photos[] = [$kind, $file];
            }
        }

        return $photos;
    }
}
