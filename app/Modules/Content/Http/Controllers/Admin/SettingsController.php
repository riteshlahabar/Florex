<?php

declare(strict_types=1);

namespace Florex\Content\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Content\Actions\SaveSettingsAction;
use Florex\Content\Http\Requests\Admin\SettingsRequest;
use Florex\Content\Repositories\Admin\SettingsAdminRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Shop settings, edited one group at a time.
 */
final class SettingsController extends Controller
{
    public function __construct(private readonly SettingsAdminRepository $settings) {}

    public function index(): View
    {
        return view('admin.content.settings.index', ['groups' => $this->settings->groups()]);
    }

    public function edit(string $group): View
    {
        $settings = $this->settings->forGroup($group);

        abort_if($settings->isEmpty(), 404);

        return view('admin.content.settings.form', ['group' => $group, 'settings' => $settings]);
    }

    public function update(SettingsRequest $request, string $group, SaveSettingsAction $save): RedirectResponse
    {
        $changed = $save->handle($request->settingValues());

        return back()->with('status', $changed === 0
            ? 'Nothing changed.'
            : sprintf('Saved %d %s. The shop shows the change now.', $changed, $changed === 1 ? 'setting' : 'settings'));
    }
}
