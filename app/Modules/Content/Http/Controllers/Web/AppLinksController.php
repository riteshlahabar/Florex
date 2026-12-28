<?php

declare(strict_types=1);

namespace Florex\Content\Http\Controllers\Web;

use Florex\Content\Support\AppLinks;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The app-link files Android and iOS read from this website. Public by design;
 * a 404 until the owner has set the app's details.
 */
class AppLinksController
{
    public function __construct(private readonly AppLinks $links) {}

    public function android(): JsonResponse
    {
        return $this->file($this->links->android());
    }

    public function ios(): JsonResponse
    {
        return $this->file($this->links->ios());
    }

    /**
     * @param  array<mixed>|null  $content
     */
    private function file(?array $content): JsonResponse
    {
        if ($content === null) {
            throw new NotFoundHttpException;
        }

        return new JsonResponse($content, options: JSON_UNESCAPED_SLASHES);
    }
}
