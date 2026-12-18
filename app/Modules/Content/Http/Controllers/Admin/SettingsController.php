<?php

declare(strict_types=1);

namespace Florex\Content\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Content\Actions\SaveSettingsAction;
use Florex\Content\Http\Requests\Admin\SettingsRequest;
use Florex\Content\Repositories\Admin\SettingsAdminRepository;
use Florex\Notifications\Actions\SendTestMailAction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/**
 * Shop settings, edited one group at a time.
 */
final class SettingsController extends Controller
{
    public function __construct(private readonly SettingsAdminRepository $settings) {}

    /**
     * The sidebar lists the groups, so the settings link opens the first one.
     */
    public function index(): RedirectResponse
    {
        $first = array_key_first($this->settings->groups());

        return $first === null
            ? redirect()->route('admin.content.settings.sheet')
            : redirect()->route('admin.content.settings.edit', $first);
    }

    /**
     * Every setting the admin can reach, as a list to export and import.
     */
    public function sheet(): View
    {
        return view('admin.content.settings.index');
    }

    public function edit(string $group): View
    {
        $settings = $this->settings->forGroup($group);

        abort_if($settings->isEmpty(), 404);

        return view('admin.content.settings.form', ['group' => $group, 'settings' => $settings]);
    }

    public function update(SettingsRequest $request, string $group, SaveSettingsAction $save): RedirectResponse
    {
        $changed = $save->handle($request->settingValues(), $request->imageUploads());

        return back()->with('status', $changed === 0
            ? 'Nothing changed.'
            : sprintf('Saved %d %s. The shop shows the change now.', $changed, $changed === 1 ? 'setting' : 'settings'));
    }

    /**
     * Proves the saved mail credentials, from the screen that set them.
     *
     * The transport's own message is shown on failure rather than a tidy
     * "could not send": "Connection refused" and "535 authentication failed"
     * tell the admin which field is wrong, and a generic sentence does not.
     */
    public function testMail(Request $request, SendTestMailAction $sendTestMail): RedirectResponse
    {
        $to = (string) $request->user('admin')->email;

        try {
            $sendTestMail->handle($to);
        } catch (Throwable $e) {
            return back()->withErrors(['mail' => 'The test email failed: '.$e->getMessage()]);
        }

        return back()->with('status', "A test email was sent to {$to}. If it does not arrive, check the spam folder before changing anything.");
    }
}
