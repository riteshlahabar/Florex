<?php

declare(strict_types=1);

namespace Florex\Notifications\Actions;

use Florex\Notifications\Enums\CampaignStatus;
use Florex\Notifications\Models\Campaign;
use Florex\Notifications\Repositories\CampaignRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Deletes a draft. A campaign that was sent stays: it is the record of what
 * customers were told, and its counts hang on it.
 */
class DeleteCampaignAction
{
    public function __construct(private readonly CampaignRepository $campaigns) {}

    /**
     * @throws ValidationException
     */
    public function handle(Campaign $campaign): void
    {
        DB::transaction(function () use ($campaign): void {
            $locked = $this->campaigns->lockForUpdate((int) $campaign->getKey());

            if ($locked === null) {
                return;
            }

            if ($locked->status !== CampaignStatus::Draft) {
                throw ValidationException::withMessages(['campaign' => 'This campaign has been sent, so it is kept as a record.']);
            }

            $this->campaigns->delete($locked);
        });
    }
}
