<?php

declare(strict_types=1);

namespace Florex\Content\Actions;

use Florex\Content\Models\Faq;
use Florex\Content\Repositories\Admin\FaqAdminRepository;
use Florex\Content\Repositories\FaqRepository;

/**
 * Adds or edits an FAQ, and clears the cached FAQ page so the edit shows.
 */
class SaveFaqAction
{
    public function __construct(
        private readonly FaqAdminRepository $faqs,
        private readonly FaqRepository $published,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle(?Faq $faq, array $attributes): Faq
    {
        $saved = $this->faqs->save($faq, $attributes);
        $this->published->forget();

        return $saved;
    }
}
