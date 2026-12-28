@php
    use Florex\Notifications\Support\CampaignChannels;

    $editing = $campaign !== null;
    $heading = $editing ? 'Edit campaign' : 'Write a campaign';
    $chosen = (array) old('channels', $campaign?->channels->map(fn ($channel) => $channel->value)->all() ?? []);
@endphp

<x-admin.layout :title="$heading" :breadcrumbs="['Promotions' => null, 'Campaigns' => route('admin.campaigns.index'), $heading => null]">
    <form novalidate method="POST" action="{{ $editing ? route('admin.campaigns.update', $campaign) : route('admin.campaigns.store') }}" class="theme-form">
        @csrf
        @if ($editing) @method('PATCH') @endif

        <x-admin.card :title="$heading" sub="It is saved as a draft. Nothing is sent until you press Send on the next page.">
            <div class="row g-3">
                <x-admin.field name="title" label="Title" :required="true" col="col-12" help="The subject of the email and the heading of the push message.">
                    <input id="title" class="form-control" name="title" value="{{ old('title', $campaign?->title) }}" required maxlength="120"
                           aria-invalid="{{ $errors->has('title') ? 'true' : 'false' }}" aria-describedby="title-error">
                </x-admin.field>
                <x-admin.field name="message" label="Message" :required="true" col="col-12" help="Plain text. Phones show only the first lines of a push message.">
                    <textarea id="message" class="form-control" name="message" rows="6" required maxlength="1000"
                              aria-invalid="{{ $errors->has('message') ? 'true' : 'false' }}" aria-describedby="message-error">{{ old('message', $campaign?->message) }}</textarea>
                </x-admin.field>
                <x-admin.field name="channels" id="channels-{{ array_key_first(CampaignChannels::options()) }}" label="Send by" :required="true" col="col-12"
                               help="Each customer gets it only in the ways they said yes to.">
                    @foreach (CampaignChannels::options() as $value => $label)
                        <div class="form-check">
                            <input class="form-check-input" id="channels-{{ $value }}" type="checkbox" name="channels[]" value="{{ $value }}" @checked(in_array($value, $chosen, true))
                                   aria-invalid="{{ $errors->has('channels') ? 'true' : 'false' }}">
                            <label class="form-check-label" for="channels-{{ $value }}">{{ $label }}</label>
                        </div>
                    @endforeach
                </x-admin.field>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-success">Save draft</button>
                <a href="{{ $editing ? route('admin.campaigns.show', $campaign) : route('admin.campaigns.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </x-admin.card>
    </form>
</x-admin.layout>
