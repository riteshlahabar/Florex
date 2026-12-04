<x-layouts.storefront title="Frequently Asked Questions">
    <x-storefront.breadcrumbs :trail="[['label' => 'FAQs']]" />

    <section class="inner-hero">
        <div class="container">
            <h1>Frequently Asked Questions</h1>
        </div>
    </section>

    <section class="section">
        <div class="container">
            @forelse ($faqGroups as $category => $faqs)
                <div class="faq-group">
                    <h2>{{ $category }}</h2>

                    <div class="faq-list">
                        @foreach ($faqs as $faq)
                            <div class="faq-item">
                                <button type="button" class="faq-question" aria-expanded="false">
                                    {{ $faq->question }} <span aria-hidden="true">+</span>
                                </button>
                                <div class="faq-answer">{{ $faq->answer }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <p>{{ setting('shop.empty_state_text') }}</p>
            @endforelse
        </div>
    </section>
</x-layouts.storefront>
