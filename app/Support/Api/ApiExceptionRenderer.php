<?php

declare(strict_types=1);

namespace App\Support\Api;

use App\Support\Exceptions\DomainRuleException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/**
 * Turns any thrown exception into the documented error envelope.
 *
 * Registered once in bootstrap/app.php, so no controller needs a try/catch to
 * produce a correct error body. The two rules that matter:
 *
 * - A refused business rule answers with the exception's OWN stable code, taken
 *   from DomainRuleException - the API layer never invents or reworded a code.
 * - A record that does not exist and a record the caller does not own both
 *   answer 404. A 403 would confirm the row exists, which leaks on /{id} routes
 *   (see the IDOR section of docs/03-api/endpoints.md).
 */
final class ApiExceptionRenderer
{
    public function __invoke(Throwable $e, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*') && ! $request->expectsJson()) {
            return null;
        }

        return $this->render($e);
    }

    private function render(Throwable $e): JsonResponse
    {
        return match (true) {
            $e instanceof DomainRuleException => $this->domainRule($e),
            $e instanceof ValidationException => $this->validation($e),
            $e instanceof AuthenticationException => ApiResponse::error(
                ErrorCode::UNAUTHENTICATED,
                'Please sign in to continue.',
                status: Response::HTTP_UNAUTHORIZED,
            ),
            $e instanceof AuthorizationException,
            $e instanceof AccessDeniedHttpException => ApiResponse::error(
                ErrorCode::FORBIDDEN,
                'You are not allowed to do that.',
                status: Response::HTTP_FORBIDDEN,
            ),
            $e instanceof ModelNotFoundException,
            $e instanceof NotFoundHttpException => ApiResponse::error(
                ErrorCode::NOT_FOUND,
                'Not found.',
                status: Response::HTTP_NOT_FOUND,
            ),
            $e instanceof MethodNotAllowedHttpException => ApiResponse::error(
                ErrorCode::METHOD_NOT_ALLOWED,
                'That method is not allowed on this endpoint.',
                status: Response::HTTP_METHOD_NOT_ALLOWED,
            ),
            $e instanceof HttpExceptionInterface => $this->http($e),
            default => $this->unexpected($e),
        };
    }

    /**
     * A business rule refused the request. The exception already produces the
     * documented body, including the per-field `errors` entry when the failure
     * belongs to one input - and sometimes more than that, which is why the
     * body is passed through whole instead of being rebuilt from three keys.
     */
    private function domainRule(DomainRuleException $e): JsonResponse
    {
        $body = $e->toErrorArray();

        $status = match (true) {
            in_array($body['code'], ErrorCode::CONFLICT_CODES, true) => Response::HTTP_CONFLICT,
            in_array($body['code'], ErrorCode::FORBIDDEN_CODES, true) => Response::HTTP_FORBIDDEN,
            in_array($body['code'], ErrorCode::BAD_REQUEST_CODES, true) => Response::HTTP_BAD_REQUEST,
            default => Response::HTTP_UNPROCESSABLE_ENTITY,
        };

        return ApiResponse::errorEnvelope($body, $status);
    }

    /**
     * `errors` stays keyed by field name so the client highlights the offending
     * input, the same per-field requirement the web forms follow.
     */
    private function validation(ValidationException $e): JsonResponse
    {
        /** @var array<string, array<int, string>> $errors */
        $errors = $e->errors();

        return ApiResponse::error(
            ErrorCode::VALIDATION_FAILED,
            'Please check the highlighted fields.',
            $errors,
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }

    private function http(HttpExceptionInterface $e): JsonResponse
    {
        $status = $e->getStatusCode();

        [$code, $message] = match ($status) {
            Response::HTTP_TOO_MANY_REQUESTS => [
                ErrorCode::RATE_LIMITED,
                'Too many attempts. Please wait a moment and try again.',
            ],
            Response::HTTP_SERVICE_UNAVAILABLE => [
                ErrorCode::SERVICE_UNAVAILABLE,
                'FLOREX is briefly unavailable. Please try again shortly.',
            ],
            default => [
                $status >= 500 ? ErrorCode::SERVER_ERROR : ErrorCode::NOT_FOUND,
                $e->getMessage() !== '' ? $e->getMessage() : 'Request failed.',
            ],
        };

        $response = ApiResponse::error($code, $message, status: $status);

        // Keeps Retry-After on a throttled response, which the client honours.
        return $response->withHeaders($e->getHeaders());
    }

    /**
     * Anything unplanned. The real message is exposed only with debug on - in
     * production a stack-trace message would leak schema and paths.
     */
    private function unexpected(Throwable $e): JsonResponse
    {
        return ApiResponse::error(
            ErrorCode::SERVER_ERROR,
            config('app.debug') === true
                ? $e->getMessage()
                : 'Something went wrong at our end. Please try again.',
            status: Response::HTTP_INTERNAL_SERVER_ERROR,
        );
    }
}
