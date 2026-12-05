<div class="add-to-wishlist">
    @auth
        @if ($saved)
            <form method="post" action="{{ route('account.wishlist.destroy', $productId) }}" wire:submit="toggle">
                @csrf
                @method('DELETE')
                <button type="submit" class="link-button" wire:loading.attr="disabled">&#9829; Saved to wishlist &middot; remove</button>
            </form>
        @else
            <form method="post" action="{{ route('account.wishlist.store') }}" wire:submit="toggle">
                @csrf
                <input type="hidden" name="product_id" value="{{ $productId }}">
                <button type="submit" class="link-button" wire:loading.attr="disabled">&#9825; Save to wishlist</button>
            </form>
        @endif
    @else
        <a class="link-button" href="{{ route('login') }}">&#9825; Sign in to save this</a>
    @endauth
</div>
