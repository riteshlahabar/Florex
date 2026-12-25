{{--
 | Approved reviews for one product, in the prototype's product-reviews block
 | (pages/product-details.html): heading with the score, then a review grid.
 | Only approved reviews ever reach $detail - moderation is upstream.
 --}}
@props(['product', 'detail'])

@php
    $approvedCount = $detail->approvedReviewCount();
@endphp

<section class="product-reviews">
    <div class="reviews-heading">
        <div>
            <span class="tag">CUSTOMER LOVE</span>
            <h2 class="inner-title">Customer reviews</h2>
            <p class="muted">Real feedback from flower lovers</p>
        </div>
        @if ($approvedCount > 0)
            <div class="review-score">
                <b>{{ number_format((float) $product->rating_avg, 1) }}</b>
                <span aria-hidden="true">{{ str_repeat('★', (int) round((float) $product->rating_avg)) }}</span>
                <small>Based on {{ $approvedCount }} {{ \Illuminate\Support\Str::plural('review', $approvedCount) }}</small>
            </div>
        @endif
    </div>

    @if ($approvedCount === 0)
        <p class="muted">This flower has no reviews yet.</p>
    @else
        <div class="rating-breakdown">
            @foreach (array_reverse($detail->ratingBreakdown, true) as $stars => $count)
                <div class="rating-bar-row">
                    <span>{{ $stars }} &#9733;</span>
                    <span class="rating-bar"><span style="width: {{ round(($count / $approvedCount) * 100) }}%"></span></span>
                    <span>{{ $count }}</span>
                </div>
            @endforeach
        </div>

        <div class="review-grid">
            @foreach ($detail->reviews as $review)
                <article>
                    <b aria-hidden="true">{{ str_repeat('★', (int) $review->rating) }}</b>
                    <p>{{ $review->body }}</p>
                    <small>
                        {{ $review->user?->name }}@if ($review->is_verified) &middot; Verified purchase @endif
                        &middot; {{ \App\Support\Dates::date($review->approved_at) }}
                        <x-product.report-link :product="$product" target="review" :id="$review->id" :author-id="$review->user_id" />
                    </small>
                </article>
            @endforeach
        </div>

        {{ $detail->reviews->withQueryString()->links() }}
    @endif

    <x-product.review-form :product="$product" />
</section>
