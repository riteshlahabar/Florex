<x-admin.layout title="Settings" :breadcrumbs="['Content' => null, 'Settings' => null]">
    <x-admin.card title="Settings">

        <div class="d-flex flex-wrap gap-2">
            @foreach ($groups as $group => $groupLabel)
                <a href="{{ route('admin.content.settings.edit', $group) }}" class="btn btn-outline-primary">{{ $groupLabel }}</a>
            @endforeach
        </div>
    </x-admin.card>

    <x-admin.import-form
        :action="route('admin.content.settings.import')"
        :headings="\Florex\Content\Http\Livewire\Admin\SettingsTable::HEADINGS"
        matched-on="Key"
    />

    <livewire:admin.content.settings-table />
</x-admin.layout>
