@php
    $warehouseCount = $product->ERP?->Warehouses?->take(5)->count();
    $warehouses = $product->ERP?->Warehouses->take(5) ?? collect();
    $defaultEntry = $warehouses->first(fn($wh) => $wh->WarehouseNumber == $defaultWarehouse,  $warehouses->first());
@endphp
<div class="warehouse-selection">
    <label class="d-block text-left font-weight-bold">Fulfillment By</label>
@if($warehouseCount == 1)
    <div class="p-2 border rounded w-100 d-flex gap-2 m-0 justify-content-between">
        <span @class(['in-stock'])>{{ $defaultEntry->WarehouseName }}</span>
        <x-product.availability
                :product="$product"
                :value="$defaultEntry->QuantityAvailable"
                title="Inventory"
                element="strong"/>
    </div>
@elseif($warehouseCount == 2)
    @foreach($warehouses as $warehouse)
        <div class="form-check p-2 rounded border">
            <input class="form-check-input"
                   type="radio"
                   name="exampleRadios" id="exampleRadios1" value="{{ $warehouse->WarehouseNumber }}"
                    @checked($defaultEntry->WarehouseNumber == $warehouse->WarehouseNumber)>
            <label class="form-check-label" for="exampleRadios1">
                <span>{{ $warehouse->WarehouseName }}</span>
                <x-product.availability
                        :product="$product"
                        :value="$warehouse->QuantityAvailable"
                        title="Inventory"
                        element="strong"/>
            </label>
        </div>
    @endforeach
@else
    <div class="dropdown">
        <button class="btn btn-block btn-outline-secondary dropdown-toggle m-0" href="#" role="button"
                id="dropdownMenuLink"
                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <span>{{ $defaultEntry->WarehouseName }}</span>
            <x-product.availability
                    :product="$product"
                    :value="$defaultEntry->QuantityAvailable"
                    title="Inventory"
                    element="strong"/>
        </button>

        <div class="dropdown-menu" aria-labelledby="dropdownMenuLink">
            @foreach($warehouses as $warehouse)
                <div class="d-flex dropdown-item gap-1 justify-content-between" href="#">
                    <span>{{ $warehouse->WarehouseName }}</span>
                    <x-product.availability
                            :product="$product"
                            :value="$warehouse->QuantityAvailable"
                            title="Inventory"
                            element="strong"/>
                </div>
            @endforeach
        </div>
    </div>
@endif
</div>
