<x-admin.layout title="Review moderation">
    <h1>Review moderation</h1>
    <p class="sub">
        {{ $reviews->total() }} {{ Str::plural('review', $reviews->total()) }} waiting.
        Nothing a customer writes is visible until it is published here &mdash; and publishing
        is what moves the product's star rating.
    </p>

    @if ($reviews->isEmpty())
        <p>Nothing waiting. Every review has been published or turned down.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Rating</th>
                    <th>Review</th>
                    <th>Customer</th>
                    <th>Decision</th>
                </tr>
            </thead>
            <tbody>
            @foreach ($reviews as $review)
                <tr>
                    <td>
                        {{ $review->product?->name }}<br>
                        <span class="sub">{{ \App\Support\Dates::date($review->created_at) }}</span>
                    </td>
                    <td>{{ $review->rating }} / 5</td>
                    <td style="max-width:420px">
                        {{ $review->body ?: '—' }}
                    </td>
                    <td>
                        {{ $review->user?->name ?: 'FLOREX customer' }}<br>
                        {{-- Worth more to a shopper than the text itself. --}}
                        <span class="sub">
                            {{ $review->is_verified ? 'Verified purchase' : 'Not a verified purchase' }}
                        </span>
                    </td>
                    <td style="min-width:200px">
                        <form method="POST" action="{{ route('admin.reviews.approve', $review) }}" class="inline">
                            @csrf
                            <button type="submit" class="go">Publish</button>
                        </form>

                        {{--
                            Turning a review down keeps the row. The unique index
                            on (product, customer) is what stops one customer
                            reviewing the same product twice, so deleting it
                            would hand them an unlimited retry.
                        --}}
                        <form method="POST" action="{{ route('admin.reviews.reject', $review) }}" class="inline">
                            @csrf
                            <button type="submit" class="no">Turn down</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>

        <div style="margin-top:16px">{{ $reviews->links() }}</div>
    @endif
</x-admin.layout>
