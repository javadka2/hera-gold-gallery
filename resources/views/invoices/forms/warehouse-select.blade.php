@php
    $fixedWarehouse = $warehouses->firstWhere('code', 'MAIN') ?? $warehouses->first();
    $selectedWarehouseId = $invoice->warehouse_id ?? $fixedWarehouse?->id;
@endphp
<input type="hidden" name="warehouse_id" id="warehouse_id" value="{{ $selectedWarehouseId }}">
