<x-admin.layout :title="'Message from '.$submission->name" :heading="$submission->topic"
                :breadcrumbs="['Customers' => null, 'Messages' => route('admin.customers.messages.index'), $submission->topic => null]">
    <div class="row">
        <div class="col-xl-8">
            <x-admin.card :title="$submission->topic" body-class="text-break">
                <x-slot:sub>
                    From {{ $submission->name }} &middot; <code>{{ $submission->contact }}</code>
                    &middot; {{ \App\Support\Dates::dateTime($submission->created_at) }}
                    @if ($submission->order_number)
                        &middot; order <code>{{ $submission->order_number }}</code>
                    @endif
                </x-slot:sub>

                {{-- pre-line keeps the customer's own line breaks; Bootstrap has no utility for it. --}}
                <p class="mb-0" style="white-space:pre-line">{{ $submission->message }}</p>
            </x-admin.card>
        </div>

        <div class="col-xl-4">
            <x-admin.card>
                <p class="f-light">
                    State: <strong>{{ $submission->status->label() }}</strong>
                    @if ($submission->handler)
                        &middot; {{ $submission->handler->name }}, {{ \App\Support\Dates::dateTime($submission->handled_at) }}
                    @endif
                </p>

                @if (auth('admin')->user()?->can('customers.manage'))
                    <form novalidate method="POST" action="{{ route('admin.customers.messages.update', $submission) }}" class="theme-form">
                        @csrf
                        @method('PATCH')
                        <div class="row g-3">
                            <x-admin.field name="status" label="Move to" :required="true" col="col-12">
                                <select id="status" class="form-select" name="status" required aria-describedby="status-error"
                                        aria-invalid="{{ $errors->has('status') ? 'true' : 'false' }}">
                                    @foreach (\Florex\Content\Enums\ContactSubmissionStatus::cases() as $state)
                                        <option value="{{ $state->value }}" @selected(old('status', $submission->status->value) === $state->value)>{{ $state->label() }}</option>
                                    @endforeach
                                </select>
                            </x-admin.field>
                        </div>
                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary">Save</button>
                        </div>
                    </form>
                @endif
            </x-admin.card>
        </div>
    </div>
</x-admin.layout>
