<tr>
    <td><strong>{{ \App\Support\Dates::date($row->date) }}</strong> <span class="sub">{{ $row->date->format('l') }}</span></td>
    <td>{{ $row->reason ?? '—' }}</td>
    <td>
        <form method="POST" action="{{ route('admin.delivery.blackouts.destroy', $row) }}" class="inline">
            @csrf
            @method('DELETE')
            <button type="submit" class="go">Reopen this date</button>
        </form>
    </td>
</tr>
