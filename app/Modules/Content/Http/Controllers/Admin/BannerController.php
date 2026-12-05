<?php

declare(strict_types=1);

namespace Florex\Content\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Content\Actions\SaveBannerAction;
use Florex\Content\Http\Requests\Admin\BannerRequest;
use Florex\Content\Models\Banner;
use Florex\Content\Repositories\MediaRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Hero banners for the homepage slider. No delete: a hero slider section can
 * list a banner by id, so switching one off is the safe way to hide it.
 */
final class BannerController extends Controller
{
    public function __construct(private readonly MediaRepository $media) {}

    public function index(): View
    {
        return view('admin.content.banners.index');
    }

    public function create(): View
    {
        return view('admin.content.banners.form', ['banner' => null, 'libraryImages' => $this->media->pickerOptions()]);
    }

    public function store(BannerRequest $request, SaveBannerAction $save): RedirectResponse
    {
        $banner = $save->handle(null, $request->bannerAttributes());

        return redirect()->route('admin.content.banners.index')->with('status', "Banner {$banner->title} added.");
    }

    public function edit(Banner $banner): View
    {
        return view('admin.content.banners.form', ['banner' => $banner, 'libraryImages' => $this->media->pickerOptions()]);
    }

    public function update(BannerRequest $request, Banner $banner, SaveBannerAction $save): RedirectResponse
    {
        $save->handle($banner, $request->bannerAttributes());

        return redirect()->route('admin.content.banners.index')->with('status', "Banner {$banner->title} saved.");
    }

    public function toggle(Banner $banner, SaveBannerAction $save): RedirectResponse
    {
        $wasActive = (bool) $banner->is_active;

        $save->handle($banner, ['is_active' => ! $wasActive]);

        return back()->with('status', $wasActive
            ? "{$banner->title} is off the slider."
            : "{$banner->title} is back on the slider.");
    }
}
