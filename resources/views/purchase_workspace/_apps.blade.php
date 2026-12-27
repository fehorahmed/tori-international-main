<!-- Purchase Module -->
@if(auth()->user()->can('purchase'))
<a href="{{ route('purchase.dashboard') }}" class="odoo-app">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
        <i class="ph ph-shopping-cart"></i>
    </div>
    <div class="odoo-label">Purchase</div>
</a>
@endif

<!-- Supplier Ledger Module -->
@if(auth()->user()->can('purchase'))
<a href="{{ route('supplier.ledger') }}" class="odoo-app">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #10b981 0%, #047857 100%);">
        <i class="ph ph-receipt"></i>
    </div>
    <div class="odoo-label">Supplier Ledger</div>
</a>
@endif

<!-- Inventory Module -->
@if(auth()->user()->can('inventory'))
<a href="{{ route('inventory.dashboard') }}" class="odoo-app">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);">
        <i class="ph ph-package"></i>
    </div>
    <div class="odoo-label">Inventory</div>
</a>
@endif

<!-- Stock Transfer -->
@if(auth()->user()->can('stock_transfer'))
<a href="{{ route('stock-transfers.dashboard') }}" class="odoo-app">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #8b5cf6, #7c3aed);">
        <i class="ph ph-truck"></i>
    </div>
    <div class="odoo-label">Stock Transfer</div>
</a>
@endif

<!-- Stock Conversion -->
@if(auth()->user()->can('stock_conversion'))
<a href="{{ route('stock-conversions.dashboard') }}" class="odoo-app">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #fb923c, #f97316);">
        <i class="ph ph-arrows-merge"></i>
    </div>
    <div class="odoo-label">Stock Conversion</div>
</a>
@endif

<!-- Product Utilize Module -->
@if(auth()->user()->can('product_utilize'))
<a href="{{ route('product-utilizes.dashboard') }}" class="odoo-app">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #475569 0%, #334155 100%);">
        <i class="ph ph-list-checks"></i>
    </div>
    <div class="odoo-label">Product Utilize</div>
</a>
@endif
