{{--
 | Contact, in the prototype's pages/contact.html markup: the details card and
 | quick-help card on the left, the enquiry form card on the right. The intro
 | card's copy is the `contact` CMS page body; the details are settings.
 --}}
<x-layouts.storefront :title="$page?->meta_title ?? 'Contact FLOREX'" :meta-description="$page?->meta_description">
    <section class="flow-hero">
        <div class="container">
            <div class="crumb"><a href="{{ route('home') }}">Home</a> &nbsp;&rsaquo;&nbsp; We're Here to Help</div>
            <h1>We're Here to Help</h1>
            <p>{{ $page?->meta_description ?? 'Questions about flowers, orders or delivery planning? Get in touch with the FLOREX team.' }}</p>
        </div>
    </section>

    <section class="flow-section">
        <div class="container contact-grid">
            <div>
                <div class="flow-card contact-intro">
                    @if ($page?->body)
                        <div class="rich-text">{!! $page->body !!}</div>
                    @endif
                    <p class="contact-details">
                        <b>Location</b><br><x-address-lines :of="\Florex\Content\Support\BusinessAddress::parts()" /><br>
                        @if (setting('contact.email'))
                            <b>Email</b><br><a href="mailto:{{ setting('contact.email') }}">{{ setting('contact.email') }}</a><br>
                        @endif
                        @if (setting('contact.phone'))
                            <b>Phone</b><br><a href="tel:{{ setting('contact.phone') }}">{{ setting('contact.phone') }}</a><br>
                        @endif
                        <b>Delivery area</b><br>{{ setting('contact.delivery_area') }}
                    </p>
                </div>
                <div class="flow-card contact-help">
                    <h3>Quick help</h3>
                    <p>For common questions about orders, payments and delivery, visit our FAQs.</p>
                    <a class="flow-btn" href="{{ route('faq') }}">VISIT FAQs &rarr;</a>
                </div>
            </div>

            <form method="post" action="{{ route('contact.store') }}" class="flow-card">
                @csrf
                <span class="flow-eyebrow">SEND US A MESSAGE</span>
                <h2 class="flow-title spaced">How can we help?</h2>

                <x-form.error-summary />

                <div class="form-grid">
                    <x-form.input name="name" label="Your name" autocomplete="name" required placeholder="Full name" wrap="field" />
                    {{-- One reply-to field: whichever the customer prefers to give. --}}
                    <x-form.input name="contact" label="Mobile number or email" required placeholder="Your contact details"
                        help="We will reply to this." wrap="field" />
                    <x-form.select name="topic" label="Topic" :options="array_combine($topics, $topics)"
                        placeholder="Choose a topic" required wrap="field" />
                    <x-form.input name="order_number" label="Order number (optional)" placeholder="e.g. FX10263" wrap="field" />
                    <x-form.textarea name="message" label="Message" required :rows="6"
                        placeholder="Tell us how we can help..." wrap="field full" />
                </div>

                <button type="submit" class="btn-primary contact-submit">SEND MESSAGE</button>
            </form>
        </div>
    </section>
</x-layouts.storefront>
