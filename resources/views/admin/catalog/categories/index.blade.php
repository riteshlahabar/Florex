<x-admin.layout title="Categories">
    <h1>Categories</h1>
    <p class="sub">
        The shop navigation. Every product belongs to a category, and a category page
        includes its sub-categories' products &mdash; so switching a parent off takes its
        children out of the shop with it.
    </p>

    <p>
        <a href="{{ route('admin.catalog.categories.create') }}" class="btn brand">Add a category</a>
    </p>

    <livewire:admin.catalog.categories-table />
</x-admin.layout>
