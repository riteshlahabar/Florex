<?php

declare(strict_types=1);

namespace Florex\Content\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Content\Actions\DeleteMediaAction;
use Florex\Content\Actions\UploadMediaAction;
use Florex\Content\Http\Requests\Admin\MediaAltRequest;
use Florex\Content\Http\Requests\Admin\UploadMediaRequest;
use Florex\Content\Models\Media;
use Florex\Content\Repositories\MediaRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * The media library: upload once, use the path anywhere an image is asked for.
 */
final class MediaController extends Controller
{
    public function index(): View
    {
        return view('admin.content.media');
    }

    public function store(UploadMediaRequest $request, UploadMediaAction $upload): RedirectResponse
    {
        $media = $upload->handle($request->uploadedImage(), $request->altText(), $request->user('admin')?->id);

        return back()->with('status', "Uploaded. Use this path wherever an image is asked for: {$media->path}");
    }

    public function update(MediaAltRequest $request, Media $media, MediaRepository $library): RedirectResponse
    {
        $library->updateAlt($media, $request->altText());

        return back()->with('status', 'Description saved.');
    }

    public function destroy(Media $media, DeleteMediaAction $delete): RedirectResponse
    {
        $delete->handle($media);

        return back()->with('status', 'Image deleted from the library.');
    }
}
