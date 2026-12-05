<tr>
    <td style="text-align:right">{{ $row->sort_order }}</td>
    <td>{{ $row->type->label() }}</td>
    <td><a href="{{ route('admin.content.home.edit', $row) }}">{{ $row->title ?? '(no title)' }}</a>@if ($row->subtitle)<br><span class="sub">{{ $row->subtitle }}</span>@endif</td>
    <td><span class="pill {{ $row->is_active ? 'on' : 'off' }}">{{ $row->is_active ? 'Shown' : 'Hidden' }}</span></td>
    <td>
        <a href="{{ route('admin.content.home.edit', $row) }}" class="btn">Edit</a>
        <form method="POST" action="{{ route('admin.content.home.toggle', $row) }}" class="inline">
            @csrf
            <button type="submit" class="{{ $row->is_active ? 'no' : 'go' }}">{{ $row->is_active ? 'Hide' : 'Show' }}</button>
        </form>
    </td>
</tr>
