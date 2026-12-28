{{-- Staff's decision on a customer, and every decision made before it. --}}
@if (! $customer->isDeleted() && auth('admin')->user()?->can('customers.manage'))
    <form novalidate method="POST" action="{{ route('admin.customers.approval', $customer) }}">
        @csrf
        <div class="row g-3">
            <x-admin.field name="approval_note" label="Message to the customer" col="col-12"
                           help="Needed when you ask for information. Optional otherwise.">
                <textarea class="form-control @error('approval_note') is-invalid @enderror" id="approval_note" name="approval_note"
                          rows="3" maxlength="500">{{ old('approval_note') }}</textarea>
            </x-admin.field>
        </div>
        @error('approval_status')<div class="invalid-feedback d-block" role="alert">{{ $message }}</div>@enderror
        <div class="d-flex flex-wrap gap-2 mt-3">
            @foreach ($customer->approval_status->staffChoices() as $value => $label)
                <button type="submit" name="approval_status" value="{{ $value }}" @class([
                    'btn',
                    'btn-success' => $value === 'approved',
                    'btn-outline-primary' => $value === 'info_requested',
                    'btn-outline-danger' => in_array($value, ['rejected', 'suspended'], true),
                ])>{{ $label }}</button>
            @endforeach
        </div>
    </form>
@endif

@foreach ($customer->approvals as $change)
    <p class="mt-3 mb-0">
        <strong>{{ $change->to_status->label() }}</strong>
        <span class="f-light">
            {{ \App\Support\Dates::dateTime($change->created_at) }}
            &middot; {{ $change->admin_user_id === null ? 'by the customer' : ($change->adminUser?->name ?? 'a former staff member') }}
        </span>
        @if ($change->note)<br>{{ $change->note }}@endif
    </p>
@endforeach
