<x-layouts.storefront
    :title="$page?->meta_title ?? 'Contact FLOREX'"
    :meta-description="$page?->meta_description"
>
    <x-storefront.breadcrumbs :trail="[['label' => 'Contact']]" />

    <section class="inner-hero">
        <div class="container">
            <h1>{{ $page?->title ?? 'Contact FLOREX' }}</h1>
        </div>
    </section>

    <section class="section">
        <div class="container contact-layout">
            <div class="contact-main">
                @if (session('status'))
                    <p class="flash-status" role="status">{{ session('status') }}</p>
                @endif

                <x-form.error-summary />

                <form method="post" action="{{ route('contact.store') }}">
                    @csrf

                    <x-form.input name="name" label="Your name" autocomplete="name" required />

                    {{-- One reply-to field: whichever the customer prefers to give. --}}
                    <x-form.input
                        name="contact"
                        label="Mobile number or email"
                        required
                        help="We will reply to this. A 10-digit mobile number or an email address."
                    />

                    <x-form.select
                        name="topic"
                        label="What is this about"
                        :options="array_combine($topics, $topics)"
                        placeholder="Choose a topic"
                        required
                    />

                    <x-form.input
                        name="order_number"
                        label="Order number"
                        help="Optional. Only if your enquiry is about an existing order."
                    />

                    <x-form.textarea name="message" label="How can we help" required :rows="6" />

                    <button type="submit" class="primary-btn">SEND ENQUIRY &nbsp; &rarr;</button>
                </form>
            </div>

            <aside class="contact-aside">
                @if ($page?->body)
                    <div class="rich-text">{!! $page->body !!}</div>
                @endif

                <h3>FLOREX</h3>
                <p>{{ setting('contact.address') }}</p>

                @if (setting('contact.email'))
                    <p><a href="mailto:{{ setting('contact.email') }}">{{ setting('contact.email') }}</a></p>
                @endif

                @if (setting('contact.phone'))
                    <p><a href="tel:{{ setting('contact.phone') }}">{{ setting('contact.phone') }}</a></p>
                @endif

                <p><b>Delivery area</b><br>{{ setting('contact.delivery_area') }}</p>
            </aside>
        </div>
    </section>
</x-layouts.storefront>
