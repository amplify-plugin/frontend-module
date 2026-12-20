<?php

namespace Amplify\Frontend\Components\Customer;

use Amplify\Frontend\Abstracts\BaseComponent;
use Amplify\System\Backend\Models\Customer;
use Closure;
use Illuminate\Contracts\View\View;

/**
 * @class SelectCustomer
 *
 * Customer Selection widget: lists the customers that belong to the
 * Customer Group assigned to the effective (authenticated/impersonated) Contact.
 */
class SelectCustomer extends BaseComponent
{
    /**
     * @var array
     */
    public $options;

    /**
     * Create a new component instance.
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Whether the component should be rendered.
     */
    public function shouldRender(): bool
    {
        if (! customer_check()) {
            return false;
        }

        if (! config('amplify.basic.enable_multi_customer_manage', false)) {
            return false;
        }

        $contact = customer(true);

        return ! empty($contact->customer_group_id);
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        $contact = customer(true);

        $customers = Customer::query()
            ->where('customer_group_id', $contact->customer_group_id)
            ->orderBy('customer_code')
            ->get([
                'id',
                'customer_code',
                'customer_name',
                'address_1',
                'address_2',
                'address_3',
                'city',
                'state',
                'zip_code',
            ]);

        return view('widget::customer.select-customer', [
            'contact' => $contact,
            'customers' => $customers,
        ]);
    }
}
