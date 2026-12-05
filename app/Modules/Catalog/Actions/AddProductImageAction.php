<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductImage;
use Florex\Catalog\Repositories\Admin\ProductImageRepository;
use Florex\Content\Actions\UploadMediaAction;
use Illuminate\Http\UploadedFile;

/**
 * Adds a photo to a product's gallery - either a fresh upload, which also
 * lands in the media library, or an image already in the library.
 *
 * An upload goes through the library's own Action rather than being stored
 * here, so every image in the shop is in one place, renamed the same way and
 * protected by the same "still in use" check on delete.
 */
class AddProductImageAction
{
    public function __construct(
        private readonly ProductImageRepository $images,
        private readonly UploadMediaAction $upload,
    ) {}

    public function handle(
        Product $product,
        ?UploadedFile $file,
        ?string $libraryPath,
        ?string $alt,
        ?int $sortOrder,
        ?int $uploadedBy,
    ): ProductImage {
        $path = $file instanceof UploadedFile
            ? $this->upload->handle($file, $alt ?? $product->name, $uploadedBy)->path
            : (string) $libraryPath;

        return $this->images->add($product, $path, $alt, $sortOrder);
    }
}
