<tr>
    <td><img src="{{ asset($row->path) }}" alt="{{ $row->alt }}" style="width:64px;height:64px;object-fit:cover;border:1px solid var(--line)"></td>
    <td class="mono">{{ $row->path }}</td>
    <td colspan="1">
        <form method="POST" action="{{ route('admin.content.media.update', $row) }}">
            @csrf
            @method('PATCH')
            <label for="alt-{{ $row->id }}" class="sub">Description</label>
            <input id="alt-{{ $row->id }}" name="alt" value="{{ $row->alt }}" maxlength="255">
            <button type="submit">Save</button>
        </form>
    </td>
    <td style="text-align:right">{{ number_format($row->size / 1024) }}</td>
    <td>{{ $row->width !== null ? $row->width.' × '.$row->height : '—' }}</td>
    <td>
        {{ \App\Support\Dates::dateTime($row->created_at) }}
        @if ($row->uploader)<br><span class="sub">{{ $row->uploader->name }}</span>@endif
    </td>
    <td>
        {{-- Refused by DeleteMediaAction while anything in the shop still uses the path. --}}
        <form method="POST" action="{{ route('admin.content.media.destroy', $row) }}" class="inline">
            @csrf
            @method('DELETE')
            <button type="submit" class="no">Delete</button>
        </form>
    </td>
</tr>
