<x-admin.layout title="FAQs" :breadcrumbs="['Content' => null, 'FAQs' => null]">
    <x-admin.card title="FAQs" sub="The shop's FAQ page, grouped under each category.">
        <x-slot:actions>
            <a href="{{ route('admin.content.faqs.create') }}" class="btn btn-primary"><i data-feather="plus"></i> Add an FAQ</a>
        </x-slot:actions>
    </x-admin.card>

    <x-admin.import-form
        :action="route('admin.content.faqs.import')"
        :headings="\Florex\Content\Http\Livewire\Admin\FaqsTable::HEADINGS"
        matched-on="Question"
    />

    <livewire:admin.content.faqs-table />
</x-admin.layout>
