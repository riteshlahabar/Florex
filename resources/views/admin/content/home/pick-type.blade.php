<x-admin.layout title="Add a homepage section">
    <h1>Add a homepage section</h1>
    <p class="sub">Choose what kind of section to add. Its settings depend on the kind.</p>

    <div class="cards">
        @foreach ($types as $type)
            <a class="card" href="{{ route('admin.content.home.create', ['type' => $type->value]) }}">
                <strong>{{ $type->label() }}</strong>
            </a>
        @endforeach
    </div>
</x-admin.layout>
