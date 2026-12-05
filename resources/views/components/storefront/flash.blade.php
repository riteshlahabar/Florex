{{--
 | The one-off status message after a successful write.
 |
 | Rendered by the storefront layout, so every page has it and no page can
 | forget it. That is not tidiness: five pages carried their own copy of this
 | block and three pages that needed it had none, so `with('status', ...)` from
 | CartController and WishlistController was written into the session and
 | displayed by nothing at all. A customer added a bouquet to their wishlist
 | and the page told them nothing.
 |
 | Plain server-rendered markup rather than the toast, deliberately. The toast
 | needs JavaScript and vanishes after 2.6 seconds; a confirmation that
 | something was saved should survive a screen reader reaching it and a
 | customer looking away. `role="status"` announces it without stealing focus.
 | resources/js/storefront/toast.js stays for transient client-side messages
 | that have no page load behind them.
 --}}
@if (session('status'))
    <div class="flash-status" role="status">
        <div class="container">{{ session('status') }}</div>
    </div>
@endif
