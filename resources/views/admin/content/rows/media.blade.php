<tr>
    <td><img src="{{ asset($row->path) }}" alt="{{ $row->alt }}" width="64" height="64" class="rounded border object-fit-cover"></td>
    <td><code>{{ $row->path }}</code></td>
    <td colspan="1">
        <form method="POST" action="{{ route('admin.content.media.update', $row) }}">
            @csrf
            @method('PATCH')
            <label for="alt-{{ $row->id }}" class="form-label f-light mb-1">Description</label>
            <div class="input-group input-group-sm">
                <input id="alt-{{ $row->id }}" class="form-control" name="alt" value="{{ $row->alt }}" maxlength="255">
                <button type="submit" class="btn btn-sm btn-outline-primary">Save</button>
            </div>
        </form>
    </td>
    <td class="text-end">{{ number_format($row->size / 1024) }}</td>
    <td>{{ $row->width !== null ? $row->width.' × '.$row->height : '—' }}</td>
    <td>
        {{ \App\Support\Dates::dateTime($row->created_at) }}
        @if ($row->uploader)<br><small class="f-light">{{ $row->uploader->name }}</small>@endif
    </td>
    <td class="text-nowrap">
        {{-- Refused by DeleteMediaAction while anything in the shop still uses the path. --}}
        <form method="POST" action="{{ route('admin.content.media.destroy', $row) }}" class="d-inline">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
        </form>
    </td>
</tr>
