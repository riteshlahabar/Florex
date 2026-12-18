@php($editing = $faq !== null)
@php($heading = $editing ? 'Edit FAQ' : 'Add an FAQ')

<x-admin.layout :title="$heading" :breadcrumbs="['Content' => null, 'FAQs' => route('admin.content.faqs.index'), $heading => null]">
    <form method="POST" action="{{ $editing ? route('admin.content.faqs.update', $faq) : route('admin.content.faqs.store') }}"
          class="theme-form">
        @csrf
        @if ($editing) @method('PATCH') @endif

        <x-admin.card :title="$heading">
            <div class="row g-3">
                <x-admin.field name="category" label="Group" :required="true" help="Pick an existing group or type a new one.">
                    <input id="category" class="form-control" name="category" list="faq-categories" value="{{ old('category', $faq?->category) }}" required
                           aria-invalid="{{ $errors->has('category') ? 'true' : 'false' }}" aria-describedby="category-error">
                    <datalist id="faq-categories">
                        @foreach ($categories as $category)<option value="{{ $category }}">@endforeach
                    </datalist>
                </x-admin.field>
                <x-admin.field name="sort_order" label="Order" col="col-md-2">
                    <input id="sort_order" class="form-control" name="sort_order" value="{{ old('sort_order', $faq?->sort_order ?? 0) }}" inputmode="numeric"
                           aria-invalid="{{ $errors->has('sort_order') ? 'true' : 'false' }}" aria-describedby="sort_order-error">
                </x-admin.field>

                <x-admin.field name="question" label="Question" :required="true" col="col-12">
                    <input id="question" class="form-control" name="question" value="{{ old('question', $faq?->question) }}" required
                           aria-invalid="{{ $errors->has('question') ? 'true' : 'false' }}" aria-describedby="question-error">
                </x-admin.field>

                <x-admin.field name="answer" label="Answer" :required="true" col="col-12">
                    <textarea id="answer" class="form-control" name="answer" rows="6" required
                              aria-invalid="{{ $errors->has('answer') ? 'true' : 'false' }}" aria-describedby="answer-error">{{ old('answer', $faq?->answer) }}</textarea>
                </x-admin.field>

                <div class="col-12">
                    <div class="form-check form-switch">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" id="is_active" type="checkbox" role="switch" name="is_active" value="1" @checked(old('is_active', $faq?->is_active ?? true))>
                        <label class="form-check-label" for="is_active">Shown on the FAQ page</label>
                    </div>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary">{{ $editing ? 'Save FAQ' : 'Add FAQ' }}</button>
                <a href="{{ route('admin.content.faqs.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </x-admin.card>
    </form>
</x-admin.layout>
