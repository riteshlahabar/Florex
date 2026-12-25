<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiResponse;
use Florex\Catalog\Actions\AskQuestionAction;
use Florex\Catalog\Actions\FindProductAction;
use Florex\Catalog\Actions\FindReportableContentAction;
use Florex\Catalog\Actions\ListApprovedQuestionsAction;
use Florex\Catalog\Actions\ReportContentAction;
use Florex\Catalog\Enums\ReportTarget;
use Florex\Catalog\Http\Requests\AskQuestionRequest;
use Florex\Catalog\Http\Requests\ReportContentRequest;
use Florex\Catalog\Http\Resources\ProductQuestionResource;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Support\QuestionCopy;
use Florex\Customers\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Product questions, and reports of reviews, questions and answers. Reading is
 * public and returns published questions only; writing needs a signed-in
 * customer.
 */
final class QuestionController extends Controller
{
    public function __construct(private readonly FindProductAction $findProduct) {}

    /**
     * GET /products/{slug}/questions
     */
    public function index(Request $request, string $slug, ListApprovedQuestionsAction $list): JsonResponse
    {
        $perPage = min(
            (int) config('api.pagination.max_per_page', 60),
            max(1, (int) $request->integer('per_page', 10)),
        );

        return ApiResponse::paginated($list->handle($this->product($slug), $perPage), ProductQuestionResource::class);
    }

    /**
     * POST /products/{slug}/questions
     */
    public function store(AskQuestionRequest $request, string $slug, AskQuestionAction $ask): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $question = $ask->handle($this->product($slug), $user, $request->question());

        return ApiResponse::created([
            'status' => $question->status->value,
            'message' => QuestionCopy::get('thanks'),
        ]);
    }

    /**
     * POST /products/{slug}/report/{target}/{id}
     */
    public function report(
        ReportContentRequest $request,
        string $slug,
        string $target,
        string $id,
        FindReportableContentAction $find,
        ReportContentAction $report,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        $content = $find->handle($this->product($slug), ReportTarget::from($target), (int) $id, $user->id)
            ?? throw new NotFoundHttpException;

        $report->handle($content, $user, $request->reason(), $request->note());

        return ApiResponse::created(['message' => QuestionCopy::get('report_thanks')]);
    }

    private function product(string $slug): Product
    {
        return $this->findProduct->handle($slug) ?? throw new NotFoundHttpException;
    }
}
