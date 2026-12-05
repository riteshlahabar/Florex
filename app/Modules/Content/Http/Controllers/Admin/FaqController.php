<?php

declare(strict_types=1);

namespace Florex\Content\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Content\Actions\SaveFaqAction;
use Florex\Content\Http\Requests\Admin\FaqRequest;
use Florex\Content\Models\Faq;
use Florex\Content\Repositories\Admin\FaqAdminRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * FAQs for the shop's FAQ page, grouped by category. Switching one off is
 * the delete: an answer written once is often wanted back next season.
 */
final class FaqController extends Controller
{
    public function __construct(private readonly FaqAdminRepository $faqs) {}

    public function index(): View
    {
        return view('admin.content.faqs.index');
    }

    public function create(): View
    {
        return view('admin.content.faqs.form', ['faq' => null, 'categories' => $this->faqs->categories()]);
    }

    public function store(FaqRequest $request, SaveFaqAction $save): RedirectResponse
    {
        $save->handle(null, $request->faqAttributes());

        return redirect()->route('admin.content.faqs.index')->with('status', 'FAQ added.');
    }

    public function edit(Faq $faq): View
    {
        return view('admin.content.faqs.form', ['faq' => $faq, 'categories' => $this->faqs->categories()]);
    }

    public function update(FaqRequest $request, Faq $faq, SaveFaqAction $save): RedirectResponse
    {
        $save->handle($faq, $request->faqAttributes());

        return redirect()->route('admin.content.faqs.index')->with('status', 'FAQ saved.');
    }

    public function toggle(Faq $faq, SaveFaqAction $save): RedirectResponse
    {
        $wasActive = (bool) $faq->is_active;

        $save->handle($faq, ['is_active' => ! $wasActive]);

        return back()->with('status', $wasActive ? 'FAQ hidden from the shop.' : 'FAQ is back on the shop.');
    }
}
