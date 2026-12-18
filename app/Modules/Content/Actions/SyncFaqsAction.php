<?php

declare(strict_types=1);

namespace Florex\Content\Actions;

use Florex\Content\Models\Faq;
use Florex\Content\Repositories\Admin\FaqAdminRepository;
use Florex\Content\Repositories\FaqRepository;

/**
 * The FAQ list as posted from the homepage FAQ section form: each row is
 * added or edited, numbered in the order shown, and any FAQ left out is
 * deleted. A row's id is used only if it is an existing FAQ, so a forged id
 * adds a new row rather than touching anything else.
 *
 * Call inside the section save's transaction (SaveHomeSectionAction).
 */
class SyncFaqsAction
{
    public const int MAX = 100;

    public function __construct(
        private readonly FaqAdminRepository $faqs,
        private readonly FaqRepository $published,
    ) {}

    /**
     * @param  array<int, array{id: int|null, category: string, question: string, answer: string, is_active: bool}>  $rows
     */
    public function handle(array $rows): void
    {
        $saved = $this->faqs->allOrdered()->keyBy('id');
        $kept = [];

        foreach (array_values($rows) as $order => $row) {
            $existing = $row['id'] !== null ? $saved->get($row['id']) : null;
            $faq = $this->faqs->save($existing instanceof Faq && ! in_array($existing->id, $kept, true) ? $existing : null, [
                'category' => $row['category'],
                'question' => $row['question'],
                'answer' => $row['answer'],
                'is_active' => $row['is_active'],
                'sort_order' => $order,
            ]);
            $kept[] = (int) $faq->id;
        }

        $this->faqs->deleteExcept($kept);
        $this->published->forget();
    }
}
