<?php

declare(strict_types=1);

namespace Florex\Content\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Content\Actions\DeleteHomeSectionAction;
use Florex\Content\Actions\MoveHomeSectionAction;
use Florex\Content\Actions\SaveHomeSectionAction;
use Florex\Content\Enums\HomeSectionType;
use Florex\Content\Http\Requests\Admin\HomeSectionRequest;
use Florex\Content\Models\HomeSection;
use Florex\Content\Repositories\Admin\BannerAdminRepository;
use Florex\Content\Repositories\Admin\FaqAdminRepository;
use Florex\Content\Support\CategoryChoices;
use Florex\Content\Support\HomeSectionFields;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The homepage, as an ordered list of typed sections - the fixed set of
 * section types the storefront knows how to draw, never a free-form builder.
 * A banner slider's banners are uploaded on its own form.
 */
final class HomeSectionController extends Controller
{
    public function index(): View
    {
        return view('admin.content.home.index');
    }

    public function create(Request $request): View
    {
        $type = HomeSectionType::tryFrom((string) $request->query('type'));

        return $type === null
            ? view('admin.content.home.pick-type', ['types' => HomeSectionType::cases()])
            : $this->form(null, $type);
    }

    public function store(HomeSectionRequest $request, SaveHomeSectionAction $save): RedirectResponse
    {
        $save->handle(null, $request->sectionAttributes(), $request->imageUploads(), $request->imageRemovals(), $request->children());

        return redirect()->route('admin.content.home.index')->with('status', 'Section added to the end of the homepage.');
    }

    public function edit(HomeSection $section): View
    {
        return $this->form($section, $section->type);
    }

    public function update(HomeSectionRequest $request, HomeSection $section, SaveHomeSectionAction $save): RedirectResponse
    {
        $save->handle($section, $request->sectionAttributes(), $request->imageUploads(), $request->imageRemovals(), $request->children());

        return redirect()->route('admin.content.home.index')->with('status', 'Section saved. The homepage shows it now.');
    }

    public function toggle(HomeSection $section, SaveHomeSectionAction $save): RedirectResponse
    {
        $wasActive = (bool) $section->is_active;

        $save->handle($section, ['is_active' => ! $wasActive]);

        return back()->with('status', $wasActive ? 'Section hidden from the homepage.' : 'Section is back on the homepage.');
    }

    public function move(HomeSection $section, string $direction, MoveHomeSectionAction $move): RedirectResponse
    {
        $move->handle($section, $direction === 'up' ? -1 : 1);

        return back()->with('status', 'Section moved '.$direction.'.');
    }

    public function destroy(HomeSection $section, DeleteHomeSectionAction $delete): RedirectResponse
    {
        $name = $section->title ?: $section->type->label();

        $delete->handle($section);

        return redirect()->route('admin.content.home.index')->with('status', "Section {$name} deleted.");
    }

    private function form(?HomeSection $section, HomeSectionType $type): View
    {
        $config = $section?->config ?? [];

        return view('admin.content.home.form', [
            'section' => $section,
            'type' => $type,
            'fields' => HomeSectionFields::for($type),
            'values' => HomeSectionFields::toForm($type, $config),
            'banners' => $section === null ? collect() : app(BannerAdminRepository::class)->forSection($section),
            'faqs' => $type === HomeSectionType::FaqList ? app(FaqAdminRepository::class)->allOrdered() : collect(),
            'faqGroups' => $type === HomeSectionType::FaqList ? app(FaqAdminRepository::class)->categories() : [],
            'categoryChoices' => app(CategoryChoices::class)->forForm($type, $config,
                session()->hasOldInput() ? (array) old('config.category_ids', []) : null),
        ]);
    }
}
