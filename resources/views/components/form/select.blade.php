{{-- Options arrive as a value => label map, resolved by the view. --}}
@props(['name', 'label' => null, 'options' => [], 'required' => false, 'help' => null, 'wrap' => null, 'value' => null, 'placeholder' => null])

<x-form.field :name="$name" :label="$label" :required="$required" :help="$help" :wrap="$wrap">
    <select
        {{ $attributes->merge(['class' => 'form-control']) }}
        name="{{ $name }}"
        id="{{ $name }}"
        @required($required)
        @if ($errors->has($name)) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif
    >
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif

        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected((string) old($name, $value) === (string) $optionValue)>
                {{ $optionLabel }}
            </option>
        @endforeach
    </select>
</x-form.field>
