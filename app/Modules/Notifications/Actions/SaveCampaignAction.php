<?php

declare(strict_types=1);

namespace Florex\Notifications\Actions;

use Florex\Notifications\Enums\CampaignStatus;
use Florex\Notifications\Models\Campaign;
use Florex\Notifications\Repositories\CampaignRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Adds a campaign as a draft, or changes one that is still a draft. What
 * customers were already sent cannot be reworded.
 */
class SaveCampaignAction
{
    public function __construct(private readonly CampaignRepository $campaigns) {}

    /**
     * @param  array<string, mixed>  $attributes
     *
     * @throws ValidationException
     */
    public function handle(?Campaign $campaign, array $attributes): Campaign
    {
        if ($campaign === null) {
            return $this->campaigns->save(null, $attributes);
        }

        return DB::transaction(function () use ($campaign, $attributes): Campaign {
            $locked = $this->campaigns->lockForUpdate((int) $campaign->getKey());

            if ($locked?->status !== CampaignStatus::Draft) {
                throw ValidationException::withMessages(['campaign' => 'This campaign has been sent, so it can no longer be changed.']);
            }

            return $this->campaigns->save($locked, $attributes);
        });
    }
}
