{{--
    Accepting a new order (rule 5), once per page: opened by "Confirm order" on
    the dashboard's New orders card and in the All orders three-dots menu. The
    opener's data-order-key is the order id (the confirm route binds the id).
    Saying no is the cancel popup in admin.orders.modals.actions.
--}}
@php($confirm = \App\Support\Admin\FormState::for('order-confirm-modal'))

<x-admin.modal-form id="order-confirm-modal" title="Confirm order" :state="$confirm" submit="Confirm order" submit-class="btn-success" dismiss="Not now"
                    :action-template="route('admin.orders.confirm', '__ORDER__')">
    @if ($confirm->errors()->any())
        <div class="alert alert-light-danger txt-danger" role="alert">{{ $confirm->errors()->first() }}</div>
    @endif
    <p class="mb-0">Confirm order <strong data-fill="orderNumber"></strong>? Stock will be deducted and the customer is told the order is accepted.</p>
</x-admin.modal-form>
