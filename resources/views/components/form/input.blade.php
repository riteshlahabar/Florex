@props(['name', 'label' => null, 'type' => 'text', 'required' => false, 'help' => null, 'value' => null])

<x-form.field :name="$name" :label="$label" :required="$required" :help="$help">
    <input
        {{ $attributes->merge(['class' => 'form-control']) }}
        type="{{ $type }}"
        name="{{ $name }}"
        id="{{ $name }}"
        value="{{ old($name, $value) }}"
        @required($required)
        @if ($errors->has($name)) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif
    >
</x-form.field>
