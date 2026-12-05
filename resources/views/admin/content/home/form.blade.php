@php
    $editing = $section !== null;
@endphp

<x-admin.layout :title="($editing ? 'Edit ' : 'Add ').$type->label()">
    <h1>{{ $editing ? 'Edit' : 'Add' }} {{ strtolower($type->label()) }}</h1>

    <form method="POST" action="{{ $editing ? route('admin.content.home.update', $section) : route('admin.content.home.store') }}"
          class="card" style="max-width:860px">
        @csrf
        @if ($editing)
            @method('PATCH')
        @else
            <input type="hidden" name="type" value="{{ $type->value }}">
        @endif

        <div class="row">
            <x-admin.field name="title" label="Title">
                <input id="title" name="title" value="{{ old('title', $section?->title) }}" aria-describedby="title-error">
            </x-admin.field>
            <x-admin.field name="subtitle" label="Subtitle">
                <input id="subtitle" name="subtitle" value="{{ old('subtitle', $section?->subtitle) }}" aria-describedby="subtitle-error">
            </x-admin.field>
            <x-admin.field name="sort_order" label="Order" width="120px">
                <input id="sort_order" name="sort_order" value="{{ old('sort_order', $section?->sort_order ?? 0) }}" inputmode="numeric"
                       aria-invalid="{{ $errors->has('sort_order') ? 'true' : 'false' }}" aria-describedby="sort_order-error">
            </x-admin.field>
        </div>

        @foreach ($fields as $key => $field)
            @php
                [$label, $kind] = $field;
                $errorKey = "config.{$key}";
                $value = old("config.{$key}", $values[$key] ?? null);
                $required = in_array($kind, ['carousel', 'testimonials'], true);
            @endphp
            <x-admin.field :name="$errorKey" :label="$label" :required="$required" :help="$field[2] ?? null">
                @if (in_array($kind, ['banners', 'categories'], true))
                        <select id="{{ $errorKey }}" name="config[{{ $key }}][]" multiple size="6" aria-describedby="{{ $errorKey }}-error">
                            @foreach ($kind === 'banners' ? $banners : $categories as $id => $name)
                                <option value="{{ $id }}" @selected(in_array($id, array_map('intval', (array) $value), true))>{{ $name }}</option>
                            @endforeach
                        </select>
                @elseif (in_array($kind, ['carousel', 'testimonials'], true))
                        <select id="{{ $errorKey }}" name="config[{{ $key }}]" required aria-describedby="{{ $errorKey }}-error"
                                aria-invalid="{{ $errors->has($errorKey) ? 'true' : 'false' }}">
                            @foreach ($kind === 'carousel'
                                ? ['featured' => 'Featured flowers', 'newest' => 'Newest flowers', 'offer' => 'Flowers on offer', 'manual' => 'Hand-picked', 'category' => 'From categories']
                                : ['auto_by_rating' => 'Best-rated reviews', 'manual' => 'Hand-picked reviews'] as $option => $optionLabel)
                                <option value="{{ $option }}" @selected($value === $option)>{{ $optionLabel }}</option>
                            @endforeach
                        </select>
                @elseif ($kind === 'image')
                        <select id="{{ $errorKey }}" name="config[{{ $key }}]" aria-describedby="{{ $errorKey }}-error">
                            <option value="">None</option>
                            @if ($value && ! array_key_exists($value, $libraryImages))<option value="{{ $value }}" selected>{{ $value }}</option>@endif
                            @foreach ($libraryImages as $path => $imageLabel)
                                <option value="{{ $path }}" @selected($value === $path)>{{ $imageLabel }}</option>
                            @endforeach
                        </select>
                @elseif (in_array($kind, ['textarea', 'badges', 'html'], true))
                        <textarea id="{{ $errorKey }}" name="config[{{ $key }}]" rows="{{ $kind === 'html' ? 12 : 4 }}"
                                  @class(['mono' => $kind !== 'textarea'])
                                  aria-invalid="{{ $errors->has($errorKey) ? 'true' : 'false' }}" aria-describedby="{{ $errorKey }}-error">{{ $value }}</textarea>
                @else
                        <input id="{{ $errorKey }}" name="config[{{ $key }}]" value="{{ is_array($value) ? '' : $value }}"
                               @if ($kind === 'int') inputmode="numeric" @endif
                               aria-invalid="{{ $errors->has($errorKey) ? 'true' : 'false' }}" aria-describedby="{{ $errorKey }}-error">
                @endif
            </x-admin.field>
        @endforeach

        <div class="field">
            <label><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $section?->is_active ?? true))> Shown on the homepage</label>
        </div>

        <button type="submit" class="go">{{ $editing ? 'Save section' : 'Add section' }}</button>
        <a href="{{ route('admin.content.home.index') }}" class="btn">Cancel</a>
    </form>
</x-admin.layout>
