{{-- What the flower is. All optional; the shop's search looks in them. --}}
@foreach ([
    'flower_type' => ['Flower type', 'e.g. Rose', 80],
    'variety' => ['Variety', 'e.g. Taj Mahal', 80],
    'grade' => ['Grade', 'e.g. A, or 60 cm', 40],
] as $field => [$label, $help, $max])
    <x-admin.field :form="$form" :name="$field" :label="$label" :help="$help">
        <input id="{{ $field }}" class="form-control" name="{{ $field }}" maxlength="{{ $max }}"
               value="{{ $form->old($field, $product?->{$field}) }}"
               aria-invalid="{{ $form->hasError($field) ? 'true' : 'false' }}" aria-describedby="{{ $field }}-error">
    </x-admin.field>
@endforeach
