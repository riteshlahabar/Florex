<x-admin.layout title="Confirmation queue" :breadcrumbs="['Orders' => null, 'Confirmation queue' => null]">
    <x-admin.card title="Confirmation queue">
        <p class="f-light mb-0">
            {{ $waiting }} {{ Str::plural('order', $waiting) }} awaiting confirmation.
            An order is not a sale until FLOREX accepts it. Online orders here are <strong>already paid</strong>;
            cash on delivery orders are not paid yet. Rejecting an order releases its delivery slot and
            starts a refund if there was a payment.
        </p>
    </x-admin.card>

    <livewire:admin.orders.confirmation-queue-table />
</x-admin.layout>
