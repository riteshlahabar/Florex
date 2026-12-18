<tr>
    <td><a class="f-w-500" href="{{ route('admin.content.pages.edit', $row) }}">{{ $row->title }}</a></td>
    <td>{{ \App\Support\Dates::dateTime($row->updated_at) }}</td>
    <td>
        <span class="badge {{ $row->is_published ? 'badge-light-success' : 'badge-light-secondary' }}">{{ $row->is_published ? 'Published' : 'Unpublished' }}</span>
    </td>
    <td>
        <div class="row-actions">
            <x-admin.row-edit :href="route('admin.content.pages.edit', $row)" :name="$row->title" />
            <form novalidate method="POST" action="{{ route('admin.content.pages.toggle', $row) }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-sm {{ $row->is_published ? 'btn-outline-danger' : 'btn-success' }}">{{ $row->is_published ? 'Unpublish' : 'Publish' }}</button>
            </form>
        </div>
    </td>
</tr>
