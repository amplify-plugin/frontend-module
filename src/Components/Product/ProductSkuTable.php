<?php

namespace Amplify\Frontend\Components\Product;

use Amplify\Frontend\Abstracts\BaseComponent;
use Amplify\System\Backend\Models\Product;
use Amplify\System\Marketing\Models\CampaignProduct;
use Amplify\System\Sayt\Classes\ItemRow;
use Closure;
use Illuminate\Contracts\View\View;

/**
 * @class ProductSkuTable
 */
class ProductSkuTable extends BaseComponent
{
    /**
     * Create a new component instance.
     */
    public function __construct(
        public Product|ItemRow $product,
        public ?string         $seoPath = ''
    )
    {
        parent::__construct();
    }

    /**
     * Whether the component should be rendered
     */
    public function shouldRender(): bool
    {
        return true;
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
//        $hasPermission = customer(true)?->canAny(['favorites.manage-global-list', 'favorites.manage-personal-list']) ?? false;
        $campaign_id = request('campaign');
        $productCodes = [];
        $productIds = [];

        foreach (($this->product?->Sku_List ?? []) as $index => $item) {
            $productCodes[] = $item[1];
            $productIds[] = explode('-', $item[0])[1];
        }

        $skus = Product::with('attributes', 'productImage')->whereIn('id', array_unique($productIds))->get();

        /*if (config('amplify.basic.enable_guest_pricing')) {

            $erpProductDetails = \ErpApi::getProductPriceAvailability([
                'warehouse' => customer()->warehouse->code ?? '',
                'items' => $productCodes,
            ]);

            $skus?->each(function ($product) use ($erpProductDetails, $campaign_id) {
                $product->ERP = $erpProductDetails->first(function ($item) use ($product) {
                    return trim($item->ItemNumber) == trim($product->product_code);
                });

                if ($campaign_id) {
                    $product->campaignProduct = CampaignProduct::where([
                        'product_id' => $product->id,
                        'campaign_id' => $campaign_id,
                    ])->first();
                }

                if (customer_check()) {
                    $this->productExistOnFavorite($product->id, $product);
                }
            });
        }

        return view('widget::shop.product-skus', [
            'seoPath' => $this->seoPath,
            'skus' => $skus,
        ]);*/

        return 'pending';
    }

    private function productExistOnFavorite($id, &$product): void
    {
        foreach ($this->orderList ?? [] as $orderList) {
            if ($item = $orderList->orderListItems->firstWhere('product_id', $id)) {
                $product->exists_in_favorite = true;
                $product->favorite_list_id = $item->id;
            }
        }
    }
}
