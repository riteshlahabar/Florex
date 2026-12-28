@php
    use Florex\Catalog\Enums\QuestionStatus;
@endphp
<tr>
    <td>{{ $row->product?->name }}</td>
    <td class="text-break">{{ \Illuminate\Support\Str::limit($row->body, 160) }}</td>
    <td class="text-break">{{ $row->answer === null ? '—' : \Illuminate\Support\Str::limit($row->answer, 160) }}</td>
    <td>{{ $row->user?->name ?: 'FLOREX customer' }}</td>
    <td class="text-nowrap">{{ \App\Support\Dates::date($row->created_at) }}</td>
    <td><span class="badge {{ $row->status->badge() }}">{{ $row->status->label() }}</span></td>
    <td class="text-nowrap text-center">
        <a href="{{ route('admin.questions.show', $row) }}" class="btn btn-sm btn-outline-primary">{{ $row->answer === null ? 'Answer' : 'Open' }}</a>
        @if ($row->status !== QuestionStatus::Approved)
            <form novalidate method="POST" action="{{ route('admin.questions.publish', $row) }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-sm btn-success">Publish</button>
            </form>
        @endif
        @if ($row->status !== QuestionStatus::Rejected)
            <form novalidate method="POST" action="{{ route('admin.questions.reject', $row) }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-danger">Turn down</button>
            </form>
        @endif
    </td>
</tr>
