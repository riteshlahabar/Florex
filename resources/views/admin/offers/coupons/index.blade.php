<x-admin.layout title="Coupons">
    <h1>Coupons</h1>
    <p class="sub">
        Codes customers type at checkout. A coupon is checked again when the order is
        placed, so switching one off stops it at once &mdash; even for a cart that already applied it.
    </p>

    <p><a href="{{ route('admin.offers.coupons.create') }}" class="btn brand">Add a coupon</a></p>

    <x-admin.import-form
        :action="route('admin.offers.coupons.import')"
        :headings="\Florex\Offers\Http\Livewire\Admin\CouponHeadings::ALL"
        matched-on="Code"
    />

    <livewire:admin.offers.coupons-table />
</x-admin.layout>
