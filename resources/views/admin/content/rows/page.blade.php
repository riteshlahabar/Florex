<tr>
    <td><a href="{{ route('admin.content.pages.edit', $row) }}">{{ $row->title }}</a></td>
    <td class="mono">/{{ $row->slug }}</td>
    <td>{{ \App\Support\Dates::dateTime($row->updated_at) }}</td>
    <td><span class="pill {{ $row->is_published ? 'on' : 'off' }}">{{ $row->is_published ? 'Published' : 'Unpublished' }}</span></td>
    <td>
        <a href="{{ route('admin.content.pages.edit', $row) }}" class="btn">Edit</a>
        <form method="POST" action="{{ route('admin.content.pages.toggle', $row) }}" class="inline">
            @csrf
            <button type="submit" class="{{ $row->is_published ? 'no' : 'go' }}">{{ $row->is_published ? 'Unpublish' : 'Publish' }}</button>
        </form>
    </td>
</tr>
