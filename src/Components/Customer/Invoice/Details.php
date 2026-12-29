<?php

namespace Amplify\Frontend\Components\Customer\Invoice;

use Amplify\ErpApi\Facades\ErpApi;
use Amplify\Frontend\Abstracts\BaseComponent;
use Closure;
use Illuminate\Contracts\View\View;

/**
 * @class Details
 */
class Details extends BaseComponent
{
    /**
     * @var array
     */
    public $options;

    /**
     * Create a new component instance.
     */
    public function __construct(public $invoiceNumberTitle = 'Invoice No.', public $showSignedShipperBtn = true, public $showTrackingButton = false)
    {
        parent::__construct();

        // if string then convert to boolean
        $this->showSignedShipperBtn = filter_var($showSignedShipperBtn, FILTER_VALIDATE_BOOLEAN);
        $this->showTrackingButton = filter_var($showTrackingButton, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Whether the component should be rendered
     */
    public function shouldRender(): bool
    {
        return customer(true)->can('invoices.details');
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        $invoiceId = request('invoice');

        $invoiceDetail = ErpApi::getInvoiceDetail([
            'invoice_number' => $invoiceId,
            'invoice_suffix' => request('suffix', 0),
        ]);

        if (! $invoiceDetail->InvoiceDetail || $invoiceDetail->InvoiceNumber != $invoiceId) {
            abort(404, 'Invoice Not Found');
        }

        $invoice = $invoiceDetail->InvoiceDetail->first();

        return view('widget::customer.invoice.details', [
            'invoice' => $invoice,
        ]);
    }
}
