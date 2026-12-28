{{-- FAQs, in the prototype's pages/faq.html markup: one card per FAQ group of <details> rows. --}}
<x-layouts.storefront title="Frequently Asked Questions">
    @if ($faqGroups->isNotEmpty())
        <x-storefront.json-ld :data="\Florex\Content\Support\SiteSchema::faqs($faqGroups)" />
    @endif

    <section class="flow-hero">
        <div class="container">
            <div class="crumb"><a href="{{ route('home') }}">Home</a> &nbsp;&rsaquo;&nbsp; Frequently Asked Questions</div>
            <h1>Frequently Asked Questions</h1>
            <p>Quick answers to help you shop, book and plan your FLOREX delivery with confidence.</p>
        </div>
    </section>

    <section class="flow-section">
        <div class="container faq-container">
            @forelse ($faqGroups as $category => $faqs)
                <div class="flow-card faq-list">
                    <span class="flow-eyebrow">{{ mb_strtoupper($category) }}</span>
                    @foreach ($faqs as $faq)
                        <details @if ($loop->parent->first && $loop->first) open @endif>
                            <summary>{{ $faq->question }}</summary>
                            <p>{{ $faq->answer }}</p>
                        </details>
                    @endforeach
                </div>
            @empty
                <div class="flow-card"><p>{{ setting('shop.empty_state_text') }}</p></div>
            @endforelse

            <div class="faq-more">
                <p>Still need help? We're happy to assist.</p>
                <a class="flow-btn" href="{{ route('contact') }}">CONTACT FLOREX</a>
            </div>
        </div>
    </section>
</x-layouts.storefront>
