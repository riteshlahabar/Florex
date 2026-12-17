<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use App\Support\Images\ImageStore;
use Florex\Catalog\Enums\ProductImageKind;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductImage;
use Florex\Catalog\Repositories\Admin\ProductImageRepository;
use Illuminate\Http\UploadedFile;

/**
 * Uploads a product photo of one kind.
 *
 * A main image (desktop or mobile) is one per product: uploading another
 * replaces it, and the old file is deleted when nothing else uses it. Gallery
 * photos are added to the end of their gallery unless an order is given.
 */
class AddProductImageAction
{
    public function __construct(
        private readonly ProductImageRepository $images,
        private readonly ImageStore $files,
    ) {}

    public function handle(
        Product $product,
        UploadedFile $file,
        ProductImageKind $kind,
        ?string $alt,
        ?int $sortOrder,
    ): ProductImage {
        $path = $this->files->store($file, 'products');

        if ($kind->isMain() && ($current = $this->images->main($product, $kind)) !== null) {
            $oldPath = $current->path;
            $this->images->update($current, ['path' => $path, 'alt' => $alt ?? $current->alt]);
            $this->files->deleteIfUnused($oldPath);

            return $current->refresh();
        }

        return $this->images->add($product, $path, $kind, $alt, $kind->isMain() ? 0 : $sortOrder);
    }
}
