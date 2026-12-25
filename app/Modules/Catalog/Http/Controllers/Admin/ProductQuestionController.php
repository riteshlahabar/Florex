<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Catalog\Actions\AnswerQuestionAction;
use Florex\Catalog\Actions\PublishQuestionAction;
use Florex\Catalog\Actions\RejectQuestionAction;
use Florex\Catalog\Http\Requests\Admin\AnswerQuestionRequest;
use Florex\Catalog\Models\ProductQuestion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Customers' questions about products: read, answer, publish, turn down.
 */
final class ProductQuestionController extends Controller
{
    public function index(): View
    {
        return view('admin.questions.index');
    }

    public function show(ProductQuestion $question): View
    {
        $question->load(['product:id,name,slug', 'user:id,name', 'answeredBy:id,name']);

        return view('admin.questions.show', ['question' => $question]);
    }

    public function answer(AnswerQuestionRequest $request, ProductQuestion $question, AnswerQuestionAction $answer): RedirectResponse
    {
        $publish = $request->wantsPublishing();

        $answer->handle($question, $this->adminId($request), $request->answer(), $publish);

        return redirect()->route('admin.questions.index')
            ->with('status', $publish ? 'Answer saved and question published.' : 'Answer saved.');
    }

    public function publish(Request $request, ProductQuestion $question, PublishQuestionAction $publish): RedirectResponse
    {
        $publish->handle($question, $this->adminId($request));

        return back()->with('status', 'Question published.');
    }

    public function reject(ProductQuestion $question, RejectQuestionAction $reject): RedirectResponse
    {
        $reject->handle($question);

        return back()->with('status', 'Question turned down. It is not shown on the shop.');
    }

    private function adminId(Request $request): int
    {
        return (int) $request->user('admin')?->getAuthIdentifier();
    }
}
