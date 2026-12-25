<?php

declare(strict_types=1);

namespace Florex\Content\View\Components;

use App\Support\Analytics\AnalyticsEvent;
use App\Support\Seo\JsonLd;
use Florex\Content\Support\GoogleAnalytics;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * `<x-storefront.analytics :events="$events" />` - the consent bar and what
 * public/js/analytics.js needs. Prints nothing until an admin has entered a
 * measurement ID, and nothing on account and sign-in pages.
 */
class Analytics extends Component
{
    /**
     * @param  array<int, AnalyticsEvent|null>  $events  this page's own events
     */
    public function __construct(private readonly array $events = [], private readonly bool $off = false) {}

    public function shouldRender(): bool
    {
        return ! $this->off && GoogleAnalytics::runsHere();
    }

    /**
     * JSON that is safe inside a <script>.
     */
    public function payload(): string
    {
        return JsonLd::encode([
            'id' => GoogleAnalytics::id(),
            'mask' => GoogleAnalytics::mask(),
            'events' => [
                ...AnalyticsEvent::flashed(),
                ...array_map(fn (AnalyticsEvent $event): array => $event->toArray(), array_values(array_filter($this->events))),
            ],
        ]);
    }

    public function text(string $key): string
    {
        return GoogleAnalytics::text($key);
    }

    public function render(): View
    {
        return view('components.storefront.analytics');
    }
}
