<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use App\Support\Images\ImageStore;
use Florex\Catalog\Enums\ProductImageKind;
use Florex\Catalog\Models\ProductImage;
use Florex\Catalog\Repositories\Admin\ProductImageRepository;
use Illuminate\Validation\ValidationException;

/**
 * Removes a product photo and, when nothing else uses it, its file.
 *
 * The main desktop image is required, so it can be replaced but not removed.
 */
class RemoveProductImageAction
{
    public function __construct(
        private readonly ProductImageRepository $images,
        private readonly ImageStore $files,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(ProductImage $image): void
    {
        if ($image->kind === ProductImageKind::MainDesktop) {
            throw ValidationException::withMessages([
                'photo' => 'The main desktop image is required. Upload a new one to replace it instead.',
            ]);
        }

        $path = $image->path;

        $this->images->remove($image);
        $this->files->deleteIfUnused($path);
    }
}
