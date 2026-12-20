<?php

namespace Amplify\Frontend\Http\Middlewares;

use Amplify\Frontend\Http\Controllers\CustomerSelectionController;
use Amplify\System\Backend\Models\Contact;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ensures an eligible contact (multi-customer management enabled and a
 * customer group assigned) always acts on a validated active customer.
 */
class EnsureCustomerSelected
{
    /**
     * Routes that must stay reachable while customer selection is pending.
     */
    private array $excludedRouteNames = [
        'frontend.customer-selection.index',
        'frontend.customer-selection.select',
        'frontend.logout',
        'frontend.login',
        'frontend.force-reset-password',
        'frontend.force-reset-password-attempt',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('amplify.basic.enable_multi_customer_manage', false)) {
            return $next($request);
        }

        $contact = $request->user(Contact::AUTH_GUARD);

        if (! $contact instanceof Contact || empty($contact->customer_group_id)) {
            return $next($request);
        }

        if (in_array($request->route()?->getName(), $this->excludedRouteNames, true)) {
            return $next($request);
        }

        if (CustomerSelectionController::needsCustomerSelection($contact)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Customer selection is required before continuing.',
                    'redirect' => route('frontend.customer-selection.index'),
                ], 403);
            }

            return redirect()
                ->route('frontend.customer-selection.index')
                ->with('warning', __('Please select a customer to continue.'));
        }

        return $next($request);
    }
}
