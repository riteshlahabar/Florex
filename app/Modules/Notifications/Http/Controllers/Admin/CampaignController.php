<?php

declare(strict_types=1);

namespace Florex\Notifications\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Notifications\Actions\DeleteCampaignAction;
use Florex\Notifications\Actions\SaveCampaignAction;
use Florex\Notifications\Actions\SendCampaignAction;
use Florex\Notifications\Enums\CampaignStatus;
use Florex\Notifications\Http\Requests\Admin\CampaignRequest;
use Florex\Notifications\Models\Campaign;
use Florex\Notifications\Repositories\CampaignAudienceRepository;
use Florex\Notifications\Repositories\CampaignRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Messages to the customers who asked for offers: write a draft, look at it and
 * at how many it reaches, then send.
 */
final class CampaignController extends Controller
{
    public function index(): View
    {
        return view('admin.campaigns.index');
    }

    public function create(): View
    {
        return view('admin.campaigns.form', ['campaign' => null]);
    }

    public function store(CampaignRequest $request, SaveCampaignAction $save): RedirectResponse
    {
        $campaign = $save->handle(null, $request->campaignAttributes());

        return redirect()->route('admin.campaigns.show', $campaign)->with('status', 'Draft saved. Check it, then send it.');
    }

    public function show(Campaign $campaign, CampaignRepository $campaigns, CampaignAudienceRepository $audience): View
    {
        return view('admin.campaigns.show', [
            'campaign' => $campaign->load('sentBy:id,name'),
            'counts' => $campaigns->counts((int) $campaign->getKey()),
            'audience' => $campaign->status->canBeSent() ? $audience->count($campaign->channels->all()) : null,
        ]);
    }

    public function edit(Campaign $campaign): View|RedirectResponse
    {
        return $campaign->status === CampaignStatus::Draft
            ? view('admin.campaigns.form', ['campaign' => $campaign])
            : redirect()->route('admin.campaigns.show', $campaign);
    }

    public function update(CampaignRequest $request, Campaign $campaign, SaveCampaignAction $save): RedirectResponse
    {
        $save->handle($campaign, $request->campaignAttributes());

        return redirect()->route('admin.campaigns.show', $campaign)->with('status', 'Draft saved. Check it, then send it.');
    }

    public function send(Request $request, Campaign $campaign, SendCampaignAction $send): RedirectResponse
    {
        $send->handle($campaign, (int) $request->user('admin')?->getAuthIdentifier());

        return redirect()->route('admin.campaigns.show', $campaign)->with('status', 'The campaign is on its way. This page shows how far it is.');
    }

    public function destroy(Campaign $campaign, DeleteCampaignAction $delete): RedirectResponse
    {
        $delete->handle($campaign);

        return redirect()->route('admin.campaigns.index')->with('status', 'Campaign deleted.');
    }
}
