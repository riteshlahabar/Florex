{{--
 | Free copy block. The body is admin-authored HTML from the section config,
 | so it is rendered unescaped - admin content entry is the trust boundary
 | here, exactly as it is for a CMS page body.
 --}}
@props(['section'])

@php($body = $section->config['body'] ?? null)

@if (filled($body))
    <section class="section">
        <div class="container">
            @if ($section->title)
                <div class="section-head">
                    <h2>{{ $section->title }}</h2>
                    @if ($section->subtitle)
                        <p>{{ $section->subtitle }}</p>
                    @endif
                </div>
            @endif
            <div class="rich-text">{!! $body !!}</div>
        </div>
    </section>
@endif
