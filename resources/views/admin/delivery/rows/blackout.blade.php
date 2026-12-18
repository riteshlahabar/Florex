<tr>
    <td><strong>{{ \App\Support\Dates::date($row->date) }}</strong> <span class="f-light">{{ $row->date->format('l') }}</span></td>
    <td>{{ $row->reason ?? '—' }}</td>
    <td class="text-nowrap">
        <form novalidate method="POST" action="{{ route('admin.delivery.blackouts.destroy', $row) }}" class="d-inline">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-sm btn-success">Reopen this date</button>
        </form>
    </td>
</tr>
