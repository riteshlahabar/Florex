<x-admin.layout title="Add a homepage section" :breadcrumbs="['Content' => null, 'Homepage' => route('admin.content.home.index'), 'Add a homepage section' => null]">
    <x-admin.card title="Add a homepage section" sub="Choose what kind of section to add. Its settings depend on the kind.">
        <div class="row g-3">
            @foreach ($types as $type)
                <div class="col-sm-6 col-lg-4">
                    <a class="card mb-0 h-100 border text-reset" href="{{ route('admin.content.home.create', ['type' => $type->value]) }}">
                        <div class="card-body">
                            <strong>{{ $type->label() }}</strong>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    </x-admin.card>
</x-admin.layout>
