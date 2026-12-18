<tr>
    <td>{{ $row->category }}</td>
    <td>
        <a class="f-w-500" href="{{ route('admin.content.faqs.edit', $row) }}">{{ $row->question }}</a>
        <br><small class="f-light">{{ \Illuminate\Support\Str::limit($row->answer, 110) }}</small>
    </td>
    <td class="text-end">{{ $row->sort_order }}</td>
    <td>
        <span class="badge {{ $row->is_active ? 'badge-light-success' : 'badge-light-secondary' }}">{{ $row->is_active ? 'Shown' : 'Hidden' }}</span>
    </td>
    <td>
        <div class="row-actions">
            <x-admin.row-edit :href="route('admin.content.faqs.edit', $row)" :name="$row->question" />
            <form method="POST" action="{{ route('admin.content.faqs.toggle', $row) }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-sm {{ $row->is_active ? 'btn-outline-danger' : 'btn-success' }}">{{ $row->is_active ? 'Hide' : 'Show' }}</button>
            </form>
        </div>
    </td>
</tr>
