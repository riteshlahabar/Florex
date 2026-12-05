@php($editing = $faq !== null)

<x-admin.layout :title="$editing ? 'Edit FAQ' : 'Add an FAQ'">
    <h1>{{ $editing ? 'Edit FAQ' : 'Add an FAQ' }}</h1>

    <form method="POST" action="{{ $editing ? route('admin.content.faqs.update', $faq) : route('admin.content.faqs.store') }}"
          class="card" style="max-width:760px">
        @csrf
        @if ($editing) @method('PATCH') @endif

        <div class="row">
            <x-admin.field name="category" label="Group" :required="true" help="Pick an existing group or type a new one.">
                <input id="category" name="category" list="faq-categories" value="{{ old('category', $faq?->category) }}" required
                       aria-invalid="{{ $errors->has('category') ? 'true' : 'false' }}" aria-describedby="category-error">
                <datalist id="faq-categories">
                    @foreach ($categories as $category)<option value="{{ $category }}">@endforeach
                </datalist>
            </x-admin.field>
            <x-admin.field name="sort_order" label="Order" width="120px">
                <input id="sort_order" name="sort_order" value="{{ old('sort_order', $faq?->sort_order ?? 0) }}" inputmode="numeric"
                       aria-invalid="{{ $errors->has('sort_order') ? 'true' : 'false' }}" aria-describedby="sort_order-error">
            </x-admin.field>
        </div>

        <x-admin.field name="question" label="Question" :required="true">
            <input id="question" name="question" value="{{ old('question', $faq?->question) }}" required
                   aria-invalid="{{ $errors->has('question') ? 'true' : 'false' }}" aria-describedby="question-error">
        </x-admin.field>

        <x-admin.field name="answer" label="Answer" :required="true">
            <textarea id="answer" name="answer" rows="6" required
                      aria-invalid="{{ $errors->has('answer') ? 'true' : 'false' }}" aria-describedby="answer-error">{{ old('answer', $faq?->answer) }}</textarea>
        </x-admin.field>

        <div class="field">
            <label><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $faq?->is_active ?? true))> Shown on the FAQ page</label>
        </div>

        <button type="submit" class="go">{{ $editing ? 'Save FAQ' : 'Add FAQ' }}</button>
        <a href="{{ route('admin.content.faqs.index') }}" class="btn">Cancel</a>
    </form>
</x-admin.layout>
