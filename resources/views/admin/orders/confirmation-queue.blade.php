<x-admin.layout title="Confirmation queue" :breadcrumbs="['Orders' => null, 'Confirmation queue' => null]">
    <x-admin.card title="Confirmation queue">
        <p class="f-light mb-0">{{ $waiting }} {{ Str::plural('order', $waiting) }} awaiting confirmation.</p>
    </x-admin.card>

    <livewire:admin.orders.confirmation-queue-table />
</x-admin.layout>
