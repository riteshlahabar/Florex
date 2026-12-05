<x-admin.layout title="Menus">
    <h1>Menus</h1>
    <p class="sub">The header navigation and the three footer columns. A footer menu's name is its column heading.</p>

    <div class="cards">
        @foreach ($menus as $menu)
            <form method="POST" action="{{ route('admin.content.menus.rename', $menu) }}" class="card">
                @csrf
                @method('PATCH')
                <label for="menu-name-{{ $menu->id }}">{{ $menu->location->value }}</label>
                <input id="menu-name-{{ $menu->id }}" name="name" value="{{ $menu->name }}" required maxlength="60">
                <p style="margin:8px 0 0">
                    <button type="submit">Rename</button>
                    <a href="{{ route('admin.content.menus.create', ['menu' => $menu->id]) }}" class="btn">Add a link</a>
                </p>
            </form>
        @endforeach
    </div>

    <x-admin.import-form
        :action="route('admin.content.menus.import')"
        :headings="\Florex\Content\Http\Livewire\Admin\MenuItemsTable::HEADINGS"
        matched-on="Menu, Label and Parent"
    />

    <livewire:admin.content.menu-items-table />
</x-admin.layout>
