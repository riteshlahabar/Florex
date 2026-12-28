<?php

declare(strict_types=1);

namespace Florex\Notifications\Jobs;

use Florex\Notifications\Actions\SendCampaignChunkAction;
use Florex\Notifications\Enums\CampaignStatus;
use Florex\Notifications\Repositories\CampaignRepository;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * One step of a campaign, which then queues the next. Trying again never sends
 * twice; out of tries the campaign reads "Stopped part way" and staff can send
 * the rest.
 */
class SendCampaignChunkJob implements ShouldQueue
{
    use Queueable;

    private const int PAUSE_SECONDS = 60;

    public int $tries = 3;

    public function __construct(
        public readonly int $campaignId,
        public readonly int $afterUserId = 0,
    ) {}

    /**
     * @return array<int, int> seconds
     */
    public function backoff(): array
    {
        return [30, 120];
    }

    public function handle(SendCampaignChunkAction $sendChunk): void
    {
        $lastUserId = $sendChunk->handle($this->campaignId, $this->afterUserId);

        if ($lastUserId !== null) {
            self::dispatch($this->campaignId, $lastUserId)->delay(self::PAUSE_SECONDS);
        }
    }

    public function failed(?Throwable $exception): void
    {
        app(CampaignRepository::class)->finish($this->campaignId, CampaignStatus::Stopped);
    }
}
