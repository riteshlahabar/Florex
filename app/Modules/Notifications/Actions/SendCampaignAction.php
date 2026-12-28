<?php

declare(strict_types=1);

namespace Florex\Notifications\Actions;

use Florex\Notifications\Jobs\SendCampaignChunkJob;
use Florex\Notifications\Models\Campaign;
use Florex\Notifications\Repositories\CampaignAudienceRepository;
use Florex\Notifications\Repositories\CampaignRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Staff send a campaign, or the rest of one that broke off part way. The row is
 * locked, so two clicks start it once; the queue does the sending.
 */
class SendCampaignAction
{
    public function __construct(
        private readonly CampaignRepository $campaigns,
        private readonly CampaignAudienceRepository $audience,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(Campaign $campaign, int $adminId): void
    {
        DB::transaction(function () use ($campaign, $adminId): void {
            $locked = $this->campaigns->lockForUpdate((int) $campaign->getKey());

            if ($locked === null || ! $locked->status->canBeSent()) {
                throw ValidationException::withMessages(['campaign' => 'This campaign has already been sent.']);
            }

            if ($this->audience->count($locked->channels->all()) === 0) {
                throw ValidationException::withMessages(['campaign' => 'No customer has asked for offers this way yet, so there is nobody to send it to.']);
            }

            $this->campaigns->markSending($locked, $adminId);

            SendCampaignChunkJob::dispatch((int) $locked->getKey())->afterCommit();
        });
    }
}
