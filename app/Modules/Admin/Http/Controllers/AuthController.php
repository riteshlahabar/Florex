<?php

declare(strict_types=1);

namespace Florex\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use Florex\Admin\Actions\RecordAdminLoginAction;
use Florex\Admin\Http\Requests\AdminLoginRequest;
use Florex\Admin\Models\AdminUser;
use Florex\Admin\Support\AdminHome;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Admin sign-in, on its own `admin` guard.
 *
 * Deliberately separate from the customer session: a signed-in customer is not
 * partway to being an admin, and signing out of one must not sign you out of
 * the other.
 */
final class AuthController extends Controller
{
    public function __construct(
        private readonly RecordAdminLoginAction $recordLogin,
        private readonly AdminHome $home,
    ) {}

    public function show(): View|RedirectResponse
    {
        return Auth::guard('admin')->check()
            ? redirect()->route('admin.home')
            : view('admin.auth.login');
    }

    /**
     * A disabled account is refused here, with the same message as a wrong
     * password - telling someone their account exists but is disabled is more
     * than an unauthenticated caller needs to know.
     */
    public function store(AdminLoginRequest $request): RedirectResponse
    {
        $guard = Auth::guard('admin');

        if (! $guard->attempt($request->credentials(), $request->remember())) {
            throw ValidationException::withMessages([
                'email' => 'Those details do not match our records.',
            ]);
        }

        /** @var AdminUser $admin */
        $admin = $guard->user();

        if (! $admin->is_active) {
            $guard->logout();

            throw ValidationException::withMessages([
                'email' => 'Those details do not match our records.',
            ]);
        }

        // Fixation: the session id must change at the moment privileges do.
        $request->session()->regenerate();

        $this->recordLogin->handle($admin);

        return redirect()->to($this->home->afterLogin($admin, $request->session()->pull('url.intended')));
    }

    public function destroy(Request $request): RedirectResponse
    {
        // Only the admin guard: the session is shared with the storefront, and
        // invalidate() would sign out a customer in the same browser too.
        Auth::guard('admin')->logout();

        $request->session()->forget('url.intended');
        $request->session()->migrate(true);
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
