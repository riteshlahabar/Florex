<?php

declare(strict_types=1);

namespace Florex\Content\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * GET /app/version
 *
 * The version gate. A build older than `minimum` must stop and send the
 * customer to the store - an old client calling a contract that has since
 * gained a required field would otherwise fail in ways the customer cannot act
 * on.
 *
 * Build numbers are a deploy concern rather than editable content, so they come
 * from config/api.php and not from the settings table.
 */
final class AppVersionController extends Controller
{
    public function __invoke(): JsonResponse
    {
        /** @var array<string, array{minimum: string, latest: string, store_url: string|null}> $versions */
        $versions = config('api.versions', []);

        return ApiResponse::data([
            'platforms' => $versions,
        ]);
    }
}
