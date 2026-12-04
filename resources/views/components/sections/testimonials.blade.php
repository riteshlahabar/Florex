{{--
 | Customer quotes, drawn from approved reviews. Reviews are moderated, so a
 | fresh install with nothing approved yet renders nothing rather than an
 | empty band of blank cards.
 --}}
@props(['section', 'reviews' => []])

@if (filled($reviews))
    <section class="section testimonial-section" id="testimonials">
        <div class="container">
            <div class="section-head">
                @if ($section->subtitle)
                    <span class="sub">{{ $section->subtitle }}</span>
                @endif
                <h2>{{ $section->title }}</h2>
            </div>

            <div class="testimonial-grid">
                @foreach ($reviews as $review)
                    @php
                        $name = $review->user?->name;

                        $initials = Str::of((string) $name)
                            ->squish()
                            ->explode(' ')
                            ->take(2)
                            ->map(fn (string $part): string => Str::upper(Str::substr($part, 0, 1)))
                            ->implode('');
                    @endphp

                    <article class="testimonial-card">
                        <div class="testimonial-stars" aria-hidden="true">{{ str_repeat('★', (int) $review->rating) }}</div>
                        <p class="testimonial-quote">&ldquo;{{ $review->body }}&rdquo;</p>
                        <div class="testimonial-person">
                            <span class="avatar" aria-hidden="true">{{ $initials }}</span>
                            <div>
                                <b>{{ $name }}</b>
                                @if ($review->is_verified)
                                    <small>Verified customer</small>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
@endif
