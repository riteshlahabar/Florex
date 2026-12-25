@php
    use App\Support\Dates;
    use Florex\Catalog\Enums\QuestionStatus;

    $published = $question->status === QuestionStatus::Approved;
@endphp
<x-admin.layout title="Product question" :heading="$question->product->name"
                :breadcrumbs="['Catalogue' => null, 'Questions' => route('admin.questions.index'), 'Answer' => null]">
    <div class="row">
        <div class="col-xl-8">
            <x-admin.card title="Question" body-class="text-break">
                <x-slot:sub>
                    {{ $question->user?->name ?: 'FLOREX customer' }} &middot; {{ Dates::dateTime($question->created_at) }}
                    &middot; <span class="badge {{ $question->status->badge() }}">{{ $question->status->label() }}</span>
                </x-slot:sub>

                {{-- pre-line keeps the customer's own line breaks; Bootstrap has no utility for it. --}}
                <p style="white-space:pre-line">{{ $question->body }}</p>

                <form novalidate method="POST" action="{{ route('admin.questions.answer', $question) }}" class="theme-form">
                    @csrf
                    @method('PATCH')
                    <div class="row g-3">
                        <x-admin.field name="answer" label="Answer from FLOREX" col="col-12"
                            help="Everyone can read it once the question is published. Leave blank to remove the answer.">
                            <textarea id="answer" name="answer" rows="6" maxlength="2000" class="form-control"
                                aria-describedby="answer-error" aria-invalid="{{ $errors->has('answer') ? 'true' : 'false' }}">{{ old('answer', $question->answer) }}</textarea>
                        </x-admin.field>
                    </div>
                    <div class="mt-4">
                        @unless ($published)
                            <button type="submit" name="publish" value="1" class="btn btn-primary">Save and publish</button>
                        @endunless
                        <button type="submit" class="btn {{ $published ? 'btn-primary' : 'btn-outline-primary' }}">Save</button>
                    </div>
                </form>
            </x-admin.card>
        </div>

        @if ($question->answeredBy)
            <div class="col-xl-4">
                <x-admin.card>
                    <p class="f-light mb-0">Answered by {{ $question->answeredBy->name }}, {{ Dates::dateTime($question->answered_at) }}</p>
                </x-admin.card>
            </div>
        @endif
    </div>
</x-admin.layout>
