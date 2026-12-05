<x-admin.layout :title="'Message from '.$submission->name">
    <p class="sub"><a href="{{ route('admin.customers.messages.index') }}">&larr; All messages</a></p>

    <h1>{{ $submission->topic }}</h1>
    <p class="sub">
        From {{ $submission->name }} &middot; <span class="mono">{{ $submission->contact }}</span>
        &middot; {{ \App\Support\Dates::dateTime($submission->created_at) }}
        @if ($submission->order_number)
            &middot; order <span class="mono">{{ $submission->order_number }}</span>
        @endif
    </p>

    <div class="card" style="white-space:pre-line;margin-bottom:24px">{{ $submission->message }}</div>

    <p class="sub">
        State: <strong>{{ $submission->status->label() }}</strong>
        @if ($submission->handler)
            &middot; {{ $submission->handler->name }}, {{ \App\Support\Dates::dateTime($submission->handled_at) }}
        @endif
    </p>

    @if (auth('admin')->user()?->can('customers.manage'))
        <form method="POST" action="{{ route('admin.customers.messages.update', $submission) }}" class="card" style="max-width:420px">
            @csrf
            @method('PATCH')
            <x-admin.field name="status" label="Move to" :required="true">
                <select id="status" name="status" required aria-describedby="status-error"
                        aria-invalid="{{ $errors->has('status') ? 'true' : 'false' }}">
                    @foreach (\Florex\Content\Enums\ContactSubmissionStatus::cases() as $state)
                        <option value="{{ $state->value }}" @selected(old('status', $submission->status->value) === $state->value)>{{ $state->label() }}</option>
                    @endforeach
                </select>
            </x-admin.field>
            <button type="submit" class="btn brand">Save</button>
        </form>
    @endif
</x-admin.layout>
