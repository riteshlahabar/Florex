<x-admin.layout title="Coupons" :breadcrumbs="['Promotions' => null, 'Coupons' => null]">
    <x-admin.card title="Coupons">
        <x-slot:sub>
            Codes customers type at checkout. A coupon is checked again when the order is
            placed, so switching one off stops it at once &mdash; even for a cart that already applied it.
        </x-slot:sub>
        <x-slot:actions>
            <a href="{{ route('admin.offers.coupons.create') }}" class="btn btn-primary"><i data-feather="plus"></i> Add a coupon</a>
        </x-slot:actions>
    </x-admin.card>

    <x-admin.import-form
        :action="route('admin.offers.coupons.import')"
        :headings="\Florex\Offers\Http\Livewire\Admin\CouponHeadings::ALL"
        matched-on="Code"
    />

    <livewire:admin.offers.coupons-table />
</x-admin.layout>
