<x-admin.layout title="Import and export settings" :breadcrumbs="['Content' => null, 'Settings' => route('admin.content.settings.index'), 'Import and export' => null]">
    <x-admin.import-form
        :action="route('admin.content.settings.import')"
        :headings="\Florex\Content\Http\Livewire\Admin\SettingsTable::HEADINGS"
        matched-on="Key"
    />

    <livewire:admin.content.settings-table />
</x-admin.layout>
