<tr wire:key="campaign-{{ $row->id }}">
    <td>
        <a href="{{ route('admin.campaigns.show', $row) }}" class="f-w-500">{{ $row->title }}</a><br>
        <small class="f-light">{{ \Illuminate\Support\Str::limit($row->message, 80) }}</small>
    </td>
    <td>{{ $row->channels->map(fn ($channel) => \Florex\Notifications\Support\CampaignChannels::label($channel))->implode(', ') }}</td>
    <td><span class="badge {{ $row->status->badge() }}">{{ $row->status->label() }}</span></td>
    <td class="text-end">{{ $row->sent_count }}</td>
    <td class="text-end">{{ $row->failed_count }}</td>
    <td class="text-end">{{ $row->waiting_count }}</td>
    <td>{{ \App\Support\Dates::dateTime($row->started_at) ?? '—' }}</td>
    <td>{{ $row->sentBy?->name ?? '—' }}</td>
    <td>
        <div class="row-actions">
            @if ($row->status === \Florex\Notifications\Enums\CampaignStatus::Draft)
                <x-admin.row-edit :href="route('admin.campaigns.edit', $row)" :name="$row->title" />
                <x-admin.row-delete :action="route('admin.campaigns.destroy', $row)" :name="$row->title" />
            @else
                <a href="{{ route('admin.campaigns.show', $row) }}" class="btn btn-sm btn-outline-primary">Open</a>
            @endif
        </div>
    </td>
</tr>
