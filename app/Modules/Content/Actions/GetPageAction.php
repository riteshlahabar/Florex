<?php

declare(strict_types=1);

namespace Florex\Content\Actions;

use Florex\Content\Models\Page;
use Florex\Content\Repositories\PageRepository;

/**
 * Null for an unknown or unpublished slug - the caller raises the 404, so the
 * web gets a page and the API gets an error envelope from the same Action.
 */
class GetPageAction
{
    public function __construct(private readonly PageRepository $pages) {}

    public function handle(string $slug): ?Page
    {
        return $this->pages->findBySlug($slug);
    }
}
