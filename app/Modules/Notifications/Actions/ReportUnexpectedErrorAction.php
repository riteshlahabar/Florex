<?php

declare(strict_types=1);

namespace Florex\Notifications\Actions;

use App\Support\Exceptions\DomainRuleException;
use Florex\Notifications\Support\ErrorSummary;
use Florex\Notifications\Support\SystemAlerts;
use Illuminate\Contracts\Foundation\Application;
use Symfony\Component\Console\Exception\ExceptionInterface as ConsoleInputException;
use Symfony\Component\ErrorHandler\Error\FatalError;
use Throwable;
use WeakMap;

/**
 * Called for every error Laravel writes to the log (bootstrap/app.php). On the
 * website the email goes after the page was sent, so nobody waits for it.
 */
class ReportUnexpectedErrorAction
{
    /** @var WeakMap<Throwable, bool> errors somebody else tells staff about */
    private WeakMap $toldElsewhere;

    public function __construct(
        private readonly Application $app,
        private readonly SendSystemAlertAction $send,
    ) {
        $this->toldElsewhere = new WeakMap;
    }

    /**
     * A job that fails is tried again; staff hear of it once it is out of tries
     * (AlertFailedJob), not at every attempt.
     */
    public function leaveToTheQueue(Throwable $error): void
    {
        $this->toldElsewhere[$error] = true;
    }

    /**
     * A scheduled command runs in a process of its own and has told staff there
     * what is wrong; the scheduler only repeats that it ended badly.
     */
    public function leaveToTheCommand(Throwable $error): void
    {
        $this->toldElsewhere[$error] = true;
    }

    public function handle(Throwable $error): void
    {
        // A refused business rule or a mistyped command is not a fault.
        if ($error instanceof DomainRuleException
            || $error instanceof ConsoleInputException
            || isset($this->toldElsewhere[$error])) {
            return;
        }

        $alert = SystemAlerts::error(ErrorSummary::of($error), $this->where());

        // After a fatal error nothing runs any more once the page was sent.
        if ($this->app->runningInConsole() || $error instanceof FatalError) {
            $this->send->handle($alert);

            return;
        }

        $this->app->terminating(function () use ($alert): void {
            $this->send->handle($alert);
        });
    }

    /**
     * The route's pattern, never the address itself: that can hold an order
     * number or a signed link.
     */
    private function where(): string
    {
        if ($this->app->runningInConsole()) {
            $command = (string) ($_SERVER['argv'][1] ?? '');

            return preg_match('/^[a-z0-9:_-]+$/i', $command) === 1 ? "command {$command}" : 'a command';
        }

        $request = $this->app->make('request');
        $route = $request->route();

        return $route === null ? 'a page request' : $request->method().' /'.ltrim($route->uri(), '/');
    }
}
