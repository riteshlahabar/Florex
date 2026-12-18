<?php

declare(strict_types=1);

namespace Florex\Content\Http\Requests\Admin;

use Florex\Content\Actions\SyncFaqsAction;
use Florex\Content\Enums\HomeSectionType;

/**
 * The questions of the FAQ block, edited as one list on its section form:
 * `faqs[n][id|category|question|answer|is_active]` in the order shown, and
 * `faqs_present` so an emptied list is a real submission. Answers are plain
 * text - the FAQ page escapes them.
 *
 * @mixin HomeSectionRequest
 */
trait HomeSectionFaqRules
{
    /**
     * @return array<string, array<int, mixed>>
     */
    protected function faqRules(): array
    {
        if ($this->sectionType() !== HomeSectionType::FaqList) {
            return ['faqs' => ['prohibited']];
        }

        return [
            'faqs_present' => ['nullable', 'boolean'],
            'faqs' => ['nullable', 'array', 'max:'.SyncFaqsAction::MAX],
            'faqs.*' => ['array'],
            'faqs.*.id' => ['nullable', 'integer'],
            'faqs.*.category' => ['required', 'string', 'max:120'],
            'faqs.*.question' => ['required', 'string', 'min:5', 'max:255'],
            'faqs.*.answer' => ['required', 'string', 'max:5000'],
            'faqs.*.is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function faqMessages(): array
    {
        return [
            'faqs.prohibited' => 'Only the FAQ block has questions.',
            'faqs.max' => 'Keep the FAQ list to at most '.SyncFaqsAction::MAX.' questions.',
            'faqs.*.category.required' => 'Type a group for this question, e.g. Delivery.',
            'faqs.*.category.max' => 'The group can be at most 120 characters.',
            'faqs.*.question.required' => 'Please enter the question.',
            'faqs.*.question.min' => 'The question looks too short.',
            'faqs.*.question.max' => 'The question can be at most 255 characters.',
            'faqs.*.answer.required' => 'Please enter the answer.',
            'faqs.*.answer.max' => 'The answer can be at most 5000 characters.',
        ];
    }

    /**
     * The posted FAQ list, trimmed, in order; null when the form did not post one.
     *
     * @return array<int, array{id: int|null, category: string, question: string, answer: string, is_active: bool}>|null
     */
    public function faqRows(): ?array
    {
        if ($this->sectionType() !== HomeSectionType::FaqList || ! $this->boolean('faqs_present')) {
            return null;
        }

        return array_values(array_map(fn (array $row): array => [
            'id' => is_numeric($row['id'] ?? null) ? (int) $row['id'] : null,
            'category' => trim((string) $row['category']),
            'question' => trim((string) $row['question']),
            'answer' => trim((string) $row['answer']),
            'is_active' => filter_var($row['is_active'] ?? false, FILTER_VALIDATE_BOOL),
        ], $this->faqsInPostedOrder()));
    }

    /**
     * The validated rows in the order they were posted: validated() rebuilds
     * the list rule by rule, which would move rows without an id to the end.
     *
     * @return array<int, array<string, mixed>>
     */
    private function faqsInPostedOrder(): array
    {
        $validated = (array) ($this->validated('faqs') ?? []);

        return array_values(array_filter(array_map(
            fn (int|string $key): ?array => isset($validated[$key]) ? (array) $validated[$key] : null,
            array_keys((array) $this->input('faqs', [])),
        )));
    }
}
