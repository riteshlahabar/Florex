{{--
    The Active / Inactive switch in a list row. Changing it posts the toggle.

    $action  the toggle route
    $id      unique on the page
    $active  the saved state
    $name    the record's name, for screen readers
--}}
@props(['action', 'id', 'active', 'name'])

<form novalidate method="POST" action="{{ $action }}">
    @csrf
    <div class="form-check form-switch row-toggle">
        <input class="form-check-input" id="{{ $id }}" type="checkbox" role="switch" autocomplete="off"
               aria-label="{{ $name }} is active" onchange="this.form.submit()" @checked($active)>
        <label class="form-check-label" for="{{ $id }}">{{ $active ? 'Active' : 'Inactive' }}</label>
    </div>
</form>
