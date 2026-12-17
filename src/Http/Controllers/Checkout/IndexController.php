<?php

namespace Amplify\Frontend\Http\Controllers\Checkout;

use Amplify\Frontend\Http\Middlewares\EnsureCustomerSelected;
use Amplify\Frontend\Traits\HasDynamicPage;
use Illuminate\Routing\Controller;

class IndexController extends Controller
{
    use HasDynamicPage;

    public function __construct()
    {
        if (!config('amplify.frontend.guest_checkout')) {

            if (!customer_check()) {
                session('customer.intended', route('frontend.checkout'));
            }

            $this->middleware(['customers', EnsureCustomerSelected::class]);
        }
    }

    /**
     * @throws \ErrorException
     */
    public function __invoke(): string
    {
        $this->loadPageByType('checkout');

        return $this->render();

    }
}
