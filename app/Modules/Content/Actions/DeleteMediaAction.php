<?php

declare(strict_types=1);

namespace Florex\Content\Actions;

use Florex\Content\Models\Media;
use Florex\Content\Repositories\MediaRepository;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Deletes a file from the media library - only when nothing uses it.
 *
 * Images are referenced by path from products, categories, banners, offers
 * and settings. Deleting one still in use leaves a broken image on the live
 * shop with nothing erroring anywhere, so the delete is refused and the admin
 * told how many places use it.
 */
class DeleteMediaAction
{
    public function __construct(private readonly MediaRepository $media) {}

    public function handle(Media $media): void
    {
        $uses = $this->media->usageCount($media->path);

        if ($uses > 0) {
            throw ValidationException::withMessages([
                'media' => sprintf(
                    'This image is used in %d %s in the shop. Replace it there first, then delete it.',
                    $uses,
                    $uses === 1 ? 'place' : 'places',
                ),
            ]);
        }

        Storage::disk($media->disk)->delete(UploadMediaAction::diskPath($media));
        $media->delete();
    }
}
