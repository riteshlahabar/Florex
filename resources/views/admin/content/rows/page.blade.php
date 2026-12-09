<tr>
    <td><a class="f-w-500" href="{{ route('admin.content.pages.edit', $row) }}">{{ $row->title }}</a></td>
    <td><code>/{{ $row->slug }}</code></td>
    <td>{{ \App\Support\Dates::dateTime($row->updated_at) }}</td>
    <td>
        <span class="badge {{ $row->is_published ? 'badge-light-success' : 'badge-light-secondary' }}">{{ $row->is_published ? 'Published' : 'Unpublished' }}</span>
    </td>
    <td class="text-nowrap">
        <a href="{{ route('admin.content.pages.edit', $row) }}" class="btn btn-sm btn-outline-primary">Edit</a>
        <form method="POST" action="{{ route('admin.content.pages.toggle', $row) }}" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-sm {{ $row->is_published ? 'btn-outline-danger' : 'btn-success' }}">{{ $row->is_published ? 'Unpublish' : 'Publish' }}</button>
        </form>
    </td>
</tr>
