@php($editing = $item !== null)
@php($heading = $editing ? 'Edit '.$item->label : 'Add a menu link')

<x-admin.layout :title="$heading" :breadcrumbs="['Content' => null, 'Menus' => route('admin.content.menus.index'), $heading => null]">
    <form novalidate method="POST" action="{{ $editing ? route('admin.content.menus.update', $item) : route('admin.content.menus.store') }}"
          class="theme-form">
        @csrf
        @if ($editing) @method('PATCH') @endif

        <x-admin.card :title="$heading">
            @if ($editing)
                <x-slot:sub>In the <strong>{{ $menu->name }}</strong> menu.</x-slot:sub>
            @endif

            <div class="row g-3">
                @unless ($editing)
                    <x-admin.field name="menu_id" label="Menu" :required="true" col="col-12">
                        <select id="menu_id" class="form-select" name="menu_id" required aria-describedby="menu_id-error"
                                onchange="window.location='{{ route('admin.content.menus.create') }}?menu='+this.value">
                            @foreach ($menus as $each)
                                <option value="{{ $each->id }}" @selected((int) old('menu_id', $menu?->id) === $each->id)>{{ $each->name }}</option>
                            @endforeach
                        </select>
                    </x-admin.field>
                @endunless

                <x-admin.field name="label" label="Link text" :required="true">
                    <input id="label" class="form-control" name="label" value="{{ old('label', $item?->label) }}" required maxlength="80"
                           aria-invalid="{{ $errors->has('label') ? 'true' : 'false' }}" aria-describedby="label-error">
                </x-admin.field>
                <x-admin.field name="url" label="Goes to" :required="true" help="A page on the site, e.g. /shop or /about.">
                    <input id="url" class="form-control" name="url" value="{{ old('url', $item?->url) }}" required
                           aria-invalid="{{ $errors->has('url') ? 'true' : 'false' }}" aria-describedby="url-error">
                </x-admin.field>

                <x-admin.field name="icon" label="Icon" help="Shown beside the link in the header.">
                    <select id="icon" class="form-select" name="icon" aria-describedby="icon-error"
                            aria-invalid="{{ $errors->has('icon') ? 'true' : 'false' }}">
                        <option value="">No icon</option>
                        @foreach (\Florex\Content\Enums\MenuIcon::cases() as $icon)
                            <option value="{{ $icon->value }}" @selected(old('icon', $item?->icon?->value) === $icon->value)>{{ $icon->label() }}</option>
                        @endforeach
                    </select>
                </x-admin.field>

                <x-admin.field name="parent_id" label="Sits under">
                    <select id="parent_id" class="form-select" name="parent_id" aria-describedby="parent_id-error"
                            aria-invalid="{{ $errors->has('parent_id') ? 'true' : 'false' }}">
                        <option value="">Top level</option>
                        @foreach ($parents as $id => $label)
                            <option value="{{ $id }}" @selected((int) old('parent_id', $item?->parent_id) === $id)>{{ $label }}</option>
                        @endforeach
                    </select>
                </x-admin.field>
                <x-admin.field name="sort_order" label="Order" col="col-md-2">
                    <input id="sort_order" class="form-control" name="sort_order" value="{{ old('sort_order', $item?->sort_order ?? 0) }}" inputmode="numeric"
                           aria-invalid="{{ $errors->has('sort_order') ? 'true' : 'false' }}" aria-describedby="sort_order-error">
                </x-admin.field>

                <div class="col-12">
                    <div class="form-check form-switch">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" id="is_active" type="checkbox" role="switch" name="is_active" value="1" @checked(old('is_active', $item?->is_active ?? true))>
                        <label class="form-check-label" for="is_active">Shown</label>
                    </div>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary">{{ $editing ? 'Save link' : 'Add link' }}</button>
                <a href="{{ route('admin.content.menus.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </x-admin.card>
    </form>
</x-admin.layout>
