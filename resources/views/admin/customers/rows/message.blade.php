<tr>
    <td>{{ \App\Support\Dates::dateTime($row->created_at) }}</td>
    <td>
        <a href="{{ route('admin.customers.messages.show', $row) }}">{{ $row->name }}</a><br>
        <span class="sub mono">{{ $row->contact }}</span>
    </td>
    <td>
        {{ $row->topic }}
        @if ($row->order_number)<br><span class="sub mono">{{ $row->order_number }}</span>@endif
    </td>
    <td>{{ \Illuminate\Support\Str::limit($row->message, 90) }}</td>
    <td>
        <span class="pill {{ $row->status === \Florex\Content\Enums\ContactSubmissionStatus::Closed ? 'off' : 'on' }}">{{ $row->status->label() }}</span>
        @if ($row->handler)<br><span class="sub">{{ $row->handler->name }}</span>@endif
    </td>
    <td><a href="{{ route('admin.customers.messages.show', $row) }}" class="btn">Open</a></td>
</tr>
