<?php

declare(strict_types=1);

namespace Florex\Content\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Content\Actions\DeleteBannerAction;
use Florex\Content\Actions\SaveBannerAction;
use Florex\Content\Http\Requests\Admin\BannerRequest;
use Florex\Content\Models\Banner;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Hero banners for the homepage slider: a desktop image (required), an
 * optional phone image, an optional redirect link, a display order and an
 * on/off switch. Images are uploaded on the banner form itself.
 *
 * Permanent delete is refused while a homepage section lists the banner.
 */
final class BannerController extends Controller
{
    public function index(): View
    {
        return view('admin.content.banners.index');
    }

    public function create(): View
    {
        return view('admin.content.banners.form', ['banner' => null]);
    }

    public function store(BannerRequest $request, SaveBannerAction $save): RedirectResponse
    {
        $banner = $save->handle(
            null,
            $request->bannerAttributes(),
            $request->file('image_file'),
            $request->file('mobile_image_file'),
        );

        return redirect()->route('admin.content.banners.index')->with('status', "Banner {$banner->title} added.");
    }

    public function edit(Banner $banner): View
    {
        return view('admin.content.banners.form', ['banner' => $banner]);
    }

    public function update(BannerRequest $request, Banner $banner, SaveBannerAction $save): RedirectResponse
    {
        $save->handle(
            $banner,
            $request->bannerAttributes(),
            $request->file('image_file'),
            $request->file('mobile_image_file'),
            $request->boolean('remove_mobile_image'),
        );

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

    public function destroy(Banner $banner, DeleteBannerAction $delete): RedirectResponse
    {
        $title = $banner->title;

        $delete->handle($banner);

        return redirect()->route('admin.content.banners.index')->with('status', "Banner {$title} deleted.");
    }
}
