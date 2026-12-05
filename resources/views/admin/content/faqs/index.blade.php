<x-admin.layout title="FAQs">
    <h1>FAQs</h1>
    <p class="sub">The shop's FAQ page, grouped under each category.</p>

    <p><a href="{{ route('admin.content.faqs.create') }}" class="btn brand">Add an FAQ</a></p>

    <x-admin.import-form
        :action="route('admin.content.faqs.import')"
        :headings="\Florex\Content\Http\Livewire\Admin\FaqsTable::HEADINGS"
        matched-on="Question"
    />

    <livewire:admin.content.faqs-table />
</x-admin.layout>
