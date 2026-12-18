@php($editing = $offer !== null)
@php($heading = $editing ? 'Edit '.$offer->title : 'Add an offer')

<x-admin.layout :title="$heading" :breadcrumbs="['Promotions' => null, 'Offers' => route('admin.offers.collections.index'), $heading => null]">
    <form novalidate method="POST" action="{{ $editing ? route('admin.offers.collections.update', $offer) : route('admin.offers.collections.store') }}"
          class="theme-form" enctype="multipart/form-data">
        @csrf
        @if ($editing) @method('PATCH') @endif

        <x-admin.card :title="$heading">
            <div class="row g-3">
                <x-admin.field name="title" label="Title" :required="true">
                    <input id="title" class="form-control" name="title" value="{{ old('title', $offer?->title) }}" required
                           aria-invalid="{{ $errors->has('title') ? 'true' : 'false' }}" aria-describedby="title-error">
                </x-admin.field>
                <x-admin.field name="sort_order" label="Order" help="Lower shows first.">
                    <input id="sort_order" class="form-control" name="sort_order" value="{{ old('sort_order', $offer?->sort_order ?? 0) }}" inputmode="numeric"
                           aria-invalid="{{ $errors->has('sort_order') ? 'true' : 'false' }}" aria-describedby="sort_order-error">
                </x-admin.field>

                <x-admin.image-upload name="banner" label="Banner image" :current="$offer?->banner" col="col-12" />

                <x-admin.field name="description" label="Description" col="col-12">
                    <textarea id="description" class="form-control" name="description" rows="3" aria-describedby="description-error">{{ old('description', $offer?->description) }}</textarea>
                </x-admin.field>
            </div>
        </x-admin.card>

        <x-admin.card>
            {{-- Products shown, Categories and Products: searchable pickers whose hidden inputs post with this form. --}}
            <livewire:admin.offers.offer-product-picker :offer="$offer" />
        </x-admin.card>

        <x-admin.card>
            <div class="row g-3">
                <x-admin.field name="starts_at" label="Starts" help="dd-mm-yyyy HH:mm. Empty starts now.">
                    <input id="starts_at" class="form-control" name="starts_at" placeholder="dd-mm-yyyy HH:mm"
                           value="{{ old('starts_at', \App\Support\Dates::dateTime($offer?->starts_at)) }}"
                           aria-invalid="{{ $errors->has('starts_at') ? 'true' : 'false' }}" aria-describedby="starts_at-error">
                </x-admin.field>
                <x-admin.field name="ends_at" label="Ends" help="Empty never ends.">
                    <input id="ends_at" class="form-control" name="ends_at" placeholder="dd-mm-yyyy HH:mm"
                           value="{{ old('ends_at', \App\Support\Dates::dateTime($offer?->ends_at)) }}"
                           aria-invalid="{{ $errors->has('ends_at') ? 'true' : 'false' }}" aria-describedby="ends_at-error">
                </x-admin.field>

                <div class="col-12">
                    <div class="form-check form-switch">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" id="is_active" type="checkbox" role="switch" name="is_active" value="1"
                               @checked(old('is_active', $offer?->is_active ?? true))>
                        <label class="form-check-label" for="is_active">Active on the Offers page</label>
                    </div>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-success">{{ $editing ? 'Save offer' : 'Add offer' }}</button>
                <a href="{{ route('admin.offers.collections.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </x-admin.card>
    </form>
</x-admin.layout>
