<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Customers\Actions\ChangeCustomerApprovalAction;
use Florex\Customers\Actions\SetCustomerActiveAction;
use Florex\Customers\Http\Requests\Admin\CustomerApprovalRequest;
use Florex\Customers\Models\User;
use Florex\Customers\Repositories\Admin\CustomerAdminRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Customers: a read-only list and detail, plus approving and disabling an
 * account.
 *
 * There is no create, edit or import. A customer is a verified mobile number
 * that proved itself with a code; an account typed in by staff, or loaded from
 * a sheet, would be an identity nobody verified. The list exports for the same
 * reason it does not import.
 */
final class CustomerController extends Controller
{
    public function index(): View
    {
        return view('admin.customers.index');
    }

    public function show(User $customer, CustomerAdminRepository $customers): View
    {
        return view('admin.customers.show', ['customer' => $customers->forDetail($customer)]);
    }

    public function approval(User $customer, CustomerApprovalRequest $request, ChangeCustomerApprovalAction $change): RedirectResponse
    {
        $status = $request->status();
        $change->handle($customer, $status, $request->note(), (int) $request->user('admin')->getKey());

        return back()->with('status', ($customer->name ?: $customer->phone).': '.$status->label().'.');
    }

    public function toggle(User $customer, SetCustomerActiveAction $setActive): RedirectResponse
    {
        $wasActive = (bool) $customer->is_active;

        $setActive->handle($customer, ! $wasActive);

        $name = $customer->name ?: $customer->email;

        return back()->with('status', $wasActive
            ? "{$name} is disabled and signed out everywhere."
            : "{$name} can sign in again.");
    }
}
