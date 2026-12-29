<?php

namespace Amplify\Frontend\Components\Product;

use Amplify\ErpApi\Facades\ErpApi;
use Amplify\Frontend\Abstracts\BaseComponent;
use Amplify\System\Backend\Models\Product;
use Amplify\System\Sayt\Classes\ItemRow;
use Closure;
use Illuminate\Contracts\View\View;

/**
 * @class QuickAction
 */
class QuickAction extends BaseComponent
{
    public function __construct(public Product|ItemRow $product,
                                public ?string         $seoPath = '',
                                public mixed           $index = 1,
                                public string          $detailLabel = 'View Details',
                                public string          $cartLabel = 'Add To Cart',
                                public string          $orderListLabel = 'Order List',
                                public array           $extras = [],
                                public bool            $wishList = false,
                                public bool            $allowSkuQuickOrder = false,
                                public bool            $orderList = true,
                                public bool            $allowAddToCart = true,
                                public bool            $allowChoseWarehouse = true,
                                public string          $productView = 'single')
    {
        parent::__construct();
    }

    /**
     * Whether the component should be rendered.
     *
     * On list/grid contexts the widget always renders: the view falls back
     * to the caller supplied allow-add-to-cart flag and shows a meaningful
     * View Details link. On the product detail page (product view "single")
     * a View Details link would be self-referential, so the widget renders
     * nothing when adding to cart is not available for the current visitor:
     * guests follow the guest_add_to_cart configuration, a multi-customer
     * contact must select a customer first, and a contact needs the
     * cart.add permission.
     */
    public function shouldRender(): bool
    {
        if ($this->isMasterProduct($this->product) || $this->productView !== 'single') {
            return true;
        }

        if (! customer_check()) {
            return (bool) config('amplify.frontend.guest_add_to_cart', false);
        }

        $contact = customer(true);

        if (\Amplify\Frontend\Http\Controllers\CustomerSelectionController::needsCustomerSelection($contact)) {
            return false;
        }

        return haveAnyPermissions(['cart.add']);
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        $cartData = [
            'id' => $this->product->Amplify_Id ?? $this->product->id,
            'code' => $this->product->Product_Code ?? $this->product->product_code,
            'available' => ErpApi::allowMultiWarehouse()
                ? $this->product->total_quantity_available ?? 1
                : $this->product->ERP->QuantityAvailable ?? 1,
            'customer_back_order' => config('amplify.basic.enable_guest_pricing')
                ? ErpApi::getCustomerDetail()->BackorderCode == 'Y'
                : customer_check() && ErpApi::getCustomerDetail()->BackorderCode == 'Y',
            'product_back_order' => boolval($this->product->allow_back_order ?? 0),
        ];

        if (isset($this->product->ERP?->WarehouseID)) {
            $defaultWarehouse = $this->product->ERP?->WarehouseID;
        } else {
            $defaultWarehouse = customer_check()
                ? ErpApi::getCustomerDetail()->DefaultWarehouse
                : config('amplify.frontend.guest_checkout_warehouse');
        }

        return view('widget::product.quick-action', compact('cartData', 'defaultWarehouse'));
    }

    public function isMasterProduct($product)
    {
        if ($product instanceof ItemRow) {
            return $product->HasSku;
        }

        if ($product instanceof Product) {
            return !empty($product->has_sku) && empty($product->parent_id);
        }

        return false;
    }

    public function htmlAttributes(): string
    {
        $this->attributes = $this->attributes->class([$this->productView]);

        return parent::htmlAttributes();
    }
}
