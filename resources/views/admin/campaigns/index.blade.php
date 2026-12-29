<x-admin.layout title="Campaigns" :breadcrumbs="['Promotions' => null, 'Campaigns' => null]">
    <x-admin.card title="Campaigns" sub="One message to every approved customer who asked for offers.">
        <x-slot:actions>
            <a href="{{ route('admin.campaigns.create') }}" class="btn btn-primary"><i data-feather="plus"></i> Write a campaign</a>
        </x-slot:actions>
    </x-admin.card>

    <livewire:admin.campaigns-table />
</x-admin.layout>
