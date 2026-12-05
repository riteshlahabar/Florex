<?php

declare(strict_types=1);

namespace Florex\Content\Actions;

use App\Support\Html\SafeHtml;
use Florex\Content\Models\Page;
use Florex\Content\Repositories\Admin\PageAdminRepository;
use Florex\Content\Repositories\PageRepository;

/**
 * Adds or edits a CMS page.
 *
 * The body is cleaned with SafeHtml before it is stored - the shop prints it
 * unescaped. Both the old and the new slug are forgotten: a renamed page
 * would otherwise keep answering at its old address from the cache.
 */
class SavePageAction
{
    public function __construct(
        private readonly PageAdminRepository $pages,
        private readonly PageRepository $published,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle(?Page $page, array $attributes): Page
    {
        $oldSlug = $page?->slug;

        if (array_key_exists('body', $attributes)) {
            $attributes['body'] = SafeHtml::clean($attributes['body']);
        }

        $saved = $this->pages->save($page, $attributes);

        if ($oldSlug !== null) {
            $this->published->forget($oldSlug);
        }
        $this->published->forget($saved->slug);

        return $saved;
    }
}
