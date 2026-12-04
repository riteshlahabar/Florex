{{--
 | Breadcrumb trail.
 |
 | The trail is an ordered LIST of crumbs, each `['label' => string, 'url' =>
 | ?string]`. It used to be a `label => url` map, which silently dropped a
 | crumb whenever two labels matched on the array key - "Roses" the product
 | inside "Roses" the category collapsed to a single crumb, and the seeded
 | catalogue already has a Roses category, so that was one admin entry away.
 | Display text is not an identity and must never be a key.
 |
 | A crumb with a null url renders as plain text; so does the last crumb,
 | which is the current page.
 --}}
@props(['trail' => []])

@if (filled($trail))
    <nav class="breadcrumbs" aria-label="Breadcrumb">
        <div class="container">
            <a href="{{ route('home') }}">Home</a>

            @foreach ($trail as $crumb)
                <span aria-hidden="true">/</span>

                @if ($loop->last || ($crumb['url'] ?? null) === null)
                    <span @if ($loop->last) aria-current="page" @endif>{{ $crumb['label'] }}</span>
                @else
                    <a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a>
                @endif
            @endforeach
        </div>
    </nav>
@endif
