{{--
 | "Write a review" on the product page. State is decided in
 | Florex\Catalog\View\Components\ReviewForm; every word is a `reviews.*`
 | setting (Florex\Catalog\Support\ReviewCopy).
 |
 | The stars are five real radio buttons, so they work with the keyboard
 | (arrow keys move the choice) and a screen reader announces "3 stars" -
 | the star glyphs are decoration on their labels.
 --}}
<div class="review-write" id="write-review">
    <h3 class="review-write-title">{{ $copy('form_title') }}</h3>

    @if (session('review_notice'))
        <p class="notice" role="status">{{ session('review_notice') }}</p>
    @endif

    @if ($state === 'guest')
        <a class="btn-outline" href="{{ route('product.review', $product->slug) }}">{{ $copy('sign_in_link') }}</a>
    @elseif ($state === 'thanks')
        <p class="notice review-thanks" role="status">{{ session('review_submitted') }}</p>
    @elseif ($state === 'reviewed')
        <p class="notice">{{ $ownStatusText }}</p>
    @else
        <form method="post" action="{{ route('product.review.store', $product->slug) }}" class="review-form" novalidate>
            @csrf

            @php($ratingInvalid = $errors->has('rating'))
            <fieldset class="form-field star-input" id="rating" data-invalid="{{ $ratingInvalid ? 'true' : 'false' }}"
                @if ($ratingInvalid) aria-describedby="rating-error" @endif>
                <legend>
                    {{ $copy('rating_label') }}
                    <span class="required-mark" aria-hidden="true">*</span>
                    <span class="sr-only">(required)</span>
                </legend>
                <div class="star-input-stars">
                    @for ($star = 1; $star <= 5; $star++)
                        <input type="radio" class="sr-only" name="rating" id="rating-{{ $star }}" value="{{ $star }}"
                            @checked((int) old('rating') === $star) @if ($ratingInvalid) aria-invalid="true" @endif>
                        <label for="rating-{{ $star }}">
                            <span aria-hidden="true">★</span>
                            <span class="sr-only">{{ $star }} {{ \Illuminate\Support\Str::plural('star', $star) }}</span>
                        </label>
                    @endfor
                </div>
                <x-form.error name="rating" />
            </fieldset>

            <x-form.textarea name="body" :label="$copy('body_label')" :rows="4" maxlength="2000"
                :placeholder="$copy('body_placeholder')" />

            <button type="submit" class="btn-primary">{{ $copy('submit_button') }}</button>
        </form>
    @endif
</div>
