{{--
 | "Report" beside a review, a question or an answer. A guest is asked to sign in
 | first. Not shown on the customer's own words.
 --}}
@props(['product', 'target', 'id', 'authorId' => null])

@if ($authorId === null || $authorId !== auth('web')->id())
    <a class="report-link" rel="nofollow"
        href="{{ route('product.report', [$product->slug, $target, $id]) }}">{{ \Florex\Catalog\Support\QuestionCopy::get('report_link') }}<span class="sr-only"> this {{ $target }}</span></a>
@endif
