<tr>
    <td>{{ \App\Support\Dates::dateTime($row->created_at) }}</td>
    <td>
        <a class="f-w-500" href="{{ route('admin.customers.messages.show', $row) }}">{{ $row->name }}</a><br>
        <small class="f-light font-monospace">{{ $row->contact }}</small>
    </td>
    <td>
        {{ $row->topic }}
        @if ($row->order_number)<br><small class="f-light font-monospace">{{ $row->order_number }}</small>@endif
    </td>
    <td>{{ \Illuminate\Support\Str::limit($row->message, 90) }}</td>
    <td>
        <span class="badge {{ $row->status === \Florex\Content\Enums\ContactSubmissionStatus::Closed ? 'badge-light-secondary' : 'badge-light-success' }}">{{ $row->status->label() }}</span>
        @if ($row->handler)<br><small class="f-light">{{ $row->handler->name }}</small>@endif
    </td>
    <td class="text-nowrap"><a href="{{ route('admin.customers.messages.show', $row) }}" class="btn btn-sm btn-outline-primary">Open</a></td>
</tr>
