<tr>
    <td>
        <span class="f-w-500">{{ \Florex\Content\Support\SettingLabels::label($row->key) }}</span>
        @if ($help = \Florex\Content\Support\SettingLabels::description($row->key))
            <br><small class="f-light">{{ $help }}</small>
        @endif
    </td>
    <td>{{ \Florex\Content\Support\SettingLabels::group($row->group) }}</td>
    <td>{{ \Illuminate\Support\Str::limit(\Florex\Content\Support\SettingDisplay::value($row), 90) }}</td>
    <td><div class="row-actions"><x-admin.row-edit :href="route('admin.content.settings.edit', $row->group)" :name="'the '.$row->group.' settings'" /></div></td>
</tr>
