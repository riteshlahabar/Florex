{{--
    One named config field of a homepage section, half width; long text and
    HTML take the whole row. $key, $field, $values, $categoryChoices from the form.
--}}
@php
    [$label, $kind] = $field;
    $errorKey = "config.{$key}";
    $value = old("config.{$key}", $values[$key] ?? null);
    $required = in_array($kind, ['carousel', 'testimonials', 'seconds'], true);
    $col = in_array($kind, ['html', 'textarea', 'categories'], true) ? 'col-12' : 'col-md-6';
@endphp
<x-admin.field :name="$kind === 'categories' ? $errorKey.'*' : $errorKey" :id="$errorKey" :label="$label" :required="$required" :help="$field[2] ?? null" :col="$col">
    @if ($kind === 'categories')
        {{-- Ticked ones first, in the order they show on the home page (CategoryChoices). --}}
        <div id="{{ $errorKey }}" class="border b-r-10 p-2 overflow-auto" style="max-height: 260px" role="group"
             aria-label="{{ $label }}" aria-describedby="{{ $errorKey }}-error" data-category-choices>
            @forelse ($categoryChoices['options'] as $option)
                @php($boxId = 'category-'.$key.'-'.$option['id'])
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="{{ $boxId }}" name="config[{{ $key }}][]" value="{{ $option['id'] }}"
                           @checked(in_array($option['id'], $categoryChoices['checked'], true))>
                    <label class="form-check-label" for="{{ $boxId }}">
                        {{ $option['name'] }}
                        @unless ($option['active'])<span class="badge badge-light-secondary ms-1">Off</span>@endunless
                    </label>
                </div>
            @empty
                <span class="f-light">No categories yet.</span>
            @endforelse
        </div>
    @elseif (in_array($kind, ['carousel', 'testimonials'], true))
        <select id="{{ $errorKey }}" class="form-select" name="config[{{ $key }}]" required aria-describedby="{{ $errorKey }}-error"
                aria-invalid="{{ $errors->has($errorKey) ? 'true' : 'false' }}">
            @foreach ($kind === 'carousel'
                ? ['featured' => 'Featured flowers', 'newest' => 'Newest flowers', 'offer' => 'Flowers on offer', 'manual' => 'Hand-picked', 'category' => 'From categories']
                : ['auto_by_rating' => 'Best-rated reviews', 'manual' => 'Hand-picked reviews'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected($value === $option)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    @elseif ($kind === 'seconds')
        <input id="{{ $errorKey }}" class="form-control" type="number" name="config[{{ $key }}]" required
               min="{{ \Florex\Content\Support\HomeSectionFields::MIN_SECONDS }}" max="{{ \Florex\Content\Support\HomeSectionFields::MAX_SECONDS }}" step="1"
               value="{{ $value ?? \Florex\Content\Support\HomeSectionFields::DEFAULT_SECONDS }}"
               aria-invalid="{{ $errors->has($errorKey) ? 'true' : 'false' }}" aria-describedby="{{ $errorKey }}-error">
    @elseif ($kind === 'image')
        <div class="d-flex align-items-start gap-3" data-image-upload>
            <img src="{{ $value ? asset($value) : '' }}" alt="" width="120" height="90" data-preview
                 class="b-r-10 border object-fit-cover @if (! $value) d-none @endif">
            <div class="flex-grow-1" data-invalid="{{ $errors->has('image_files.'.$key) ? 'true' : 'false' }}">
                <input id="{{ $errorKey }}" class="form-control" type="file" name="image_files[{{ $key }}]"
                       accept="image/jpeg,image/png,image/webp" aria-describedby="image_files.{{ $key }}-error">
                @error('image_files.'.$key)
                    <div class="invalid-feedback d-block" id="image_files.{{ $key }}-error" role="alert">{{ $message }}</div>
                @enderror
                <div class="form-text">{{ \App\Support\Images\ImageStore::HELP }}</div>
                @if ($value)
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" id="remove_images_{{ $key }}" name="remove_images[{{ $key }}]" value="1">
                        <label class="form-check-label" for="remove_images_{{ $key }}">Remove this image</label>
                    </div>
                @endif
            </div>
        </div>
    @elseif (in_array($kind, ['textarea', 'html'], true))
        <textarea id="{{ $errorKey }}" name="config[{{ $key }}]" rows="{{ $kind === 'html' ? 12 : 4 }}"
                  @class(['form-control', 'font-monospace' => $kind === 'html'])
                  aria-invalid="{{ $errors->has($errorKey) ? 'true' : 'false' }}" aria-describedby="{{ $errorKey }}-error">{{ $value }}</textarea>
    @else
        <input id="{{ $errorKey }}" class="form-control" name="config[{{ $key }}]" value="{{ is_array($value) ? '' : $value }}"
               @if ($kind === 'int') inputmode="numeric" @endif
               aria-invalid="{{ $errors->has($errorKey) ? 'true' : 'false' }}" aria-describedby="{{ $errorKey }}-error">
    @endif
</x-admin.field>
