@php($form = \App\Support\Admin\FormState::main('area'))
<x-admin.layout title="Service areas" :breadcrumbs="['Delivery' => null, 'Service areas' => null]">
    <x-admin.card title="Service areas">
        <x-slot:sub>
            Deliver to a whole city, a whole state, or all over India, beside the single PIN codes on the
            <a href="{{ route('admin.delivery.pincodes') }}">PIN codes</a> screen. Several areas can be on at once.
            For any PIN the most specific rule wins: the PIN code list first, then its city, then its state,
            then all over India. A city is an India Post district, so it includes the villages around the town.
        </x-slot:sub>
    </x-admin.card>

    <form method="POST" action="{{ route('admin.delivery.areas.store') }}" class="theme-form" id="areaForm">
        @csrf
        {{ $form->marker() }}
        <x-admin.card title="Add an area">
            <div class="row g-3">
                <x-admin.field :form="$form" name="type" label="Deliver to" :required="true" col="col-md-3">
                    <select id="type" class="form-select" name="type" required aria-describedby="type-error"
                            aria-invalid="{{ $form->hasError('type') ? 'true' : 'false' }}">
                        @foreach ($types as $type)
                            <option value="{{ $type->value }}" @selected($form->old('type', 'city') === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </x-admin.field>

                <x-admin.field :form="$form" name="city" label="City" :required="true" col="col-md-5" data-area-for="city">
                    <select id="city" class="form-select" name="city" aria-describedby="city-error"
                            aria-invalid="{{ $form->hasError('city') ? 'true' : 'false' }}">
                        <option value="">Choose a city</option>
                        @foreach ($districtsByState as $state => $districts)
                            <optgroup label="{{ $state }}">
                                @foreach ($districts as $district)
                                    <option value="{{ $state }}|{{ $district }}" @selected($form->old('city') === $state.'|'.$district)>{{ $district }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </x-admin.field>

                <x-admin.field :form="$form" name="state" label="State" :required="true" col="col-md-5" data-area-for="state">
                    <select id="state" class="form-select" name="state" aria-describedby="state-error"
                            aria-invalid="{{ $form->hasError('state') ? 'true' : 'false' }}">
                        <option value="">Choose a state</option>
                        @foreach ($states as $state)
                            <option value="{{ $state }}" @selected($form->old('state') === $state)>{{ $state }}</option>
                        @endforeach
                    </select>
                </x-admin.field>

                <x-admin.field :form="$form" name="delivery_charge" label="Delivery charge (₹)" col="col-md-4"
                               help="Leave empty to use the default charge from settings. 0 means free delivery.">
                    <input id="delivery_charge" class="form-control" name="delivery_charge"
                           value="{{ $form->old('delivery_charge') }}" inputmode="decimal"
                           aria-invalid="{{ $form->hasError('delivery_charge') ? 'true' : 'false' }}" aria-describedby="delivery_charge-error">
                </x-admin.field>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-success">Add area</button>
            </div>
        </x-admin.card>
    </form>

    <x-admin.import-form
        :action="route('admin.delivery.areas.import')"
        :headings="\Florex\Delivery\Http\Livewire\Admin\ServiceAreasTable::HEADINGS"
        matched-on="Type, State and City"
    />

    <livewire:admin.delivery.service-areas-table />

    {{-- Shows only the picker the chosen type needs. Without script both show, and the server ignores the unused one. --}}
    <script>
        (function () {
            var type = document.getElementById('type');
            function sync() {
                document.querySelectorAll('#areaForm [data-area-for]').forEach(function (field) {
                    field.hidden = field.getAttribute('data-area-for') !== type.value;
                });
            }
            type.addEventListener('change', sync);
            sync();
        })();
    </script>
</x-admin.layout>
