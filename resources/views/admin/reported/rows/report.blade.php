<tr>
    <td>{{ $row->product()?->name }}</td>
    <td>{{ $row->target->label() }}</td>
    <td class="text-break">{{ $row->reported_text ?: '—' }}</td>
    <td class="text-break">
        {{ $row->reason->label() }}
        @if ($row->note)<br><small class="f-light">{{ $row->note }}</small>@endif
    </td>
    <td>{{ $row->user?->name ?: 'FLOREX customer' }}</td>
    <td class="text-nowrap">{{ \App\Support\Dates::date($row->created_at) }}</td>
    <td><span class="badge {{ $row->status->badge() }}">{{ $row->status->label() }}</span></td>
    <td class="text-nowrap text-center">
        @if ($row->status === \Florex\Catalog\Enums\ReportStatus::Open)
            <form novalidate method="POST" action="{{ route('admin.reported.remove', $row) }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-danger">Take down</button>
            </form>
            <form novalidate method="POST" action="{{ route('admin.reported.keep', $row) }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-sm btn-success">Keep</button>
            </form>
        @endif
    </td>
</tr>
