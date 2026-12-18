<?php

declare(strict_types=1);

namespace Florex\Catalog\Data;

use Illuminate\Http\UploadedFile;

/**
 * One validated variant row of the product form. No id means a new variant.
 */
final readonly class VariantInput
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(
        public ?int $id,
        public array $attributes,
        public ?UploadedFile $image = null,
        public bool $removeImage = false,
    ) {}
}
