{{--
 | The prototype homepage's FAQ block (index.html #faq): a side card and an
 | accordion of active FAQs. Questions come from the FAQ table, the side card
 | from the section config. accordion.js opens and closes the rows; without
 | JS the first answer is open and the full list is on /faq.
 --}}
@props(['section', 'faqs'])

@php
    $config = $section->config ?? [];
@endphp

@if ($faqs->isNotEmpty())
    <section class="section" id="faq">
        <div class="container">
            <div class="section-head">
                <span class="sub">NEED A LITTLE HELP?</span>
                <h2>{{ $section->title }}</h2>
                @if ($section->subtitle)
                    <p>{{ $section->subtitle }}</p>
                @endif
            </div>

            <div class="faq-layout">
                <div class="faq-intro">
                    <span class="sub">FLOREX CUSTOMER CARE</span>
                    @if (! empty($config['intro_title']))
                        <h3>{{ $config['intro_title'] }}</h3>
                    @endif
                    @if (! empty($config['intro_text']))
                        <p>{{ $config['intro_text'] }}</p>
                    @endif
                    <a class="primary-btn" href="{{ route('contact') }}">CONTACT SUPPORT &nbsp; &rarr;</a>
                </div>

                <div class="faq-list">
                    @foreach ($faqs as $faq)
                        <div @class(['faq-item', 'open' => $loop->first])>
                            <button type="button" class="faq-question" aria-expanded="{{ $loop->first ? 'true' : 'false' }}">
                                {{ $faq->question }} <span aria-hidden="true">+</span>
                            </button>
                            <div class="faq-answer">{{ $faq->answer }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
@endif
