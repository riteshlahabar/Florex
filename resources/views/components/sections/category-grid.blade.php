{{-- Category tiles. Categories arrive resolved; column count is section config. --}}
@props(['section', 'categories' => []])

@if (filled($categories))
    <section class="section" id="categories">
        <div class="container">
            <div class="section-head">
                @if ($section->subtitle)
                    <span class="sub">{{ $section->subtitle }}</span>
                @endif
                <h2>{{ $section->title }}</h2>
            </div>

            <div class="category-row" style="--columns: {{ (int) ($section->config['columns'] ?? 6) }}">
                @foreach ($categories as $category)
                    <a class="category-card" href="{{ route('category', $category->slug) }}">
                        <div class="cat-img">
                            @if ($category->image)
                                <img src="{{ asset($category->image) }}" alt="{{ $category->name }}" loading="lazy">
                            @endif
                        </div>
                        <b>{{ $category->name }}</b>
                        @if ($category->description)
                            <small>{{ $category->description }}</small>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    </section>
@endif
