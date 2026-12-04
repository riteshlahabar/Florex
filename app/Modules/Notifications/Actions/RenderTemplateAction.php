<?php

declare(strict_types=1);

namespace Florex\Notifications\Actions;

use Florex\Notifications\Data\NotificationContext;
use Florex\Notifications\Data\RenderedMessage;
use Florex\Notifications\Enums\NotificationChannel;
use Florex\Notifications\Repositories\NotificationTemplateRepository;

/**
 * Merges context variables into an admin-edited template.
 *
 * `{{ order_number }}` is replaced; an unknown variable renders **empty rather
 * than throwing**. That is deliberate: a typo an admin leaves in a template
 * must not be able to abort an order confirmation. The alternative - failing
 * loudly - would mean a content mistake costs a customer their notification
 * about money they have already paid.
 */
class RenderTemplateAction
{
    public function __construct(private readonly NotificationTemplateRepository $templates) {}

    public function handle(NotificationContext $context, NotificationChannel $channel): ?RenderedMessage
    {
        $template = $this->templates->find($context->event, $channel);

        if ($template === null) {
            return null;
        }

        $subject = $template->subject === null
            ? null
            : $this->merge($template->subject, $context->variables);

        return new RenderedMessage(
            body: $this->merge($template->body, $context->variables),
            subject: $subject,
        );
    }

    /**
     * @param  array<string, string>  $variables
     */
    private function merge(string $text, array $variables): string
    {
        return (string) preg_replace_callback(
            '/\{\{\s*([a-z0-9_]+)\s*\}\}/i',
            fn (array $matches): string => $variables[strtolower($matches[1])] ?? '',
            $text,
        );
    }
}
