{{--
    Add / edit a homepage section, in two columns. No order field: a new
    section goes last and the list's arrows move it. A banner slider uploads
    its own banners (banners-field); the other types get their named fields.
--}}
@php
    $editing = $section !== null;
    $heading = ($editing ? 'Edit' : 'Add').' '.strtolower($type->label());
    $isSlider = $type === \Florex\Content\Enums\HomeSectionType::HeroSlider;
@endphp

<x-admin.layout :title="($editing ? 'Edit ' : 'Add ').$type->label()" :heading="$heading"
                :breadcrumbs="['Content' => null, 'Homepage' => route('admin.content.home.index'), $heading => null]">
    <form novalidate method="POST" action="{{ $editing ? route('admin.content.home.update', $section) : route('admin.content.home.store') }}"
          class="theme-form" enctype="multipart/form-data">
        @csrf
        @if ($editing)
            @method('PATCH')
        @else
            <input type="hidden" name="type" value="{{ $type->value }}">
        @endif

        <x-admin.card :title="$heading">
            <div class="row g-3">
                <x-admin.field name="title" label="Title" col="col-md-6">
                    <input id="title" class="form-control" name="title" value="{{ old('title', $section?->title) }}" maxlength="255"
                           aria-invalid="{{ $errors->has('title') ? 'true' : 'false' }}" aria-describedby="title-error">
                </x-admin.field>
                <x-admin.field name="subtitle" label="Subtitle" col="col-md-6">
                    <input id="subtitle" class="form-control" name="subtitle" value="{{ old('subtitle', $section?->subtitle) }}" maxlength="255"
                           aria-invalid="{{ $errors->has('subtitle') ? 'true' : 'false' }}" aria-describedby="subtitle-error">
                </x-admin.field>

                @if ($isSlider)
                    @include('admin.content.home.banners-field')
                @endif

                @foreach ($fields as $key => $field)
                    @if ($field[1] === 'catalog')
                        {{-- Products shown, Categories and Products: the shared searchable picker. --}}
                        <div class="col-12">
                            <livewire:admin.content.home-carousel-picker :section="$section" />
                        </div>
                    @else
                        @include('admin.content.home.config-field')
                    @endif
                @endforeach

                @if ($type === \Florex\Content\Enums\HomeSectionType::FaqList)
                    @include('admin.content.home.faqs-field')
                @endif

                <div class="col-md-6 d-flex align-items-end">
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

    @if ($isSlider)
        <script src="{{ asset('admin/js/home-banners.js') }}?v={{ filemtime(public_path('admin/js/home-banners.js')) }}" defer></script>
        <script src="{{ asset('admin/js/home-banner-cards.js') }}?v={{ filemtime(public_path('admin/js/home-banner-cards.js')) }}" defer></script>
        <script src="{{ asset('admin/js/banner-link-picker.js') }}?v={{ filemtime(public_path('admin/js/banner-link-picker.js')) }}" defer></script>
    @endif
</x-admin.layout>
