<?php

declare(strict_types=1);

namespace Florex\Content\Imports;

use App\Support\Admin\Import\Flag;
use App\Support\Admin\Import\RowImporter;
use Florex\Content\Actions\SaveFaqAction;
use Florex\Content\Http\Livewire\Admin\FaqsTable;
use Florex\Content\Repositories\Admin\FaqAdminRepository;

/**
 * FAQs from a sheet, matched on the question text.
 */
final class FaqImporter implements RowImporter
{
    public function __construct(private readonly SaveFaqAction $save, private readonly FaqAdminRepository $faqs) {}

    public function headings(): array
    {
        return FaqsTable::HEADINGS;
    }

    public function rules(): array
    {
        return [
            'category' => ['required', 'string', 'max:120'],
            'question' => ['required', 'string', 'min:5', 'max:255'],
            'answer' => ['required', 'string', 'max:5000'],
            'order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'status' => Flag::rule(),
        ];
    }

    public function messages(): array
    {
        return ['category.required' => 'Every row needs a category.', 'question.required' => 'Every row needs a question.',
            'answer.required' => 'Every row needs an answer.'];
    }

    public function save(array $row): void
    {
        $this->save->handle($this->faqs->findByQuestion((string) $row['question']), [
            'category' => $row['category'], 'question' => $row['question'], 'answer' => $row['answer'],
            'sort_order' => (int) ($row['order'] ?? 0),
            'is_active' => isset($row['status']) ? Flag::parse($row['status']) : true,
        ]);
    }
}
