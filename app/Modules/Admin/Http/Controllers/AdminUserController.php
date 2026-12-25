<?php

declare(strict_types=1);

namespace Florex\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use Florex\Admin\Actions\AddAdminUserAction;
use Florex\Admin\Actions\DeleteAdminUserAction;
use Florex\Admin\Actions\SetAdminUserActiveAction;
use Florex\Admin\Actions\UpdateAdminUserAction;
use Florex\Admin\Http\Requests\AdminUserRequest;
use Florex\Admin\Models\AdminUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Staff who may sign in to this panel. Who may change whom is decided in the
 * Actions (AdminUserRules).
 *
 * There is no import: a sheet would create sign-ins nobody checked, and would
 * have to hold their passwords.
 */
final class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.system.users', ['roles' => $this->actor($request)->role->givable()]);
    }

    public function store(AdminUserRequest $request, AddAdminUserAction $add): RedirectResponse
    {
        $person = $add->handle(
            $this->actor($request),
            $request->personName(),
            $request->email(),
            (string) $request->newPassword(),
            $request->role(),
        );

        return back()->with('status', "{$person->name} added as {$person->role->label()}.");
    }

    public function edit(Request $request, AdminUser $adminUser): View
    {
        $actor = $this->actor($request);

        return view('admin.system.user-edit', [
            'person' => $adminUser,
            'roles' => $actor->role->givable(),
            'isSelf' => $adminUser->is($actor),
        ]);
    }

    public function update(AdminUserRequest $request, AdminUser $adminUser, UpdateAdminUserAction $update): RedirectResponse
    {
        $actor = $this->actor($request);
        $password = $request->newPassword();

        $person = $update->handle($actor, $adminUser, $request->personName(), $request->email(), $request->role(), $password);

        // Their other sign-ins end; the one they are using carries on.
        if ($password !== null && $person->is($actor)) {
            Auth::guard('admin')->login($person);
        }

        return redirect()->route('admin.system.users.index')->with('status', "{$person->name} updated.");
    }

    public function toggle(Request $request, AdminUser $adminUser, SetAdminUserActiveAction $setActive): RedirectResponse
    {
        $wasActive = (bool) $adminUser->is_active;

        $setActive->handle($this->actor($request), $adminUser, ! $wasActive);

        return back()->with('status', $wasActive
            ? "{$adminUser->name} is switched off and signed out."
            : "{$adminUser->name} can sign in again.");
    }

    public function destroy(Request $request, AdminUser $adminUser, DeleteAdminUserAction $delete): RedirectResponse
    {
        $delete->handle($this->actor($request), $adminUser);

        return redirect()->route('admin.system.users.index')->with('status', "{$adminUser->name} deleted.");
    }

    private function actor(Request $request): AdminUser
    {
        /** @var AdminUser $actor */
        $actor = $request->user('admin');

        return $actor;
    }
}
