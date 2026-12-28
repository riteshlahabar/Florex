{{--
    When the product is on sale, and its own booking rules on top of the shop's
    (Settings > Delivery). BookingRules checks them at every step.
--}}
@php
    $rule = (string) $form->old('delivery_date_rule', $product?->delivery_date_rule?->value ?? 'any');
@endphp
<x-admin.card title="Availability and booking">
    <div class="row g-3">
        @foreach (['available_from' => ['On sale from', 'dd-mm-yyyy HH:mm. Empty is on sale now.'], 'available_until' => ['On sale until', 'Empty never ends.']] as $field => [$label, $help])
            <x-admin.field :form="$form" :name="$field" :label="$label" :help="$help">
                <input id="{{ $field }}" class="form-control" name="{{ $field }}" placeholder="dd-mm-yyyy HH:mm"
                       value="{{ $form->old($field, \App\Support\Dates::dateTime($product?->{$field})) }}"
                       aria-invalid="{{ $form->hasError($field) ? 'true' : 'false' }}" aria-describedby="{{ $field }}-error">
            </x-admin.field>
        @endforeach

        <x-admin.field :form="$form" name="lead_time_days" label="Lead time (days)" help="Days needed to prepare it. 0 uses the shop's own rule.">
            <input id="lead_time_days" class="form-control" name="lead_time_days" inputmode="numeric" data-whole
                   value="{{ $form->old('lead_time_days', $product?->lead_time_days ?? 0) }}"
                   aria-invalid="{{ $form->hasError('lead_time_days') ? 'true' : 'false' }}" aria-describedby="lead_time_days-error">
        </x-admin.field>

        <x-admin.field :form="$form" name="delivery_date_rule" label="Delivery dates">
            <select id="delivery_date_rule" class="form-select" name="delivery_date_rule"
                    aria-invalid="{{ $form->hasError('delivery_date_rule') ? 'true' : 'false' }}" aria-describedby="delivery_date_rule-error">
                @foreach (\Florex\Delivery\Enums\DateRule::options() as $value => $label)
                    <option value="{{ $value }}" @selected($rule === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </x-admin.field>

        <x-admin.field :form="$form" name="delivery_dates" label="These dates" col="col-12"
                       help="dd-mm-yyyy, separated by commas, e.g. 14-02-2027, 15-02-2027. Not used with Any delivery date.">
            <textarea id="delivery_dates" class="form-control" name="delivery_dates" rows="2"
                      aria-invalid="{{ $form->hasError('delivery_dates') ? 'true' : 'false' }}"
                      aria-describedby="delivery_dates-error">{{ $form->old('delivery_dates', \Florex\Catalog\Support\DateList::format($product?->delivery_dates)) }}</textarea>
        </x-admin.field>
    </div>
</x-admin.card>
