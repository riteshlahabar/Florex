@php($editing = $item !== null)

<x-admin.layout :title="$editing ? 'Edit '.$item->label : 'Add a menu link'">
    <h1>{{ $editing ? 'Edit '.$item->label : 'Add a menu link' }}</h1>

    <form method="POST" action="{{ $editing ? route('admin.content.menus.update', $item) : route('admin.content.menus.store') }}"
          class="card" style="max-width:760px">
        @csrf
        @if ($editing) @method('PATCH') @endif

        @unless ($editing)
            <x-admin.field name="menu_id" label="Menu" :required="true">
                <select id="menu_id" name="menu_id" required aria-describedby="menu_id-error"
                        onchange="window.location='{{ route('admin.content.menus.create') }}?menu='+this.value">
                    @foreach ($menus as $each)
                        <option value="{{ $each->id }}" @selected((int) old('menu_id', $menu?->id) === $each->id)>{{ $each->name }}</option>
                    @endforeach
                </select>
            </x-admin.field>
        @else
            <p class="sub">In the <strong>{{ $menu->name }}</strong> menu.</p>
        @endunless

        <div class="row">
            <x-admin.field name="label" label="Link text" :required="true">
                <input id="label" name="label" value="{{ old('label', $item?->label) }}" required maxlength="80"
                       aria-invalid="{{ $errors->has('label') ? 'true' : 'false' }}" aria-describedby="label-error">
            </x-admin.field>
            <x-admin.field name="url" label="Goes to" :required="true" help="A page on the site, e.g. /shop or /about.">
                <input id="url" name="url" value="{{ old('url', $item?->url) }}" required
                       aria-invalid="{{ $errors->has('url') ? 'true' : 'false' }}" aria-describedby="url-error">
            </x-admin.field>
        </div>

        <div class="row">
            <x-admin.field name="parent_id" label="Sits under">
                <select id="parent_id" name="parent_id" aria-describedby="parent_id-error"
                        aria-invalid="{{ $errors->has('parent_id') ? 'true' : 'false' }}">
                    <option value="">Top level</option>
                    @foreach ($parents as $id => $label)
                        <option value="{{ $id }}" @selected((int) old('parent_id', $item?->parent_id) === $id)>{{ $label }}</option>
                    @endforeach
                </select>
            </x-admin.field>
            <x-admin.field name="sort_order" label="Order" width="120px">
                <input id="sort_order" name="sort_order" value="{{ old('sort_order', $item?->sort_order ?? 0) }}" inputmode="numeric"
                       aria-invalid="{{ $errors->has('sort_order') ? 'true' : 'false' }}" aria-describedby="sort_order-error">
            </x-admin.field>
        </div>

        <div class="field">
            <label><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $item?->is_active ?? true))> Shown</label>
        </div>

        <button type="submit" class="go">{{ $editing ? 'Save link' : 'Add link' }}</button>
        <a href="{{ route('admin.content.menus.index') }}" class="btn">Cancel</a>
    </form>
</x-admin.layout>
