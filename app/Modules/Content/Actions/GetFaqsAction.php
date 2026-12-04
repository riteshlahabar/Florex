<?php

declare(strict_types=1);

namespace Florex\Content\Actions;

use Florex\Content\Models\Faq;
use Florex\Content\Repositories\FaqRepository;
use Illuminate\Support\Collection;

class GetFaqsAction
{
    public function __construct(private readonly FaqRepository $faqs) {}

    /**
     * @return Collection<string, Collection<int, Faq>>
     */
    public function handle(): Collection
    {
        return $this->faqs->groupedActive();
    }
}
