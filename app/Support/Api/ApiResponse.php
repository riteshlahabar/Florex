<?php

declare(strict_types=1);

namespace App\Support\Api;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Http\Response;

/**
 * The single place the API envelope is built.
 *
 * Success is always `{ "data": ..., "meta": ... }` and failure is always
 * `{ "error": { "code", "message", "errors" } }` - see
 * docs/03-api/conventions.md. Controllers never hand-roll an array, so the
 * contract the Flutter app was built against cannot drift endpoint by endpoint.
 */
final class ApiResponse
{
    /**
     * A successful payload.
     *
     * @param  array<string, mixed>  $meta
     */
    public static function data(mixed $data, array $meta = [], int $status = Response::HTTP_OK): JsonResponse
    {
        $body = ['data' => self::resolve($data)];

        if ($meta !== []) {
            $body['meta'] = $meta;
        }

        return new JsonResponse($body, $status);
    }

    /**
     * A resource was created.
     *
     * @param  array<string, mixed>  $meta
     */
    public static function created(mixed $data, array $meta = []): JsonResponse
    {
        return self::data($data, $meta, Response::HTTP_CREATED);
    }

    /**
     * A page of results. `meta` carries only the four documented keys - the
     * client pages on these, so Laravel's `links` block is deliberately dropped.
     *
     * @param  (callable(mixed): mixed)|class-string<JsonResource>|null  $using
     * @param  array<string, mixed>  $meta
     */
    public static function paginated(
        LengthAwarePaginator $paginator,
        callable|string|null $using = null,
        array $meta = [],
    ): JsonResponse {
        $items = $paginator->items();

        $data = match (true) {
            is_string($using) => $using::collection($items)->resolve(),
            is_callable($using) => array_map($using, $items),
            default => self::resolve($items),
        };

        return new JsonResponse([
            'data' => array_values((array) $data),
            'meta' => [...self::paginationMeta($paginator), ...$meta],
        ]);
    }

    /**
     * The four pagination keys the client reads, and nothing else.
     *
     * @return array{current_page: int, per_page: int, total: int, last_page: int}
     */
    public static function paginationMeta(LengthAwarePaginator $paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'last_page' => max(1, $paginator->lastPage()),
        ];
    }

    /**
     * An action succeeded and has nothing to return. Still an envelope rather
     * than a bare 204, so the client's response parsing has no special case.
     */
    public static function ok(): JsonResponse
    {
        return self::data(['ok' => true]);
    }

    /**
     * The documented error envelope.
     *
     * @param  array<string, array<int, string>>  $errors
     */
    public static function error(
        string $code,
        string $message,
        array $errors = [],
        int $status = Response::HTTP_UNPROCESSABLE_ENTITY,
    ): JsonResponse {
        $error = [
            'code' => $code,
            'message' => $message,
        ];

        if ($errors !== []) {
            $error['errors'] = $errors;
        }

        return self::errorEnvelope($error, $status);
    }

    /**
     * Wrap an already-built error body.
     *
     * Some failures carry more than code, message and field errors -
     * PRICE_CHANGED returns both totals so the client can show the old and the
     * new amount side by side. Those exceptions build their own body and it is
     * passed through whole rather than reduced to the three common keys.
     *
     * @param  array<string, mixed>  $error
     */
    public static function errorEnvelope(array $error, int $status = Response::HTTP_UNPROCESSABLE_ENTITY): JsonResponse
    {
        return new JsonResponse(['error' => $error], $status);
    }

    /**
     * Resolve Resources to arrays before they are wrapped, so a Resource's own
     * `data` key never nests inside the envelope's.
     */
    private static function resolve(mixed $data): mixed
    {
        return match (true) {
            $data instanceof ResourceCollection => $data->resolve(),
            $data instanceof JsonResource => $data->resolve(),
            default => $data,
        };
    }

    private function __construct() {}
}
