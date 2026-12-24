{{-- Why prices and ordering are closed to this customer, on their account pages. Nothing once approved. --}}
@props(['customer'])
@php($status = $customer->approval_status)

@if ($status !== \Florex\Customers\Enums\ApprovalStatus::Approved)
    <div class="notice approval-notice" role="status">
        <b>{{ $status->label() }}</b><br>
        {{ $status->customerMessage() }}
        @if (filled($customer->approval_note))
            <br><b>Message from FLOREX:</b> {{ $customer->approval_note }}
        @endif
        <br>
        @if ($status === \Florex\Customers\Enums\ApprovalStatus::InfoRequested)
            <a href="{{ route('account.profile') }}">Update your account details &rarr;</a>
        @elseif ($status !== \Florex\Customers\Enums\ApprovalStatus::Pending)
            <a href="{{ route('contact') }}">Contact FLOREX &rarr;</a>
        @endif
    </div>
@endif
