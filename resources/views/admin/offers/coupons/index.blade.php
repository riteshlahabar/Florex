<x-admin.layout title="Coupons" :breadcrumbs="['Promotions' => null, 'Coupons' => null]">
    <x-admin.card title="Coupons">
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
