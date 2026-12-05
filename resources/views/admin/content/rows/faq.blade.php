<tr>
    <td>{{ $row->category }}</td>
    <td><a href="{{ route('admin.content.faqs.edit', $row) }}">{{ $row->question }}</a><br><span class="sub">{{ \Illuminate\Support\Str::limit($row->answer, 110) }}</span></td>
    <td style="text-align:right">{{ $row->sort_order }}</td>
    <td><span class="pill {{ $row->is_active ? 'on' : 'off' }}">{{ $row->is_active ? 'Shown' : 'Hidden' }}</span></td>
    <td>
        <a href="{{ route('admin.content.faqs.edit', $row) }}" class="btn">Edit</a>
        <form method="POST" action="{{ route('admin.content.faqs.toggle', $row) }}" class="inline">
            @csrf
            <button type="submit" class="{{ $row->is_active ? 'no' : 'go' }}">{{ $row->is_active ? 'Hide' : 'Show' }}</button>
        </form>
    </td>
</tr>
