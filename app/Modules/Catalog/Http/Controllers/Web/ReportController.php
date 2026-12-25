<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Controllers\Web;

use Florex\Catalog\Actions\FindProductAction;
use Florex\Catalog\Actions\FindReportableContentAction;
use Florex\Catalog\Actions\ReportContentAction;
use Florex\Catalog\Data\ReportableContent;
use Florex\Catalog\Enums\ReportReason;
use Florex\Catalog\Enums\ReportTarget;
use Florex\Catalog\Exceptions\AlreadyReportedException;
use Florex\Catalog\Http\Requests\ReportContentRequest;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Support\QuestionCopy;
use Florex\Customers\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Reporting a review, a question or an answer. A page of its own, so the
 * product page carries one link per item and not one form per item.
 */
class ReportController
{
    public function __construct(
        private readonly FindProductAction $findProduct,
        private readonly FindReportableContentAction $findContent,
    ) {}

    /**
     * GET /product/{slug}/report/{target}/{id}
     */
    public function create(Request $request, string $slug, string $target, string $id): View
    {
        $product = $this->product($slug);

        return view('storefront.product.report', [
            'product' => $product,
            'content' => $this->content($request, $product, $target, $id),
            'contentId' => $id,
            'reasons' => ReportReason::options(),
        ]);
    }

    /**
     * POST /product/{slug}/report/{target}/{id}
     */
    public function store(
        ReportContentRequest $request,
        string $slug,
        string $target,
        string $id,
        ReportContentAction $report,
    ): RedirectResponse {
        $product = $this->product($slug);
        $content = $this->content($request, $product, $target, $id);

        /** @var User $user */
        $user = $request->user();

        try {
            $report->handle($content, $user, $request->reason(), $request->note());
            $status = QuestionCopy::get('report_thanks');
        } catch (AlreadyReportedException $e) {
            $status = $e->getMessage();
        }

        return redirect()->route('product', $product->slug)->with('status', $status);
    }

    private function product(string $slug): Product
    {
        return $this->findProduct->handle($slug) ?? throw new NotFoundHttpException;
    }

    private function content(Request $request, Product $product, string $target, string $id): ReportableContent
    {
        return $this->findContent->handle(
            $product,
            ReportTarget::from($target),
            (int) $id,
            (int) $request->user()?->getAuthIdentifier(),
        ) ?? throw new NotFoundHttpException;
    }
}
