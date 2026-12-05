<tr>
    <td><img src="{{ asset($row->image) }}" alt="" style="width:120px;height:48px;object-fit:cover;border:1px solid var(--line)"></td>
    <td><a href="{{ route('admin.content.banners.edit', $row) }}">{{ $row->title }}</a>@if ($row->subtitle)<br><span class="sub">{{ $row->subtitle }}</span>@endif</td>
    <td>{{ \App\Support\Dates::dateTime($row->starts_at) ?? 'Now' }} &ndash; {{ \App\Support\Dates::dateTime($row->ends_at) ?? 'no end' }}</td>
    <td style="text-align:right">{{ $row->sort_order }}</td>
    <td><span class="pill {{ $row->is_active ? 'on' : 'off' }}">{{ $row->is_active ? 'On' : 'Off' }}</span></td>
    <td>
        <a href="{{ route('admin.content.banners.edit', $row) }}" class="btn">Edit</a>
        <form method="POST" action="{{ route('admin.content.banners.toggle', $row) }}" class="inline">
            @csrf
            <button type="submit" class="{{ $row->is_active ? 'no' : 'go' }}">{{ $row->is_active ? 'Switch off' : 'Switch on' }}</button>
        </form>
    </td>
</tr>
