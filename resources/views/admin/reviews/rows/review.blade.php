@php
    $pending = $row->status === \Florex\Catalog\Enums\ReviewStatus::Pending;
    $approved = $row->status === \Florex\Catalog\Enums\ReviewStatus::Approved;
@endphp
<tr>
    <td>{{ $row->product?->name }}</td>
    <td class="text-end text-nowrap">{{ $row->rating }} / 5</td>
    <td class="text-break">{{ $row->body ?: '—' }}</td>
    <td>
        {{ $row->user?->name ?: 'FLOREX customer' }}<br>
        <small class="f-light">{{ $row->is_verified ? 'Verified purchase' : 'Not a verified purchase' }}</small>
    </td>
    <td>{{ \App\Support\Dates::date($row->created_at) }}</td>
    <td class="text-nowrap text-center">
        @unless ($pending)
            <span class="badge mb-1 {{ $approved ? 'badge-light-success' : 'badge-light-danger' }}">{{ $approved ? 'Published' : 'Turned down' }}</span><br>
        @endunless
        @unless ($approved)
            <form novalidate method="POST" action="{{ route('admin.reviews.approve', $row) }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-sm btn-success">Publish</button>
            </form>
        @endunless
        {{--
            Turning a review down keeps the row: the unique index on (product,
            customer) is what stops one customer reviewing twice, so deleting it
            would hand them an unlimited retry.
        --}}
        @if ($pending || $approved)
            <form novalidate method="POST" action="{{ route('admin.reviews.reject', $row) }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-danger">Turn down</button>
            </form>
        @endif
    </td>
</tr>
