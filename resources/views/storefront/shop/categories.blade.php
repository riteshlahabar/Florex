{{-- Flower Categories, in the markup of the prototype's category.html. --}}
<x-layouts.storefront title="Flower Categories">
    <section class="inner-hero">
        <div class="container">
            <div class="crumb"><a href="{{ route('home') }}">Home</a> &nbsp;›&nbsp; Flower Categories</div>
            <h1>Flower Categories</h1>
            <p>Browse FLOREX flower collections by type, colour and occasion.</p>
        </div>
    </section>

    <section class="inner-wrap">
        <div class="container">
            @if ($categories->isEmpty())
                <p class="flow-note">No categories yet. <a href="{{ route('shop') }}">Browse all flowers</a>.</p>
            @else
                <div class="page-grid">
                    @foreach ($categories as $category)
                        <a class="simple-card card-link" href="{{ route('category', $category->slug) }}">
                            @if ($category->image)
                                <img class="category-card-image" src="{{ asset($category->image) }}" alt="{{ $category->name }}" loading="lazy">
                            @endif
                            <h3>{{ $category->name }}</h3>
                            <p>{{ $category->description ?: 'Explore '.\Illuminate\Support\Str::lower($category->name).' and related FLOREX collections.' }}</p>
                            <span class="tag">EXPLORE COLLECTION →</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
</x-layouts.storefront>
