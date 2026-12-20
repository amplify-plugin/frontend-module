<?php

namespace Amplify\Frontend\Http\Controllers;

use Amplify\Frontend\Events\ContactLoggedIn;
use Amplify\Frontend\Helpers\CustomerHelper;
use Amplify\Frontend\Traits\HasDynamicPage;
use Amplify\System\Backend\Models\Contact;
use Amplify\System\Backend\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class CustomerSelectionController extends Controller
{
    use HasDynamicPage;

    /**
     * Determine whether the effective contact is required to pick a customer
     * from the assigned customer group.
     */
    public static function needsCustomerSelection(Contact $contact): bool
    {
        if (! config('amplify.basic.enable_multi_customer_manage', false)) {
            return false;
        }

        if (empty($contact->customer_group_id)) {
            return false;
        }

        if (empty($contact->active_customer_id)) {
            return true;
        }

        return ! Customer::whereKey($contact->active_customer_id)
            ->where('customer_group_id', $contact->customer_group_id)
            ->exists();
    }

    /**
     * Customer Selection page: only customers of the contact's assigned
     * customer group are ever listed.
     */
    public function index(): RedirectResponse|string
    {
        $contact = customer(true);

        if (! self::needsCustomerSelection($contact)) {
            return redirect()->route('frontend.dashboard');
        }

        if ($page = \Amplify\System\Cms\Models\Page::published()->wherePageType('select_customer')->first()) {
            store()->dynamicPageModel = $page;
        } else {
            store()->dynamicPageModel = new \Amplify\System\Cms\Models\Page([
                'styles' => '',
                'content' => '<div class="container my-4"><x-customer.select-customer></x-customer.select-customer></div>',
                'meta_tags' => [],
                'has_footer' => true,
                'name' => 'Select Your Customer',
                'title' => 'Select Your Customer',
                'page_type' => 'select_customer',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $this->render();
    }

    /**
     * Persist the selected customer after independent backend ownership checks.
     */
    public function select(Request $request): RedirectResponse
    {
        $request->validate([
            'customer_id' => 'required|integer|exists:customers,id',
        ]);

        $contact = customer(true);

        if (! config('amplify.basic.enable_multi_customer_manage', false) || empty($contact->customer_group_id)) {
            return redirect()->route('frontend.dashboard');
        }

        $customer = Customer::whereKey($request->integer('customer_id'))
            ->where('customer_group_id', $contact->customer_group_id)
            ->first();

        if (! $customer) {
            return back()
                ->withInput()
                ->with('error', __('The selected customer does not belong to your customer group.'));
        }

        $previousCustomerId = $contact->active_customer_id;

        $contact->update([
            'active_customer_id' => $customer->getKey(),
        ]);

        // Clear previous customer specific session defaults so they cannot
        // leak into the newly selected customer context.
        session()->forget('ship_to_address');

        $previousCustomerNumber = null;

        if (! empty($previousCustomerId)) {
            $previousCustomer = Customer::find($previousCustomerId);

            $previousCustomerNumber = $previousCustomer?->erp_id;
        }

        $this->clearCustomerContextCaches($previousCustomerNumber);

        Auth::guard(Contact::AUTH_GUARD)->logout();

        Auth::guard(Contact::AUTH_GUARD)->login($contact);

        event(new ContactLoggedIn($contact));

        return redirect()
            ->to(CustomerHelper::afterLoggedRedirectTo())
            ->with('success', __('Customer :name has been selected.', ['name' => $customer->customer_name]));
    }

    /**
     * Forget per token caches and the previous customer's ERP cache entries.
     */
    private function clearCustomerContextCaches(?string $previousCustomerNumber): void
    {
        if ($previousCustomerNumber) {
            @cache()->forget("getCustomerDetails-{$previousCustomerNumber}");
            @cache()->forget("getCustomerShippingLocationList-{$previousCustomerNumber}");
        }

        $token = \Illuminate\Support\Facades\Session::token();

        @cache()->forget("{$token}-customer-model");
        @cache()->forget("{$token}-mobile-menu");
        @cache()->forget("{$token}-primary-menu");
        @cache()->forget("{$token}-account-menu");
        @cache()->forget("{$token}-account-sidebar");
    }
}
