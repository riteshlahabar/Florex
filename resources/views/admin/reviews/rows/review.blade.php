@php
    $pending = $row->status === \Florex\Catalog\Enums\ReviewStatus::Pending;
    $approved = $row->status === \Florex\Catalog\Enums\ReviewStatus::Approved;
@endphp
<tr>
    <td>{{ $row->product?->name }}</td>
    <td style="text-align:right">{{ $row->rating }} / 5</td>
    <td style="max-width:420px">{{ $row->body ?: '—' }}</td>
    <td>
        {{ $row->user?->name ?: 'FLOREX customer' }}<br>
        <span class="sub">{{ $row->is_verified ? 'Verified purchase' : 'Not a verified purchase' }}</span>
    </td>
    <td>{{ \App\Support\Dates::date($row->created_at) }}</td>
    <td style="min-width:200px">
        @unless ($pending)
            <span class="pill {{ $approved ? 'on' : 'off' }}">{{ $approved ? 'Published' : 'Turned down' }}</span><br>
        @endunless
        @unless ($approved)
            <form method="POST" action="{{ route('admin.reviews.approve', $row) }}" class="inline">
                @csrf
                <button type="submit" class="go">Publish</button>
            </form>
        @endunless
        {{--
            Turning a review down keeps the row: the unique index on (product,
            customer) is what stops one customer reviewing twice, so deleting it
            would hand them an unlimited retry.
        --}}
        @if ($pending || $approved)
            <form method="POST" action="{{ route('admin.reviews.reject', $row) }}" class="inline">
                @csrf
                <button type="submit" class="no">Turn down</button>
            </form>
        @endif
    </td>
</tr>
