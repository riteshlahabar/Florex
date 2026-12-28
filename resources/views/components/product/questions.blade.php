{{--
 | "Questions and answers" on the product page. What shows is decided in
 | Florex\Catalog\View\Components\ProductQuestions: published questions only.
 | Every word is a `questions.*` setting (Florex\Catalog\Support\QuestionCopy).
 --}}
<section class="product-reviews product-questions" id="questions">
    <h2 class="inner-title">{{ $copy('title') }}</h2>
    <p class="muted">{{ $copy('intro') }}</p>

    @forelse ($questions as $question)
        <article class="question-item">
            <p class="question-text">{{ $question->body }}</p>
            <small class="muted">
                {{ $author($question) }} &middot; {{ \App\Support\Dates::date($question->created_at) }}
                <x-product.report-link :product="$product" target="question" :id="$question->id" :author-id="$question->user_id" />
            </small>

            @if ($question->answer !== null)
                <div class="question-answer">
                    <b>{{ $copy('answer_label') }}</b>
                    <p class="question-text">{{ $question->answer }}</p>
                    <small class="muted">
                        {{ \App\Support\Dates::date($question->answered_at) }}
                        <x-product.report-link :product="$product" target="answer" :id="$question->id" />
                    </small>
                </div>
            @endif
        </article>
    @empty
        <p class="muted">{{ $copy('empty') }}</p>
    @endforelse

    {{ $questions->links() }}

    <div class="review-write" id="ask-question">
        <h3 class="review-write-title">{{ $copy('form_title') }}</h3>

        @if (session('question_submitted'))
            <p class="notice" role="status">{{ session('question_submitted') }}</p>
        @elseif (! $signedIn)
            <a class="btn-outline" rel="nofollow" href="{{ route('product.question', $product->slug) }}">{{ $copy('sign_in_link') }}</a>
        @else
            <form method="post" action="{{ route('product.question.store', $product->slug) }}" class="review-form" novalidate>
                @csrf
                <x-form.textarea name="question" :label="$copy('field_label')" :required="true" :rows="3" maxlength="1000"
                    :placeholder="$copy('field_placeholder')" />
                <button type="submit" class="btn-primary">{{ $copy('submit_button') }}</button>
            </form>
        @endif
    </div>
</section>
