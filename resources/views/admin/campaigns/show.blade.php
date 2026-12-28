{{-- One campaign: what it says, how far it is, and Send. $audience is null once there is nothing left to send. --}}
@php
    use App\Support\Dates;
    use Florex\Notifications\Enums\CampaignStatus;
    use Florex\Notifications\Support\CampaignChannels;

    $isDraft = $campaign->status === CampaignStatus::Draft;
    $people = $audience.' '.\Illuminate\Support\Str::plural('customer', (int) $audience);
@endphp

<x-admin.layout title="Campaign" :heading="$campaign->title"
                :breadcrumbs="['Promotions' => null, 'Campaigns' => route('admin.campaigns.index'), $campaign->title => null]">
    <div class="row">
        <div class="col-xl-7">
            <x-admin.card :title="$campaign->title" body-class="text-break">
                <x-slot:sub>
                    <span class="badge {{ $campaign->status->badge() }}">{{ $campaign->status->label() }}</span>
                    @if ($campaign->started_at) &middot; {{ Dates::dateTime($campaign->started_at) }} &middot; {{ $campaign->sentBy?->name }} @endif
                </x-slot:sub>

                {{-- pre-line keeps the line breaks staff typed; Bootstrap has no utility for it. --}}
                <p style="white-space:pre-line">{{ $campaign->message }}</p>
                <p class="f-light mb-0">Email adds an unsubscribe link by itself.</p>

                @if ($campaign->status->canBeSent())
                    <div class="d-flex flex-wrap gap-2 mt-4">
                        <form novalidate method="POST" action="{{ route('admin.campaigns.send', $campaign) }}"
                              onsubmit="return confirm({{ Illuminate\Support\Js::from($isDraft ? "Send this to {$people} now? It cannot be taken back." : 'Send it to the customers who have not had it yet?') }});">
                            @csrf
                            <button type="submit" class="btn btn-success" @disabled($audience === 0)>{{ $isDraft ? 'Send to '.$people : 'Send the rest' }}</button>
                        </form>
                        @if ($isDraft)
                            <a href="{{ route('admin.campaigns.edit', $campaign) }}" class="btn btn-outline-primary">Edit</a>
                        @endif
                    </div>
                    @if ($audience === 0)
                        <p class="f-light mt-2 mb-0">No approved customer has asked for offers this way yet.</p>
                    @endif
                @endif
            </x-admin.card>
        </div>

        <div class="col-xl-5">
            <x-admin.card title="How far it is" sub="Customers are reached in small groups, a minute apart. Reload the page for new figures.">
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead class="bg-primary">
                            <tr>
                                <th scope="col">Channel</th>
                                <th scope="col" class="text-end">Sent</th>
                                <th scope="col" class="text-end">Waiting</th>
                                <th scope="col" class="text-end">Failed</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($campaign->channels as $channel)
                                <tr>
                                    <td>{{ CampaignChannels::label($channel) }}</td>
                                    <td class="text-end">{{ $counts[$channel->value]['sent'] ?? 0 }}</td>
                                    <td class="text-end">{{ $counts[$channel->value]['queued'] ?? 0 }}</td>
                                    <td class="text-end">{{ $counts[$channel->value]['failed'] ?? 0 }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-admin.card>
        </div>
    </div>
</x-admin.layout>
