@props(['name', 'label' => null, 'required' => false, 'help' => null, 'wrap' => null, 'rows' => 5, 'value' => null])

<x-form.field :name="$name" :label="$label" :required="$required" :help="$help" :wrap="$wrap">
    <textarea
        {{ $attributes->merge(['class' => 'form-control']) }}
        name="{{ $name }}"
        id="{{ $name }}"
        rows="{{ $rows }}"
        @required($required)
        @if ($errors->has($name)) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif
    >{{ old($name, $value) }}</textarea>
</x-form.field>
