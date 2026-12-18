<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Requests\Admin\Concerns;

use App\Support\Images\ImageStore;
use Closure;
use Florex\Catalog\Actions\SyncVariantPhotosAction;
use Florex\Catalog\Repositories\Admin\ProductVariantImageRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Validator;

/**
 * The photos inside each variant row: `variants[0][image_files][]` (new
 * uploads, several at once) and `variants[0][photos][]` (the ids of the saved
 * photos to keep, in the order shown). The page always posts one empty
 * `photos[]` for a saved variant, so removing every photo is a real
 * submission; a row without the key leaves its photos alone.
 *
 * At most SyncVariantPhotosAction::MAX per variant, kept and new together.
 * The Action checks the same, whatever path the photos arrive by.
 */
trait ValidatesVariantPhotos
{
    /**
     * @return array<string, array<int, mixed>>
     */
    protected function variantPhotoRules(): array
    {
        return [
            'variants.*.image_files' => ['nullable', 'array', 'max:'.SyncVariantPhotosAction::MAX],
            'variants.*.image_files.*' => ImageStore::rules(),
            // Counted without the empty placeholder the page always posts, so
            // five kept photos are five, not six.
            'variants.*.photos' => ['nullable', 'array', function (string $attribute, mixed $value, Closure $fail): void {
                if (is_array($value) && count($this->keptPhotoIds(['photos' => $value]) ?? []) > SyncVariantPhotosAction::MAX) {
                    $fail($this->tooManyVariantPhotos());
                }
            }],
            'variants.*.photos.*' => ['nullable', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function variantPhotoMessages(): array
    {
        return [
            'variants.*.image_files.max' => $this->tooManyVariantPhotos(),
            'variants.*.image_files.array' => 'The photos could not be read. Please choose them again.',
            'variants.*.photos.*.integer' => 'A photo could not be read. Please reload the page.',
            ...ImageStore::messages('variants.*.image_files.*', 'Each variant photo'),
        ];
    }

    /**
     * Kept and new photos together, per row.
     */
    protected function refuseTooManyVariantPhotos(Validator $validator): void
    {
        foreach ((array) $this->input('variants') as $key => $row) {
            if (! is_array($row)) {
                continue;
            }

            $kept = $this->keptPhotoIds($row) ?? (isset($row['id']) && is_numeric($row['id'])
                ? array_fill(0, $this->container->make(ProductVariantImageRepository::class)->countForVariant((int) $row['id']), 0)
                : []);

            $field = "variants.{$key}.image_files";

            if (! $validator->errors()->has($field) && count($kept) + count($this->newVariantPhotos($key)) > SyncVariantPhotosAction::MAX) {
                $validator->errors()->add($field, $this->tooManyVariantPhotos());
            }
        }
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<int, int>|null
     */
    protected function keptPhotoIds(array $row): ?array
    {
        if (! array_key_exists('photos', $row)) {
            return null;
        }

        return array_values(array_map('intval', array_filter(
            (array) $row['photos'],
            fn (mixed $id): bool => is_numeric($id) && (int) $id > 0,
        )));
    }

    /**
     * @return array<int, UploadedFile>
     */
    protected function newVariantPhotos(int|string $key): array
    {
        return array_values(array_filter(
            (array) $this->file("variants.{$key}.image_files"),
            fn (mixed $file): bool => $file instanceof UploadedFile,
        ));
    }

    private function tooManyVariantPhotos(): string
    {
        return 'A variant can have at most '.SyncVariantPhotosAction::MAX.' photos.';
    }
}
