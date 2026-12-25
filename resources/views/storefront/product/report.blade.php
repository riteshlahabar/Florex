{{-- Report a review, a question or an answer. The words are `questions.report_*` settings. --}}
@php
    use Florex\Catalog\Support\QuestionCopy;

    $target = $content->target->value;
@endphp

<x-layouts.storefront :title="QuestionCopy::get('report_title')">
    <section class="inner-hero">
        <div class="container">
            <div class="crumb">
                <a href="{{ route('home') }}">Home</a> &nbsp;&rsaquo;&nbsp;
                <a href="{{ route('product', $product->slug) }}">{{ $product->name }}</a> &nbsp;&rsaquo;&nbsp;
                {{ QuestionCopy::get('report_title') }}
            </div>
            <h1>{{ QuestionCopy::get('report_title') }}</h1>
            <p>{{ QuestionCopy::get('report_intro') }}</p>
        </div>
    </section>

    <section class="inner-wrap">
        <div class="container">
            <div class="panel report-panel">
                @if (filled($content->text))
                    <blockquote class="notice question-text">{{ $content->text }}</blockquote>
                @endif

                <form method="post" action="{{ route('product.report.store', [$product->slug, $target, $contentId]) }}" class="review-form" novalidate>
                    @csrf
                    <x-form.select name="reason" :label="QuestionCopy::get('report_reason_label')" :required="true"
                        :options="$reasons" :placeholder="QuestionCopy::get('report_reason_placeholder')" />
                    <x-form.textarea name="note" :label="QuestionCopy::get('report_note_label')" :rows="4" maxlength="500" />
                    <button type="submit" class="btn-primary">{{ QuestionCopy::get('report_button') }}</button>
                </form>
            </div>
        </div>
    </section>
</x-layouts.storefront>
