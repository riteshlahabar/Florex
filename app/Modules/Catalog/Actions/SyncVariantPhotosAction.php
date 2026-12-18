<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use App\Support\Images\ImageStore;
use Florex\Catalog\Exceptions\TooManyVariantPhotosException;
use Florex\Catalog\Models\ProductVariant;
use Florex\Catalog\Models\ProductVariantImage;
use Florex\Catalog\Repositories\Admin\ProductVariantImageRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * A variant's photos after a save: the kept ones in the order given, then the
 * new uploads. **At most MAX per variant**, checked before any file is stored.
 *
 * `$keepIds` null leaves the saved photos as they are (new ones go after them);
 * a list keeps exactly those, in that order, and removes the rest. Ids of
 * another variant's photos are ignored, never moved. A removed file is deleted
 * only after the commit, and only if nothing else still uses it.
 */
class SyncVariantPhotosAction
{
    public const int MAX = 5;

    public function __construct(
        private readonly ImageStore $images,
        private readonly ProductVariantImageRepository $photos,
    ) {}

    /**
     * @param  array<int, int>|null  $keepIds
     * @param  array<int, UploadedFile>  $uploads
     *
     * @throws TooManyVariantPhotosException
     */
    public function handle(ProductVariant $variant, ?array $keepIds, array $uploads): void
    {
        if ($keepIds === null && $uploads === []) {
            return;
        }

        DB::transaction(function () use ($variant, $keepIds, $uploads): void {
            $saved = $this->photos->forVariant($variant)->keyBy('id');
            $kept = $keepIds === null
                ? $saved->values()
                : collect(array_unique($keepIds))->map(fn (int $id): ?ProductVariantImage => $saved->get($id))->filter()->values();

            if ($kept->count() + count($uploads) > self::MAX) {
                throw TooManyVariantPhotosException::limit(self::MAX);
            }

            $removed = $saved->except($kept->pluck('id')->all());
            $this->photos->delete($variant, $removed->pluck('id')->all());

            $kept->each(fn (ProductVariantImage $photo, int $index) => $this->photos->setOrder($photo, $index));

            foreach (array_values($uploads) as $offset => $file) {
                $this->photos->add($variant, $this->images->store($file, 'variants'), $kept->count() + $offset);
            }

            $removed->each(fn (ProductVariantImage $photo) => $this->images->deleteIfUnused($photo->path));
        });

        $variant->unsetRelation('images');
    }
}
