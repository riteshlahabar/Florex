<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications;

use Florex\Notifications\Support\ErrorSummary;
use Tests\TestCase;
use Throwable;

/**
 * What an error email names. Two broken pages must not count as one error, or
 * staff hear nothing of the second for six hours.
 */
class ErrorSummaryTest extends TestCase
{
    public function test_an_error_in_a_page_names_its_own_view(): void
    {
        $campaign = $this->errorIn('admin.campaigns.show');
        $unsubscribe = $this->errorIn('storefront.unsubscribe');

        $this->assertStringStartsWith('resources/views/admin/campaigns/show.blade.php:', $campaign->place);
        $this->assertStringStartsWith('resources/views/storefront/unsubscribe.blade.php:', $unsubscribe->place);
        $this->assertNotSame($campaign->group(), $unsubscribe->group());
    }

    /**
     * Shown without its variables, so it breaks.
     */
    private function errorIn(string $view): ErrorSummary
    {
        try {
            view($view)->render();
        } catch (Throwable $e) {
            return ErrorSummary::of($e);
        }

        $this->fail("{$view} did not break.");
    }
}
