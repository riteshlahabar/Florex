<x-admin.layout title="Settings">
    <h1>Settings</h1>
    <p class="sub">The shop's wording, contact details and rules &mdash; brand name, delivery lead time, checkout notices. Edit a group to change its values.</p>

    <p>
        @foreach ($groups as $group)
            <a href="{{ route('admin.content.settings.edit', $group) }}" class="btn">{{ ucfirst($group) }}</a>
        @endforeach
    </p>

    <x-admin.import-form
        :action="route('admin.content.settings.import')"
        :headings="\Florex\Content\Http\Livewire\Admin\SettingsTable::HEADINGS"
        matched-on="Key"
    />

    <livewire:admin.content.settings-table />
</x-admin.layout>
