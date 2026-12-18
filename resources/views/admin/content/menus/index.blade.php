<x-admin.layout title="Menus" :breadcrumbs="['Content' => null, 'Menus' => null]">
    <x-admin.card title="Menus" sub="The header navigation and the three footer columns. A footer menu's name is its column heading.">
        <div class="row g-3">
            @foreach ($menus as $menu)
                <div class="col-sm-6 col-xl-3">
                    <form method="POST" action="{{ route('admin.content.menus.rename', $menu) }}" class="card mb-0 h-100 border">
                        @csrf
                        @method('PATCH')
                        <div class="card-body">
                            <label class="form-label" for="menu-name-{{ $menu->id }}">{{ $menu->location->label() }}</label>
                            <input id="menu-name-{{ $menu->id }}" class="form-control" name="name" value="{{ $menu->name }}" required maxlength="60">
                            <div class="mt-2 d-flex flex-wrap gap-2">
                                <button type="submit" class="btn btn-sm btn-primary">Rename</button>
                                <a href="{{ route('admin.content.menus.create', ['menu' => $menu->id]) }}" class="btn btn-sm btn-outline-primary">Add a link</a>
                            </div>
                        </div>
                    </form>
                </div>
            @endforeach
        </div>
    </x-admin.card>

    <x-admin.import-form
        :action="route('admin.content.menus.import')"
        :headings="\Florex\Content\Http\Livewire\Admin\MenuItemsTable::HEADINGS"
        matched-on="Menu, Label and Parent"
    />

    <livewire:admin.content.menu-items-table />
</x-admin.layout>
