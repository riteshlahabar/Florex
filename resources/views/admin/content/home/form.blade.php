@php
    $editing = $section !== null;
    $heading = ($editing ? 'Edit' : 'Add').' '.strtolower($type->label());
@endphp

<x-admin.layout :title="($editing ? 'Edit ' : 'Add ').$type->label()" :heading="$heading"
                :breadcrumbs="['Content' => null, 'Homepage' => route('admin.content.home.index'), $heading => null]">
    <form method="POST" action="{{ $editing ? route('admin.content.home.update', $section) : route('admin.content.home.store') }}"
          class="theme-form" enctype="multipart/form-data">
        @csrf
        @if ($editing)
            @method('PATCH')
        @else
            <input type="hidden" name="type" value="{{ $type->value }}">
        @endif

        <x-admin.card :title="$heading">
            <div class="row g-3">
                <x-admin.field name="title" label="Title" col="col-md-5">
                    <input id="title" class="form-control" name="title" value="{{ old('title', $section?->title) }}" aria-describedby="title-error">
                </x-admin.field>
                <x-admin.field name="subtitle" label="Subtitle" col="col-md-5">
                    <input id="subtitle" class="form-control" name="subtitle" value="{{ old('subtitle', $section?->subtitle) }}" aria-describedby="subtitle-error">
                </x-admin.field>
                <x-admin.field name="sort_order" label="Order" col="col-md-2">
                    <input id="sort_order" class="form-control" name="sort_order" value="{{ old('sort_order', $section?->sort_order ?? 0) }}" inputmode="numeric"
                           aria-invalid="{{ $errors->has('sort_order') ? 'true' : 'false' }}" aria-describedby="sort_order-error">
                </x-admin.field>

                @foreach ($fields as $key => $field)
                    @php
                        [$label, $kind] = $field;
                        $errorKey = "config.{$key}";
                        $value = old("config.{$key}", $values[$key] ?? null);
                        $required = in_array($kind, ['carousel', 'testimonials'], true);
                    @endphp
                    <x-admin.field :name="$errorKey" :label="$label" :required="$required" :help="$field[2] ?? null" col="col-12">
                        @if (in_array($kind, ['banners', 'categories'], true))
                            <select id="{{ $errorKey }}" class="form-select" name="config[{{ $key }}][]" multiple size="6" aria-describedby="{{ $errorKey }}-error">
                                @foreach ($kind === 'banners' ? $banners : $categories as $id => $name)
                                    <option value="{{ $id }}" @selected(in_array($id, array_map('intval', (array) $value), true))>{{ $name }}</option>
                                @endforeach
                            </select>
                        @elseif (in_array($kind, ['carousel', 'testimonials'], true))
                            <select id="{{ $errorKey }}" class="form-select" name="config[{{ $key }}]" required aria-describedby="{{ $errorKey }}-error"
                                    aria-invalid="{{ $errors->has($errorKey) ? 'true' : 'false' }}">
                                @foreach ($kind === 'carousel'
                                    ? ['featured' => 'Featured flowers', 'newest' => 'Newest flowers', 'offer' => 'Flowers on offer', 'manual' => 'Hand-picked', 'category' => 'From categories']
                                    : ['auto_by_rating' => 'Best-rated reviews', 'manual' => 'Hand-picked reviews'] as $option => $optionLabel)
                                    <option value="{{ $option }}" @selected($value === $option)>{{ $optionLabel }}</option>
                                @endforeach
                            </select>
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
                        @elseif (in_array($kind, ['textarea', 'badges', 'html'], true))
                            <textarea id="{{ $errorKey }}" name="config[{{ $key }}]" rows="{{ $kind === 'html' ? 12 : 4 }}"
                                      @class(['form-control', 'font-monospace' => $kind !== 'textarea'])
                                      aria-invalid="{{ $errors->has($errorKey) ? 'true' : 'false' }}" aria-describedby="{{ $errorKey }}-error">{{ $value }}</textarea>
                        @else
                            <input id="{{ $errorKey }}" class="form-control" name="config[{{ $key }}]" value="{{ is_array($value) ? '' : $value }}"
                                   @if ($kind === 'int') inputmode="numeric" @endif
                                   aria-invalid="{{ $errors->has($errorKey) ? 'true' : 'false' }}" aria-describedby="{{ $errorKey }}-error">
                        @endif
                    </x-admin.field>
                @endforeach

                <div class="col-12">
                    <div class="form-check form-switch">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" id="is_active" type="checkbox" role="switch" name="is_active" value="1" @checked(old('is_active', $section?->is_active ?? true))>
                        <label class="form-check-label" for="is_active">Shown on the homepage</label>
                    </div>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary">{{ $editing ? 'Save section' : 'Add section' }}</button>
                <a href="{{ route('admin.content.home.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </x-admin.card>
    </form>
</x-admin.layout>
