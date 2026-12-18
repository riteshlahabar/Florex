<?php

declare(strict_types=1);

namespace Florex\Catalog\Data;

use Illuminate\Http\UploadedFile;

/**
 * One validated variant row of the product form. No id means a new variant.
 *
 * `photoIds` are the saved photos to keep, in order (null: leave them alone);
 * `photos` are the new uploads, added after them.
 */
final readonly class VariantInput
{
    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<int, int>|null  $photoIds
     * @param  array<int, UploadedFile>  $photos
     */
    public function __construct(
        public ?int $id,
        public array $attributes,
        public ?array $photoIds = null,
        public array $photos = [],
    ) {}
}
