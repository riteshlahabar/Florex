{{--
    A small Bootstrap popup holding one order action's form. Rendered once per
    page; the button that opens it names the order (data-order-key /
    data-order-number) and public/admin/js/order-actions.js fills the form's
    action from $actionTemplate, swapping __ORDER__ for that key.

    After a failed submit the page reopens this popup with its errors inline:
    FormState tells it apart from the page's other popups, and the order it was
    for comes back through the hidden _order / _number inputs (checked here).

    $id             the modal's id, also its FormState id
    $title          heading; a [data-fill="title"] span when the opener sets it
    $actionTemplate route(...) with '__ORDER__' in place of the order key
    $submit         the submit button's text
    $submitClass    the submit button's colour class
    $dismiss        the close button's text
--}}
@props(['id', 'title', 'actionTemplate', 'submit', 'submitClass' => 'btn-primary', 'dismiss' => 'Cancel', 'state'])

@php
    $reopenKey = (string) $state->old('_order', '');
    $reopenNumber = (string) $state->old('_number', '');
    $reopen = $state->errors()->any() && preg_match('/^(FX)?\d+$/', $reopenKey) === 1;
    $number = preg_match('/^FX\d+$/', $reopenNumber) === 1 ? $reopenNumber : '';
@endphp

<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}-title" aria-hidden="true"
     data-order-modal data-reopen="{{ $reopen ? 'true' : 'false' }}">
    <div class="modal-dialog modal-dialog-centered">
        <form novalidate method="POST" class="modal-content theme-form"
              action="{{ $reopen ? str_replace('__ORDER__', $reopenKey, $actionTemplate) : '' }}"
              data-action-template="{{ $actionTemplate }}">
            @csrf
            {{ $state->marker() }}
            <input type="hidden" name="_order" value="{{ $reopen ? $reopenKey : '' }}">
            <input type="hidden" name="_number" value="{{ $number }}">

            <div class="modal-header">
                <h5 class="modal-title" id="{{ $id }}-title">
                    <span data-fill="title">{{ $title }}</span> <span data-fill="orderNumber">{{ $number }}</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                {{ $slot }}
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ $dismiss }}</button>
                <button type="submit" class="btn {{ $submitClass }}" data-fill="submitLabel">{{ $submit }}</button>
            </div>
        </form>
    </div>
</div>
